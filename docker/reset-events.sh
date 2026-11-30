#!/usr/bin/env bash
# Resets example calendar events in the local development stack.
#
# Usage:
#   bash docker/reset-events.sh                      # seed events around today
#   SEED_DATE=2026-12-02 bash docker/reset-events.sh # seed events around the given day
#
# Requires the docker-compose stack to be running (docker compose up -d).
# Deletes all events and extra calendars of the test user, then creates:
# - "Work": the test cases (overlaps, all-day, multi-day, recurring,
#   reminder, zero duration, status, event colors) around today
# - "Default calendar": everyday events that fill the month view
# - "Birthdays": yearly all-day events
# Safe to re-run: events are PUT by fixed UID and overwrite existing ones.
# If the Baikal test user does not exist yet it will be created automatically.

set -euo pipefail

cd "$(dirname "$0")/.."

# ----- preflight -----
for bin in docker curl python3 sha256sum md5sum; do
  command -v "$bin" >/dev/null 2>&1 || { echo "missing dependency: $bin" >&2; exit 2; }
done
docker compose ps --services --filter status=running 2>/dev/null | grep -q "^web$" \
  || { echo "Stack not running. Start it with: docker compose up -d" >&2; exit 2; }

APP_ENV=$(docker compose exec -T web printenv AGENDAV_ENVIRONMENT 2>/dev/null | tr -d '\r')
[[ "$APP_ENV" == "dev" ]] \
  || { echo "ERROR: AGENDAV_ENVIRONMENT is '$APP_ENV', not 'dev'. Refusing to run against a non-dev stack." >&2; exit 2; }

if [[ ! -f config/settings.php ]]; then
  echo "==> copying tests/fixtures/settings.docker.php -> config/settings.php"
  cp tests/fixtures/settings.docker.php config/settings.php
else
  echo "==> using existing config/settings.php"
fi

# Calendar home of the test user: exists as long as the user exists, also
# without any calendar
CAL_HOME="http://127.0.0.1:8081/dav.php/calendars/test"

# ----- ensure Baikal test user exists -----
STATUS=$(curl -s -o /dev/null -w '%{http_code}' -u test:test \
  -X PROPFIND -H 'Depth: 0' "$CAL_HOME/" 2>/dev/null || echo 000)

if [[ "$STATUS" != "207" ]]; then
  echo "==> Baikal test user not found (HTTP $STATUS) - creating"
  ADMIN_PASS_HASH=$(printf 'admin:BaikalDAV:admin' | sha256sum | awk '{print $1}')
  TEST_DIGEST=$(printf 'test:BaikalDAV:test' | md5sum | awk '{print $1}')
  ENC_KEY=$(python3 -c 'import secrets; print(secrets.token_hex(16))')
  TMP_YAML=$(mktemp)
  cat > "$TMP_YAML" <<YAML
system:
  configured_version: '0.10.1'
  timezone: 'Europe/Paris'
  card_enabled: true
  cal_enabled: true
  dav_auth_type: 'Basic'
  admin_passwordhash: '$ADMIN_PASS_HASH'
  failed_access_message: 'user %u authentication failure for Baikal'
  auth_realm: 'BaikalDAV'
  base_uri: ''
  invite_from: 'noreply@baikal'

database:
  backend: 'sqlite'
  sqlite_file: '/var/www/baikal/Specific/db/db.sqlite'
  mysql_host: ''
  mysql_dbname: ''
  mysql_username: ''
  mysql_password: ''
  encryption_key: '$ENC_KEY'
  pgsql_host: ''
  pgsql_dbname: ''
  pgsql_username: ''
  pgsql_password: ''
YAML
  docker compose cp "$TMP_YAML" baikal:/var/www/baikal/config/baikal.yaml
  rm -f "$TMP_YAML"
  docker compose exec -T baikal sh -c '
  touch /var/www/baikal/Specific/INSTALL_DISABLED
  touch /var/www/baikal/Specific/db/db.sqlite
  cat /var/www/baikal/Core/Resources/Db/SQLite/db.sql | sqlite3 /var/www/baikal/Specific/db/db.sqlite
  chown -R nginx:nginx /var/www/baikal/Specific /var/www/baikal/config
  chmod 664 /var/www/baikal/Specific/db/db.sqlite
  '
  docker compose exec -T baikal sqlite3 /var/www/baikal/Specific/db/db.sqlite "
  INSERT INTO principals (uri, email, displayname) VALUES ('principals/test', 'test@example.org', 'Test User');
  INSERT INTO users (username, digesta1) VALUES ('test', '$TEST_DIGEST');
  INSERT INTO calendarinstances (principaluri, uri, displayname, description, calendarid, transparent, share_href, share_invitestatus, access)
  VALUES ('principals/test', 'default', 'Default calendar', 'Default Baikal calendar', 1, 0, NULL, 2, 1);
  INSERT INTO calendars (synctoken, components) VALUES (1, 'VEVENT,VTODO');
  "
  echo "==> Baikal test user created"
fi

# ----- run AgenDAV migrations  -----
docker compose exec -T web php /app/bin/agendavcli migrations:migrate --no-interaction >/dev/null 2>&1

# ----- clear existing events and extra calendars -----
echo "==> clearing existing events and extra calendars"
docker compose exec -T baikal sqlite3 /var/www/baikal/Specific/db/db.sqlite \
  "DELETE FROM calendarobjects WHERE calendarid IN (SELECT calendarid FROM calendarinstances WHERE principaluri='principals/test');
  DELETE FROM calendarinstances WHERE principaluri='principals/test' AND uri != 'default';
  DELETE FROM calendars WHERE id NOT IN (SELECT calendarid FROM calendarinstances);"

# ----- PUT events via Python -----
echo "==> seeding events"

python3 << 'PY'
import urllib.request, urllib.error, base64, sys, os
from datetime import date, timedelta, datetime, timezone

# Events are placed around today, or around SEED_DATE (YYYY-MM-DD), for
# example to take the same screenshot again
today = date.fromisoformat(os.environ['SEED_DATE']) if os.environ.get('SEED_DATE') else date.today()
tom   = today + timedelta(1)
two_ago     = today - timedelta(2)
four_ahead  = today + timedelta(5)
this_mon    = today - timedelta(days=today.weekday())  # Monday of the current week
next_mon    = today + timedelta(days=(7 - today.weekday()) % 7 or 7)
next_sat    = today + timedelta(days=(5 - today.weekday()) % 7 or 7)
next_sun    = next_sat + timedelta(1)

dtstamp = datetime.now(timezone.utc).strftime('%Y%m%dT%H%M%SZ')
crlf    = '\r\n'

def fmt(d):
  return d.strftime('%Y%m%d')

def fmtt(d, h, m=0):
  return f':{fmt(d)}T{h:02d}{m:02d}00Z'

def fmtd(d):
  return f';VALUE=DATE:{fmt(d)}'

def make_ics(uid, summary, dtstart, dtend, extra=None, alarm_minutes=None):
  # dtstart/dtend are full property suffixes, e.g. ':20260601T100000Z'
  # or ';VALUE=DATE:20260601' for all-day events.
  lines = [
    'BEGIN:VCALENDAR',
    'VERSION:2.0',
    'PRODID:-//AgenDAV//seed-events//EN',
    'BEGIN:VEVENT',
    f'UID:{uid}@agendav-dev',
    f'DTSTAMP:{dtstamp}',
    f'DTSTART{dtstart}',
    f'DTEND{dtend}',
    f'SUMMARY:{summary}',
  ]
  if extra:
    lines.extend(extra)
  if alarm_minutes is not None:
    lines += [
      'BEGIN:VALARM',
      'ACTION:DISPLAY',
      f'TRIGGER:-PT{alarm_minutes}M',
      'DESCRIPTION:Reminder',
      'END:VALARM',
    ]
  lines += ['END:VEVENT', 'END:VCALENDAR', '']
  return (crlf.join(lines)).encode('utf-8')

def request(method, url, body, content_type):
  req = urllib.request.Request(url, data=body, method=method)
  req.add_header('Content-Type', content_type)
  req.add_header('Authorization', 'Basic ' + base64.b64encode(b'test:test').decode())
  urllib.request.urlopen(req)

def mkcalendar(uri, name, color=None):
  color_prop = f'<A:calendar-color>{color}</A:calendar-color>' if color else ''
  body = f"""<?xml version="1.0" encoding="utf-8"?>
<C:mkcalendar xmlns:D="DAV:" xmlns:C="urn:ietf:params:xml:ns:caldav" xmlns:A="http://apple.com/ns/ical/">
  <D:set><D:prop>
    <D:displayname>{name}</D:displayname>
    {color_prop}
  </D:prop></D:set>
</C:mkcalendar>"""
  try:
    request('MKCALENDAR', f'http://127.0.0.1:8081/dav.php/calendars/test/{uri}/', body.encode('utf-8'), 'application/xml; charset=utf-8')
    print(f'  MKCALENDAR {uri}')
  except urllib.error.HTTPError as e:
    # 405: the calendar exists already
    if e.code != 405:
      print(f'  FAIL calendar {uri} [HTTP {e.code}]', file=sys.stderr)

def put(uid, content, calendar):
  url = f'http://127.0.0.1:8081/dav.php/calendars/test/{calendar}/{uid}.ics'
  try:
    request('PUT', url, content, 'text/calendar; charset=utf-8')
    print(f'  PUT {calendar}/{uid}')
  except urllib.error.HTTPError as e:
    print(f'  FAIL {calendar}/{uid} [HTTP {e.code}]', file=sys.stderr)

# "Default calendar" stays when the events are cleared, create it if it was
# deleted (without a color, like the one of a new Baikal user)
mkcalendar('default', 'Default calendar')

# Calendars next to "Default calendar", each in its own color
mkcalendar('work', 'Work', '#3F51B5')
mkcalendar('birthdays', 'Birthdays', '#9C27B0')

# ----- Work: test cases -----

# 1-hour meeting
put('seed-1h', make_ics(
  'seed-1h', '1-hour team standup',
  fmtt(today, 10), fmtt(today, 11),
), 'work')

# 4-hour workshop
put('seed-4h', make_ics(
  'seed-4h', '4-hour workshop',
  fmtt(today, 14), fmtt(today, 18),
), 'work')

# Concurrent event (overlaps the 1-hour meeting) - red to mark urgency
put('seed-concurrent', make_ics(
  'seed-concurrent', 'Client call (concurrent)',
  fmtt(today, 10, 30), fmtt(today, 11, 30),
  extra=['COLOR:#FFCDD2'],
), 'work')

# All-day single event
put('seed-allday', make_ics(
  'seed-allday', 'All-day: team offsite',
  fmtd(today), fmtd(tom),
), 'work')

# Overnight event (today 20:00 - tomorrow 09:00)
put('seed-overnight', make_ics(
  'seed-overnight', 'Overnight server maintenance',
  fmtt(today, 20), fmtt(tom, 9),
  extra=['COLOR:#D7CCC8'],
), 'work')

# Multi-day all-day event
put('seed-multiday', make_ics(
  'seed-multiday', 'Multi-day conference',
  fmtd(two_ago), fmtd(four_ahead),
  extra=['COLOR:#C5CAE9'],
), 'work')

# Recurring weekly meeting (starts this week's Monday, repeating)
put('seed-recurring', make_ics(
  'seed-recurring', 'Weekly sync (recurring)',
  fmtt(this_mon, 9), fmtt(this_mon, 9, 30),
  extra=['RRULE:FREQ=WEEKLY;BYDAY=MO'],
), 'work')

# Event with location (tomorrow)
put('seed-location', make_ics(
  'seed-location', 'Sprint review',
  fmtt(tom, 9), fmtt(tom, 10),
  extra=['LOCATION:Conference Room A'],
), 'work')

# Weekend all-day event
put('seed-weekend', make_ics(
  'seed-weekend', 'Weekend getaway',
  fmtd(next_sat), fmtd(next_sun + timedelta(1)),
), 'work')

# Event with reminder (30-minute alarm)
put('seed-reminder', make_ics(
  'seed-reminder', 'Doctor appointment',
  fmtt(tom, 15), fmtt(tom, 16),
  alarm_minutes=30,
), 'work')

# Zero-duration event (DTSTART == DTEND)
put('seed-zero-duration', make_ics(
  'seed-zero-duration', 'Deadline: submit report',
  fmtt(next_mon, 17), fmtt(next_mon, 17),
), 'work')

# Cancelled event (STATUS = CANCELLED)
put('seed-status-cancelled', make_ics(
  'seed-status-cancelled', 'Cancelled: budget meeting',
  fmtt(next_mon + timedelta(1), 11), fmtt(next_mon + timedelta(1), 12),
  extra=['STATUS:CANCELLED'],
), 'work')

# Tentative event (STATUS = TENTATIVE)
put('seed-status-tentative', make_ics(
  'seed-status-tentative', 'Tentative: lunch with partner',
  fmtt(next_mon + timedelta(2), 12), fmtt(next_mon + timedelta(2), 13),
  extra=['STATUS:TENTATIVE'],
), 'work')

# ----- Default calendar: everyday events, they fill the month view -----

# Weekly on Tuesday and Thursday, from three weeks ago on
put('seed-gym', make_ics(
  'seed-gym', 'Gym',
  fmtt(this_mon - timedelta(20), 17), fmtt(this_mon - timedelta(20), 18),
  extra=['RRULE:FREQ=WEEKLY;BYDAY=TU,TH'],
), 'default')

# Weekly on Saturday morning
put('seed-groceries', make_ics(
  'seed-groceries', 'Grocery shopping',
  fmtt(this_mon - timedelta(16), 9), fmtt(this_mon - timedelta(16), 10),
  extra=['RRULE:FREQ=WEEKLY;BYDAY=SA'],
), 'default')

# Every second Sunday
put('seed-call', make_ics(
  'seed-call', 'Call parents',
  fmtt(this_mon - timedelta(15), 16), fmtt(this_mon - timedelta(15), 17),
  extra=['RRULE:FREQ=WEEKLY;INTERVAL=2;BYDAY=SU'],
), 'default')

# Monthly on the first Wednesday
put('seed-bookclub', make_ics(
  'seed-bookclub', 'Book club',
  fmtt(today - timedelta(40), 18, 30), fmtt(today - timedelta(40), 20),
  extra=['RRULE:FREQ=MONTHLY;BYDAY=1WE', 'LOCATION:City library'],
), 'default')

# Monthly all-day on the first day of the month
put('seed-rent', make_ics(
  'seed-rent', 'Pay rent',
  fmtd(today.replace(day=1) - timedelta(31)), fmtd(today.replace(day=1) - timedelta(30)),
  extra=['RRULE:FREQ=MONTHLY;BYMONTHDAY=1'],
), 'default')

# Single appointments before and after today
put('seed-haircut', make_ics(
  'seed-haircut', 'Haircut',
  fmtt(today - timedelta(9), 15), fmtt(today - timedelta(9), 16),
), 'default')

put('seed-dinner', make_ics(
  'seed-dinner', 'Dinner with friends',
  fmtt(today + timedelta(6), 18), fmtt(today + timedelta(6), 21),
  extra=['LOCATION:Trattoria'],
), 'default')

put('seed-concert', make_ics(
  'seed-concert', 'Concert',
  fmtt(today + timedelta(12), 19), fmtt(today + timedelta(12), 22),
), 'default')

# ----- Birthdays: yearly all-day events, one with a reminder -----

put('seed-birthday-1', make_ics(
  'seed-birthday-1', 'Birthday: Anna',
  fmtd(tom), fmtd(tom + timedelta(1)),
  extra=['RRULE:FREQ=YEARLY'],
  alarm_minutes=0,
), 'birthdays')

put('seed-birthday-2', make_ics(
  'seed-birthday-2', 'Birthday: Ben',
  fmtd(today - timedelta(13)), fmtd(today - timedelta(12)),
  extra=['RRULE:FREQ=YEARLY'],
), 'birthdays')

PY

# ----- copy ICS fixture -----
cp tests/fixtures/test-calendar.ics public/test-calendar.ics

# ----- seed ICS subscription -----
echo "==> seeding ICS subscription"
docker compose exec -T db mysql -uagendav -pagendav agendav 2>/dev/null <<'SQL'
DELETE FROM subscriptions WHERE calendar='http://localhost/test-calendar.ics';
INSERT INTO subscriptions (owner, calendar, options) VALUES (
  '/dav.php/principals/test/',
  'http://localhost/test-calendar.ics',
  '{"{DAV:}displayname":"Public test calendar","{http://apple.com/ns/ical/}calendar-color":"#4CAF50"}'
);
SQL

echo "==> done. Open http://localhost:8080 and log in as test/test"
