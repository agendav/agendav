#!/usr/bin/env bash
# Resets example calendar events in the local development stack.
#
# Usage:
#   bash docker/reset-events.sh                      # seed events around today
#   SEED_DATE=2026-12-02 bash docker/reset-events.sh # seed events around the given day
#
# Requires the docker-compose stack to be running (docker compose up -d).
# Deletes all events, calendars and subscriptions of the test user,
# then creates:
# - "Work": the test cases (overlaps, all-day, multi-day, recurring,
#   reminder, zero duration, status, event colors) around today
# - "Default calendar": everyday events that fill the month view
# - "Birthdays": yearly all-day events
# - "Public test calendar": subscription to an iCal feed with two events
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
# Baikal before 0.13.0 leaves "access" empty in its SQLite schema, so
# deleting a calendar keeps its events, and a new calendar with the reused
# ID shows them again (sabre-io/Baikal#1444). Delete these leftovers too,
# the calendars are marked as owned after seeding.
echo "==> clearing existing events and extra calendars"
docker compose exec -T baikal sqlite3 /var/www/baikal/Specific/db/db.sqlite \
  "DELETE FROM calendarobjects WHERE calendarid IN (SELECT calendarid FROM calendarinstances WHERE principaluri='principals/test');
  DELETE FROM calendarinstances WHERE principaluri='principals/test' AND uri != 'default';
  DELETE FROM calendars WHERE id NOT IN (SELECT calendarid FROM calendarinstances);
  DELETE FROM calendarobjects WHERE calendarid NOT IN (SELECT id FROM calendars);
  DELETE FROM calendarchanges WHERE calendarid NOT IN (SELECT id FROM calendars);"

# ----- create calendars and events (CalDAV requests from Python) -----
echo "==> seeding events"

python3 << 'PY'
import urllib.request, urllib.error, base64, sys, os
from datetime import date, timedelta, datetime, timezone

# Events are placed around today, or around SEED_DATE (YYYY-MM-DD), for
# example to take the same screenshot again
today = date.fromisoformat(os.environ['SEED_DATE']) if os.environ.get('SEED_DATE') else date.today()
tomorrow        = today + timedelta(1)
two_days_ago    = today - timedelta(2)
five_days_ahead = today + timedelta(5)
this_monday     = today - timedelta(days=today.weekday())
next_monday     = today + timedelta(days=(7 - today.weekday()) % 7 or 7)
next_saturday   = today + timedelta(days=(5 - today.weekday()) % 7 or 7)
next_sunday     = next_saturday + timedelta(1)

dtstamp = datetime.now(timezone.utc).strftime('%Y%m%dT%H%M%SZ')
crlf    = '\r\n'

CAL_HOME = 'http://127.0.0.1:8081/dav.php/calendars/test'
XML      = 'application/xml; charset=utf-8'

# Date and time values of DTSTART/DTEND, with the separator after the
# property name: ':20260601T100000Z' (UTC) or ';VALUE=DATE:20260601'
def ymd(d):
  return d.strftime('%Y%m%d')

def at(d, hour, minute=0):
  return f':{ymd(d)}T{hour:02d}{minute:02d}00Z'

def all_day(d):
  return f';VALUE=DATE:{ymd(d)}'

def make_ics(uid, summary, dtstart, dtend, extra=None, alarm_minutes=None):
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
    request('MKCALENDAR', f'{CAL_HOME}/{uri}/', body.encode('utf-8'), XML)
    print(f'  MKCALENDAR {uri}')
  except urllib.error.HTTPError as e:
    # 405: the calendar exists already
    if e.code != 405:
      print(f'  FAIL calendar {uri} [HTTP {e.code}]', file=sys.stderr)
    elif color:
      set_color(uri, color)

def set_color(uri, color):
  body = f"""<?xml version="1.0" encoding="utf-8"?>
<D:propertyupdate xmlns:D="DAV:" xmlns:A="http://apple.com/ns/ical/">
  <D:set><D:prop><A:calendar-color>{color}</A:calendar-color></D:prop></D:set>
</D:propertyupdate>"""
  try:
    request('PROPPATCH', f'{CAL_HOME}/{uri}/', body.encode('utf-8'), XML)
    print(f'  PROPPATCH {uri} color')
  except urllib.error.HTTPError as e:
    print(f'  FAIL color {uri} [HTTP {e.code}]', file=sys.stderr)

# Creates (or overwrites) an event in a calendar of the test user
def event(calendar, uid, summary, dtstart, dtend, extra=None, alarm_minutes=None):
  content = make_ics(uid, summary, dtstart, dtend, extra, alarm_minutes)
  try:
    request('PUT', f'{CAL_HOME}/{calendar}/{uid}.ics', content, 'text/calendar; charset=utf-8')
    print(f'  PUT {calendar}/{uid}')
  except urllib.error.HTTPError as e:
    print(f'  FAIL {calendar}/{uid} [HTTP {e.code}]', file=sys.stderr)

# Recreate calendars in WCAG compliant colors of the AgenDAV logo
mkcalendar('default', 'Default calendar', '#2A75BD')
mkcalendar('work', 'Work', '#EB7C74')
mkcalendar('birthdays', 'Birthdays', '#84D67D')

# ----- Work: test cases -----

# 1-hour meeting
event('work', 'seed-1h', '1-hour team standup',
  at(today, 10), at(today, 11))

# 4-hour workshop
event('work', 'seed-4h', '4-hour workshop',
  at(today, 14), at(today, 18))

# Concurrent event (overlaps the 1-hour meeting) - red to mark urgency
event('work', 'seed-concurrent', 'Client call (concurrent)',
  at(today, 10, 30), at(today, 11, 30),
  extra=['COLOR:#FFCDD2'])

# All-day single event
event('work', 'seed-allday', 'All-day: team offsite',
  all_day(today), all_day(tomorrow))

# Overnight event (today 20:00 - tomorrow 09:00)
event('work', 'seed-overnight', 'Overnight server maintenance',
  at(today, 20), at(tomorrow, 9),
  extra=['COLOR:#D7CCC8'])

# Multi-day all-day event
event('work', 'seed-multiday', 'Multi-day conference',
  all_day(two_days_ago), all_day(five_days_ahead),
  extra=['COLOR:#C5CAE9'])

# Recurring weekly meeting (starts this week's Monday, repeating)
event('work', 'seed-recurring', 'Weekly sync (recurring)',
  at(this_monday, 9), at(this_monday, 9, 30),
  extra=['RRULE:FREQ=WEEKLY;BYDAY=MO'])

# Event with location (tomorrow)
event('work', 'seed-location', 'Sprint review',
  at(tomorrow, 9), at(tomorrow, 10),
  extra=['LOCATION:Conference Room A'])

# Weekend all-day event
event('work', 'seed-weekend', 'Weekend getaway',
  all_day(next_saturday), all_day(next_sunday + timedelta(1)))

# Event with reminder (30-minute alarm)
event('work', 'seed-reminder', 'Doctor appointment',
  at(tomorrow, 15), at(tomorrow, 16),
  alarm_minutes=30)

# Zero-duration event (DTSTART == DTEND)
event('work', 'seed-zero-duration', 'Deadline: submit report',
  at(next_monday, 17), at(next_monday, 17))

# Cancelled event (STATUS = CANCELLED)
event('work', 'seed-status-cancelled', 'Cancelled: budget meeting',
  at(next_monday + timedelta(1), 11), at(next_monday + timedelta(1), 12),
  extra=['STATUS:CANCELLED'])

# Tentative event (STATUS = TENTATIVE)
event('work', 'seed-status-tentative', 'Tentative: lunch with partner',
  at(next_monday + timedelta(2), 12), at(next_monday + timedelta(2), 13),
  extra=['STATUS:TENTATIVE'])

# ----- Default calendar: everyday events, they fill the month view -----

# Weekly on Tuesday and Thursday, from three weeks ago on
event('default', 'seed-gym', 'Gym',
  at(this_monday - timedelta(20), 17), at(this_monday - timedelta(20), 18),
  extra=['RRULE:FREQ=WEEKLY;BYDAY=TU,TH'])

# Weekly on Saturday morning
event('default', 'seed-groceries', 'Grocery shopping',
  at(this_monday - timedelta(16), 9), at(this_monday - timedelta(16), 10),
  extra=['RRULE:FREQ=WEEKLY;BYDAY=SA'])

# Every second Sunday
event('default', 'seed-call', 'Call parents',
  at(this_monday - timedelta(15), 16), at(this_monday - timedelta(15), 17),
  extra=['RRULE:FREQ=WEEKLY;INTERVAL=2;BYDAY=SU'])

# Monthly on the first Wednesday
event('default', 'seed-bookclub', 'Book club',
  at(today - timedelta(40), 18, 30), at(today - timedelta(40), 20),
  extra=['RRULE:FREQ=MONTHLY;BYDAY=1WE', 'LOCATION:City library'])

# Monthly all-day on the first day of the month
event('default', 'seed-rent', 'Pay rent',
  all_day(today.replace(day=1) - timedelta(31)), all_day(today.replace(day=1) - timedelta(30)),
  extra=['RRULE:FREQ=MONTHLY;BYMONTHDAY=1'])

# Single appointments before and after today
event('default', 'seed-haircut', 'Haircut',
  at(today - timedelta(9), 15), at(today - timedelta(9), 16))

event('default', 'seed-dinner', 'Dinner with friends',
  at(today + timedelta(6), 18), at(today + timedelta(6), 21),
  extra=['LOCATION:Trattoria'])

event('default', 'seed-concert', 'Concert',
  at(today + timedelta(12), 19), at(today + timedelta(12), 22))

# ----- Birthdays: yearly all-day events, one with a reminder -----

event('birthdays', 'seed-birthday-1', 'Birthday: Anna',
  all_day(tomorrow), all_day(tomorrow + timedelta(1)),
  extra=['RRULE:FREQ=YEARLY'],
  alarm_minutes=0)

event('birthdays', 'seed-birthday-2', 'Birthday: Ben',
  all_day(today - timedelta(13)), all_day(today - timedelta(12)),
  extra=['RRULE:FREQ=YEARLY'])

# ----- iCal feed of the subscription "Public test calendar" -----
# Served by the web container as http://localhost/test-calendar.ics

feed = [
  'BEGIN:VCALENDAR',
  'VERSION:2.0',
  'PRODID:-//AgenDAV//seed-events//EN',
  'BEGIN:VEVENT',
  'UID:seed-sub-timed@agendav-dev',
  f'DTSTAMP:{dtstamp}',
  f'DTSTART{at(today + timedelta(2), 10)}',
  f'DTEND{at(today + timedelta(2), 11)}',
  'SUMMARY:Subscribed timed event',
  'END:VEVENT',
  'BEGIN:VEVENT',
  'UID:seed-sub-allday@agendav-dev',
  f'DTSTAMP:{dtstamp}',
  f'DTSTART{all_day(today + timedelta(3))}',
  f'DTEND{all_day(today + timedelta(4))}',
  'SUMMARY:Subscribed all-day event',
  'END:VEVENT',
  'END:VCALENDAR',
  '',
]
with open('public/test-calendar.ics', 'w', newline='') as file:
  file.write(crlf.join(feed))

PY

# ----- Fix: mark the calendars as owned (see above, sabre-io/Baikal#1444) -----
docker compose exec -T baikal sqlite3 /var/www/baikal/Specific/db/db.sqlite \
  "UPDATE calendarinstances SET access=1 WHERE access IS NULL AND share_href IS NULL;"

# ----- seed ICS subscription -----
# Replaces all subscriptions of the test user, also the ones added by hand
echo "==> seeding ICS subscription"
docker compose exec -T db mysql -uagendav -pagendav agendav 2>/dev/null <<'SQL'
DELETE FROM subscriptions WHERE owner='/dav.php/principals/test/';
INSERT INTO subscriptions (owner, calendar, options) VALUES (
  '/dav.php/principals/test/',
  'http://localhost/test-calendar.ics',
  '{"{DAV:}displayname":"Public test calendar","{http://apple.com/ns/ical/}calendar-color":"#F0B44C"}'
);
SQL

echo "==> done. Open http://localhost:8080 and log in as test/test"
