// Form state of the event dialog: defaults when it opens and the data sent
// when it is saved. Same rules as open_event_edit_dialog() and the
// AgenDAVDateAndTime helpers of the old code, see eventForm.test.js.

import { zonedParts, zonedToUtc, allDayToUtc, addMinutes } from './datetime.js';

const DAY = 24 * 60 * 60 * 1000;

/**
 * Adds days to a "YYYY-MM-DD" date
 */
export function addDays(date, days) {
  const [year, month, day] = date.split('-').map(Number);
  return new Date(Date.UTC(year, month - 1, day) + days * DAY).toISOString().slice(0, 10);
}

/**
 * The given date at the next quarter hour from now (like approxNearest()):
 * the current hour plus the minutes rounded up to 15, so 23:50 becomes 00:00
 * of the next day
 *
 * @returns {{date: string, time: string}}
 */
export function nextQuarter(date, now, timeZone) {
  const current = zonedParts(now.toISOString(), timeZone);
  const [hour, minute] = current.time.split(':').map(Number);
  const hourStart = String(hour).padStart(2, '0') + ':00';
  return addMinutes(date, hourStart, Math.ceil(minute / 15) * 15, timeZone);
}

/**
 * Form state for an event, a new one or an existing one.
 *
 * @param {object} event Event data: from the calendar (start/end as ISO strings,
 *   allDay, title, …), a selected time range ({start, end, allDay, view}) or
 *   the "Create event" button ({start, view: 'month'})
 * @param {{timeZone: string, now: Date, defaultCalendar: string, defaultReminder: object|null}} context
 */
export function prepareEvent(event, { timeZone, now, defaultCalendar, defaultReminder }) {
  const isNew = event.id === undefined;
  const allDay = event.allDay === true;

  let start = zonedParts(event.start, timeZone);
  let end = event.end ? zonedParts(event.end, timeZone) : null;

  // New events from the month view or the "Create event" button have no time:
  // the next quarter hour, ending one hour later
  if (isNew && event.view === 'month') {
    start = nextQuarter(start.date, now, timeZone);
    const quarter = nextQuarter(end ? end.date : start.date, now, timeZone);
    end = addMinutes(quarter.date, quarter.time, 60, timeZone);
  }

  // All-day events end exclusive in the calendar, the form shows the last day
  if (!isNew && allDay && end) {
    end = { date: addDays(end.date, -1), time: end.time };
  }

  // No end, or the same as the start: the start (all-day) or one hour later
  if (end === null || (end.date === start.date && end.time === start.time)) {
    end = allDay ? { ...start } : addMinutes(start.date, start.time, 60, timeZone);
  }

  // All-day events have no time; give the time fields a useful value in case
  // "all day" is unchecked
  if (allDay) {
    start = nextQuarter(start.date, now, timeZone);
    const quarter = nextQuarter(end.date, now, timeZone);
    end = addMinutes(quarter.date, quarter.time, 60, timeZone);
  }

  // A single repetition of a recurring event: calendar and repeat rule can
  // only be changed on the whole series, or on this and all following ones
  const following = event.following === true;
  const isRepetition = Boolean(event.rrule) && event.recurrence_id !== undefined && !following;

  let reminders = (event.reminders ?? []).map((reminder) => ({ count: reminder.count, unit: reminder.unit }));
  if (isNew && reminders.length === 0 && defaultReminder) {
    reminders = [{ count: defaultReminder.count, unit: defaultReminder.unit }];
  }

  return {
    isNew,
    id: event.id,
    uid: event.uid,
    href: event.href,
    etag: event.etag,
    originalCalendar: event.calendar,
    recurrenceId: event.recurrence_id,
    following,
    hasExceptions: event.has_exceptions === true,
    calendar: event.calendar ?? defaultCalendar,
    fixedCalendar: isRepetition,
    fixedRule: isRepetition,
    summary: event.title ?? '',
    location: event.location ?? '',
    description: event.description ?? '',
    color: event.color ?? '',
    icalendarClass: event.icalendar_class || 'PUBLIC',
    transp: event.transp || 'OPAQUE',
    allDay,
    startDate: start.date,
    startTime: start.time,
    endDate: end.date,
    endTime: end.time,
    rrule: event.rrule ?? '',
    reminders,
  };
}

/**
 * Data for POST /events/save
 *
 * @param {object} form Form state from prepareEvent(), changed by the dialog
 * @param {string} rrule Repeat rule from the "Repeat" tab ("" for none)
 * @param {string} timeZone
 */
export function eventPayload(form, rrule, timeZone) {
  const data = {
    calendar: form.calendar,
    summary: form.summary,
    location: form.location,
    description: form.description,
    color: form.color,
    class: form.icalendarClass,
    transp: form.transp,
    allday: form.allDay,
    start: form.allDay ? allDayToUtc(form.startDate) : zonedToUtc(form.startDate, form.startTime, timeZone),
    end: form.allDay ? allDayToUtc(form.endDate) : zonedToUtc(form.endDate, form.endTime, timeZone),
    timezone: timeZone,
    reminders: {
      count: form.reminders.map((reminder) => String(reminder.count)),
      unit: form.reminders.map((reminder) => reminder.unit),
    },
  };

  // The repeat rule of a single repetition can not be changed
  if (!form.fixedRule) {
    data.rrule = rrule;
  }

  if (!form.isNew) {
    data.uid = form.uid;
    data.href = form.href;
    data.etag = form.etag;
    data.original_calendar = form.originalCalendar;
    if (form.recurrenceId !== undefined) {
      data.recurrence_id = form.recurrenceId;
    }
    if (form.following) {
      data.following = true;
    }
  }
  return data;
}

/**
 * Duplicates an event as a copy that is saved as a new event, without id,
 * uid, href, etag and repeat rule.
 * All-day events in the calendar end on the day after the last day (the
 * end is exclusive, see RFC 5545). Therefor the copy here has to move
 * back one day, else every copy is always one day longer than the previous one.
 */
export function duplicateEvent(event) {
  const { id, uid, url, href, etag, rrule, recurrence_id, ...copy } = event;
  if (copy.allDay === true && copy.end && copy.end > copy.start) {
    copy.end = addDays(copy.end.slice(0, 10), -1);
  }
  return copy;
}
