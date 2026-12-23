// Tests for eventForm.js: run with "npm run test:app"

import { test } from 'node:test';
import assert from 'node:assert/strict';
import { prepareEvent, eventPayload, duplicateEvent, nextQuarter, addDays } from './eventForm.js';

const TZ = 'Europe/Berlin';
// 10:07 in Berlin
const NOW = new Date('2026-11-25T09:07:00Z');
const CONTEXT = { timeZone: TZ, now: NOW, defaultCalendar: '/cal/default/', defaultReminder: null };
const times = (form) => [form.startDate, form.startTime, form.endDate, form.endTime];

test('nextQuarter and addDays', () => {
  assert.deepEqual(nextQuarter('2026-12-01', NOW, TZ), { date: '2026-12-01', time: '10:15' });
  assert.deepEqual(nextQuarter('2026-12-01', new Date('2026-11-25T09:00:00Z'), TZ), { date: '2026-12-01', time: '10:00' });
  // 23:50 becomes 00:00 of the next day, like moment's add()
  assert.deepEqual(nextQuarter('2026-12-01', new Date('2026-11-25T22:50:00Z'), TZ), { date: '2026-12-02', time: '00:00' });
  assert.equal(addDays('2026-12-31', 1), '2027-01-01');
  assert.equal(addDays('2026-03-01', -1), '2026-02-28');
});

test('new event from the "Create event" button: next quarter hour, one hour long', () => {
  const form = prepareEvent({ start: '2026-12-01', allDay: false, view: 'month' }, CONTEXT);
  assert.equal(form.isNew, true);
  assert.deepEqual(times(form), ['2026-12-01', '10:15', '2026-12-01', '11:15']);
  assert.equal(form.calendar, '/cal/default/');
});

test('new event from a selection', () => {
  // Week view: the selected times
  assert.deepEqual(
    times(prepareEvent({ start: '2026-12-01T14:00:00', end: '2026-12-01T15:30:00', allDay: false, view: 'agendaWeek' }, CONTEXT)),
    ['2026-12-01', '14:00', '2026-12-01', '15:30']
  );
  // Month view, several days (end already inclusive): next quarter hour on start and end date
  assert.deepEqual(
    times(prepareEvent({ start: '2026-12-01', end: '2026-12-03', allDay: false, view: 'month' }, CONTEXT)),
    ['2026-12-01', '10:15', '2026-12-03', '11:15']
  );
  // All-day slot of the week view: dates kept, times prefilled
  const allDay = prepareEvent({ start: '2026-12-01', end: '2026-12-01', allDay: true, view: 'agendaWeek' }, CONTEXT);
  assert.equal(allDay.allDay, true);
  assert.deepEqual(times(allDay), ['2026-12-01', '10:15', '2026-12-01', '11:15']);
});

test('existing events', () => {
  const timed = prepareEvent({
    id: '/cal/a', uid: 'a', calendar: '/cal/work/', href: '/cal/work/a.ics', etag: '"e1"', title: 'Meeting',
    start: '2026-11-25T14:00:00+01:00', end: '2026-11-25T15:00:00+01:00', allDay: false,
    location: 'Room 1', description: 'Agenda', color: '#3a89c9', icalendar_class: 'PRIVATE', transp: 'TRANSPARENT',
    reminders: [{ count: 15, unit: 'minutes' }],
  }, { ...CONTEXT, defaultReminder: { count: 1, unit: 'days' } });
  assert.equal(timed.isNew, false);
  assert.deepEqual(times(timed), ['2026-11-25', '14:00', '2026-11-25', '15:00']);
  assert.equal(timed.calendar, '/cal/work/');
  assert.equal(timed.icalendarClass, 'PRIVATE');
  // The default reminder is only for new events
  assert.deepEqual(timed.reminders, [{ count: 15, unit: 'minutes' }]);

  // Server values in UTC are shown in the user's time zone
  assert.deepEqual(times(prepareEvent({ id: 'x', start: '2026-11-25T13:00:00+00:00', end: '2026-11-25T14:00:00+00:00' }, CONTEXT)),
    ['2026-11-25', '14:00', '2026-11-25', '15:00']);

  // All-day events end exclusive in the calendar: the form shows the last day
  const allDay = prepareEvent({ id: 'b', start: '2026-11-24', end: '2026-11-26', allDay: true }, CONTEXT);
  assert.deepEqual(times(allDay), ['2026-11-24', '10:15', '2026-11-25', '11:15']);

  // No end, or end == start: one hour (timed) or the start day (all-day)
  assert.deepEqual(times(prepareEvent({ id: 'c', start: '2026-11-25T14:00:00+01:00', end: null }, CONTEXT)),
    ['2026-11-25', '14:00', '2026-11-25', '15:00']);
  assert.deepEqual(times(prepareEvent({ id: 'd', start: '2026-11-25T14:00:00+01:00', end: '2026-11-25T14:00:00+01:00' }, CONTEXT)),
    ['2026-11-25', '14:00', '2026-11-25', '15:00']);

  // Missing class and transparency: the first option of the old selects
  assert.equal(prepareEvent({ id: 'e', start: '2026-11-25', icalendar_class: null, transp: null }, CONTEXT).icalendarClass, 'PUBLIC');
  assert.equal(prepareEvent({ id: 'e', start: '2026-11-25', icalendar_class: null, transp: null }, CONTEXT).transp, 'OPAQUE');
});

test('default reminder for new events', () => {
  const context = { ...CONTEXT, defaultReminder: { count: 1, unit: 'days' } };
  assert.deepEqual(prepareEvent({ start: '2026-12-01', view: 'month' }, context).reminders, [{ count: 1, unit: 'days' }]);
  assert.deepEqual(prepareEvent({ start: '2026-12-01', view: 'month' }, CONTEXT).reminders, []);
});

test('a single repetition: calendar and repeat rule fixed', () => {
  const repetition = prepareEvent({ id: 'r@1', uid: 'r', calendar: '/cal/work/', rrule: 'FREQ=WEEKLY', recurrence_id: '20261125T130000Z', start: '2026-11-25T14:00:00+01:00' }, CONTEXT);
  assert.equal(repetition.fixedCalendar, true);
  assert.equal(repetition.fixedRule, true);
  const series = prepareEvent({ id: 'r', uid: 'r', calendar: '/cal/work/', rrule: 'FREQ=WEEKLY', start: '2026-11-25T14:00:00+01:00' }, CONTEXT);
  assert.equal(series.fixedRule, false);
});

test('eventPayload', () => {
  const form = prepareEvent({
    id: '/cal/a', uid: 'a', calendar: '/cal/work/', href: '/cal/work/a.ics', etag: '"e1"', title: 'Meeting',
    start: '2026-11-25T14:00:00+01:00', end: '2026-11-25T15:00:00+01:00', reminders: [{ count: 15, unit: 'minutes' }],
  }, CONTEXT);
  assert.deepEqual(eventPayload(form, 'RRULE:FREQ=WEEKLY', TZ), {
    calendar: '/cal/work/', summary: 'Meeting', location: '', description: '', color: '', class: 'PUBLIC', transp: 'OPAQUE',
    allday: false, start: '2026-11-25T13:00:00.000Z', end: '2026-11-25T14:00:00.000Z', timezone: TZ,
    reminders: { count: ['15'], unit: ['minutes'] }, rrule: 'RRULE:FREQ=WEEKLY',
    uid: 'a', href: '/cal/work/a.ics', etag: '"e1"', original_calendar: '/cal/work/',
  });

  // All-day: dates without conversion, the server adds the exclusive end day
  const allDay = { ...form, allDay: true, startDate: '2026-11-24', endDate: '2026-11-25' };
  assert.equal(eventPayload(allDay, '', TZ).start, '2026-11-24T00:00:00.000Z');
  assert.equal(eventPayload(allDay, '', TZ).end, '2026-11-25T00:00:00.000Z');

  // New event: no uid, etag, …
  const created = eventPayload(prepareEvent({ start: '2026-12-01', view: 'month' }, CONTEXT), '', TZ);
  assert.equal('uid' in created, false);
  assert.equal(created.rrule, '');

  // A single repetition: recurrence_id, no repeat rule
  const repetition = prepareEvent({ id: 'r@1', uid: 'r', calendar: '/c/', etag: '"e"', rrule: 'FREQ=WEEKLY', recurrence_id: '20261125T130000Z', start: '2026-11-25T14:00:00+01:00' }, CONTEXT);
  const sent = eventPayload(repetition, 'RRULE:FREQ=WEEKLY', TZ);
  assert.equal(sent.recurrence_id, '20261125T130000Z');
  assert.equal('rrule' in sent, false);
  assert.equal('following' in sent, false);
});

test('this and following repetitions: a new series, calendar and repeat rule can be changed', () => {
  const form = prepareEvent({ id: 'r', uid: 'r', calendar: '/c/', etag: '"e"', rrule: 'FREQ=WEEKLY', recurrence_id: '20261125T130000Z', following: true, start: '2026-11-25T14:00:00+01:00' }, CONTEXT);
  assert.equal(form.fixedCalendar, false);
  assert.equal(form.fixedRule, false);
  const sent = eventPayload(form, 'RRULE:FREQ=DAILY', TZ);
  assert.equal(sent.recurrence_id, '20261125T130000Z');
  assert.equal(sent.following, true);
  assert.equal(sent.rrule, 'RRULE:FREQ=DAILY');
});

test('duplicateEvent: a new event without identity and repeat rule', () => {
  const copy = duplicateEvent({ id: 'r@1', uid: 'r', url: 'u', href: 'h', etag: 'e', rrule: 'FREQ=DAILY', recurrence_id: '1', title: 'T', calendar: '/c/' });
  assert.deepEqual(copy, { title: 'T', calendar: '/c/' });
  assert.equal(prepareEvent({ ...copy, start: '2026-11-25T14:00:00+01:00' }, CONTEXT).isNew, true);
});

test('duplicateEvent: all-day events keep their days (#395)', () => {
  // Three days, 1 to 3 December: the calendar ends on the 4th
  const multi = prepareEvent(duplicateEvent({ id: 'a', allDay: true, start: '2026-12-01', end: '2026-12-04' }), CONTEXT);
  assert.deepEqual([multi.startDate, multi.endDate], ['2026-12-01', '2026-12-03']);
  // One day, with and without the end of the calendar
  const one = prepareEvent(duplicateEvent({ id: 'b', allDay: true, start: '2026-12-01', end: '2026-12-02' }), CONTEXT);
  assert.deepEqual([one.startDate, one.endDate], ['2026-12-01', '2026-12-01']);
  const noEnd = prepareEvent(duplicateEvent({ id: 'c', allDay: true, start: '2026-12-01', end: null }), CONTEXT);
  assert.deepEqual([noEnd.startDate, noEnd.endDate], ['2026-12-01', '2026-12-01']);
  // Timed events are not changed
  const timed = duplicateEvent({ id: 'd', allDay: false, start: '2026-12-01T10:00:00', end: '2026-12-01T11:00:00' });
  assert.equal(timed.end, '2026-12-01T11:00:00');
});
