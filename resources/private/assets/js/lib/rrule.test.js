// Tests for rrule.js: run with "npm run test:app"

import { test } from 'node:test';
import assert from 'node:assert/strict';
import { buildRule, parseRule, emptyRule, explain } from './rrule.js';

const BERLIN_TIMED = { allDay: false, startTime: '14:00', timeZone: 'Europe/Berlin' };
const BERLIN_ALLDAY = { allDay: true, startTime: '00:00', timeZone: 'Europe/Berlin' };
const rule = (values) => ({ ...emptyRule(), ...values });

test('buildRule: no repetition', () => {
  assert.equal(buildRule(emptyRule(), BERLIN_TIMED), '');
});

test('buildRule: frequencies, interval and optional fields', () => {
  assert.equal(buildRule(rule({ frequency: 'daily' }), BERLIN_TIMED), 'RRULE:FREQ=DAILY');
  assert.equal(
    buildRule(rule({ frequency: 'weekly', interval: '2', byDay: ['wednesday', 'monday'] }), BERLIN_TIMED),
    'RRULE:FREQ=WEEKLY;INTERVAL=2;BYDAY=MO,WE'
  );
  // Sunday comes first, like the checkboxes of the old form
  assert.equal(buildRule(rule({ frequency: 'weekly', byDay: ['monday', 'sunday'] }), BERLIN_TIMED), 'RRULE:FREQ=WEEKLY;BYDAY=SU,MO');
  assert.equal(buildRule(rule({ frequency: 'daily', byDay: ['friday'] }), BERLIN_TIMED), 'RRULE:FREQ=DAILY;BYDAY=FR');
  assert.equal(buildRule(rule({ frequency: 'monthly', byMonthDay: '15' }), BERLIN_TIMED), 'RRULE:FREQ=MONTHLY;BYMONTHDAY=15');
  // Fields the frequency does not use are ignored
  assert.equal(buildRule(rule({ frequency: 'monthly', byDay: ['monday'] }), BERLIN_TIMED), 'RRULE:FREQ=MONTHLY');
  assert.equal(buildRule(rule({ frequency: 'yearly', byDay: ['monday'], byMonthDay: '3' }), BERLIN_TIMED), 'RRULE:FREQ=YEARLY');
  assert.equal(buildRule(rule({ frequency: 'weekly', interval: 1 }), BERLIN_TIMED), 'RRULE:FREQ=WEEKLY');
});

test('buildRule: ends after a number of times or on a date', () => {
  assert.equal(buildRule(rule({ frequency: 'weekly', ends: 'after', count: '5' }), BERLIN_TIMED), 'RRULE:FREQ=WEEKLY;COUNT=5');
  // Timed events: the date at the start time, in the user's time zone
  assert.equal(
    buildRule(rule({ frequency: 'weekly', ends: 'date', untilDate: '2026-12-31' }), BERLIN_TIMED),
    'RRULE:FREQ=WEEKLY;UNTIL=20261231T130000Z'
  );
  // All-day events: a date without time, the same in every time zone (#394)
  assert.equal(
    buildRule(rule({ frequency: 'weekly', ends: 'date', untilDate: '2026-12-31' }), BERLIN_ALLDAY),
    'RRULE:FREQ=WEEKLY;UNTIL=20261231'
  );
  assert.equal(
    buildRule(rule({ frequency: 'weekly', ends: 'date', untilDate: '2026-12-31' }), { ...BERLIN_ALLDAY, timeZone: 'Pacific/Auckland' }),
    'RRULE:FREQ=WEEKLY;UNTIL=20261231'
  );
  // No date chosen: no end
  assert.equal(buildRule(rule({ frequency: 'weekly', ends: 'date', untilDate: '' }), BERLIN_TIMED), 'RRULE:FREQ=WEEKLY');
});

test('parseRule: rules the form can show', () => {
  for (const [rrule, event] of [
    ['FREQ=DAILY', BERLIN_TIMED],
    ['RRULE:FREQ=WEEKLY;INTERVAL=2;BYDAY=MO,WE', BERLIN_TIMED],
    ['FREQ=WEEKLY;BYDAY=SU,MO;COUNT=5', BERLIN_TIMED],
    ['FREQ=MONTHLY;BYMONTHDAY=15', BERLIN_TIMED],
    ['FREQ=YEARLY;INTERVAL=3', BERLIN_TIMED],
    ['FREQ=WEEKLY;UNTIL=20261231T130000Z', BERLIN_TIMED],
    ['FREQ=WEEKLY;UNTIL=20261231', BERLIN_ALLDAY],
  ]) {
    const parsed = parseRule(rrule, event);
    assert.equal(parsed.reproducible, true, rrule);
    assert.equal(buildRule(parsed, event), 'RRULE:' + rrule.replace(/^RRULE:/, ''), rrule);
  }

  assert.deepEqual(parseRule('FREQ=WEEKLY;INTERVAL=2;BYDAY=MO,WE', BERLIN_TIMED), {
    frequency: 'weekly', interval: 2, byDay: ['monday', 'wednesday'], byMonthDay: '', ends: 'never', count: 1, untilDate: '', reproducible: true,
  });
  assert.equal(parseRule('FREQ=WEEKLY;UNTIL=20261231T130000Z', BERLIN_TIMED).untilDate, '2026-12-31');
  assert.equal(parseRule('FREQ=WEEKLY;UNTIL=20261231', BERLIN_ALLDAY).untilDate, '2026-12-31');
  // All-day rules of the old code (midnight in Berlin as UTC): the same date,
  // still editable, saved as a date
  const old = parseRule('FREQ=WEEKLY;UNTIL=20261230T230000Z', BERLIN_ALLDAY);
  assert.equal(old.untilDate, '2026-12-31');
  assert.equal(old.reproducible, true);
  assert.equal(buildRule(old, BERLIN_ALLDAY), 'RRULE:FREQ=WEEKLY;UNTIL=20261231');
});

test('parseRule: rules the form can not show are not reproducible', () => {
  for (const rrule of [
    'FREQ=MONTHLY;BYDAY=-2MO',     // the 2nd last Monday
    'FREQ=MONTHLY;BYDAY=1FR',      // the first Friday
    'FREQ=YEARLY;BYMONTH=3',       // every March
    'FREQ=MONTHLY;BYMONTHDAY=1,15', // two days of the month
    'FREQ=HOURLY',                  // frequency the form does not have
  ]) {
    assert.equal(parseRule(rrule, BERLIN_TIMED).reproducible, false, rrule);
  }
});

test('explain: translated words and day names', async () => {
  // Translations as GET /translations/de_DE would return them
  globalThis.document = { getElementById: () => ({ dataset: { configUrl: '/config' } }) };
  globalThis.fetch = async (url) => ({
    ok: true,
    status: 200,
    json: async () => String(url).startsWith('/config')
      ? { config: { base_app_url: '/', agendav_version: 'test' }, preferences: { language: 'de_DE' } }
      : { 'rrule.every': 'jede', 'rrule.week': 'Woche', 'rrule.on': 'am', 'labels.monday': 'Montag' },
  });
  const { loadTranslations } = await import('./i18n.js');
  await loadTranslations();

  assert.equal(explain('FREQ=WEEKLY;BYDAY=MO'), 'jede Woche am Montag');
  // Untranslated words show their key, like the old t()
  assert.equal(explain('FREQ=DAILY'), 'jede rrule.day');
});
