// Repeat rules (iCalendar RRULE) for the "Repeat" tab of the event dialog and
// their text for the user, with rrule.js. Same behavior as repeat-form.js in
// the old code, see rrule.test.js.

import * as rrulePackage from 'rrule';
import { t } from './i18n.js';
import { zonedToUtc, zonedParts } from './datetime.js';

// Vite uses the ES module build of rrule, Node (tests) the CommonJS build
const RRule = rrulePackage.RRule ?? rrulePackage.default.RRule;

// Form values for weekdays, in the order of rrule.js (0 = Monday)
const WEEKDAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

export const FREQUENCIES = {
  daily: RRule.DAILY,
  weekly: RRule.WEEKLY,
  monthly: RRule.MONTHLY,
  yearly: RRule.YEARLY,
};

/**
 * Which optional fields a frequency uses: weekdays for daily and weekly,
 * day of month for monthly, nothing for yearly
 */
export function fieldsFor(frequency) {
  return {
    byDay: frequency === 'daily' || frequency === 'weekly',
    byMonthDay: frequency === 'monthly',
  };
}

/**
 * Empty form state, "does not repeat"
 */
export function emptyRule() {
  return { frequency: 'none', interval: 1, byDay: [], byMonthDay: '', ends: 'never', count: 1, untilDate: '' };
}

/**
 * Builds the RRULE from the form state.
 *
 * "Repeat until" uses the start time of the event. For all-day events it
 * is a date without time (RFC 5545), so it does not depend on the time zone.
 * The end of all-day reminders in the calendar is the day after the last day.
 *
 * @param {object} rule Form state, see emptyRule()
 * @param {{allDay: boolean, startTime: string, timeZone: string}} event
 * @returns {string} "RRULE:FREQ=…", or "" if the event does not repeat
 */
export function buildRule(rule, { allDay, startTime, timeZone }) {
  if (rule.frequency === 'none') {
    return '';
  }

  const fields = fieldsFor(rule.frequency);
  const options = { freq: FREQUENCIES[rule.frequency] };

  if (Number(rule.interval) !== 1) {
    options.interval = Number(rule.interval);
  }
  if (fields.byDay && rule.byDay.length > 0) {
    // Same order as the checkboxes of the old form (Sunday first)
    const order = ['sunday', ...WEEKDAYS.slice(0, 6)];
    options.byweekday = order.filter((day) => rule.byDay.includes(day)).map((day) => WEEKDAYS.indexOf(day));
  }
  if (fields.byMonthDay && rule.byMonthDay !== '') {
    options.bymonthday = Number(rule.byMonthDay);
  }
  if (rule.ends === 'after') {
    options.count = Number(rule.count);
  }
  if (rule.ends === 'date' && rule.untilDate !== '' && !allDay) {
    options.until = new Date(zonedToUtc(rule.untilDate, startTime, timeZone));
  }

  const result = new RRule(options).toString();
  // rrule.js only writes date and time, so the date is added here
  if (rule.ends === 'date' && rule.untilDate !== '' && allDay) {
    return result + ';UNTIL=' + rule.untilDate.replaceAll('-', '');
  }
  return result;
}

/**
 * Date of "repeat until" for the form. rrule.js reads a date without time
 * (all-day events: "UNTIL=20261231") and a date with time ("UNTIL=20261231T130000Z")
 * as the same kind of Date, so a date without time is taken from the text.
 * A date with time is converted to the user's time zone.
 *
 * @param {string} rruleString The rule as text
 * @param {Date} until UNTIL as rrule.js read it
 * @param {string} timeZone
 * @returns {string} "2026-12-31"
 */
function untilDate(rruleString, until, timeZone) {
  const dateOnly = rruleString.match(/UNTIL=(\d{4})(\d{2})(\d{2})(;|$)/);
  if (dateOnly) {
    return dateOnly[1] + '-' + dateOnly[2] + '-' + dateOnly[3];
  }
  return zonedParts(until.toISOString(), timeZone).date;
}

/**
 * Reads an existing RRULE into the form state.
 *
 * Rules the form can not show (for example "the 2nd last Monday") are marked
 * as not reproducible: the dialog then offers to keep the original rule.
 *
 * @param {string} rruleString With or without "RRULE:"
 * @param {{allDay: boolean, startTime: string, timeZone: string}} event
 * @returns {object} Form state plus "reproducible"
 */
export function parseRule(rruleString, event) {
  const parsed = RRule.fromString(rruleString);
  const options = parsed.origOptions;
  const rule = emptyRule();

  const frequency = Object.keys(FREQUENCIES).find((name) => FREQUENCIES[name] === options.freq);
  rule.frequency = frequency ?? 'none';
  if (options.interval) {
    rule.interval = options.interval;
  }
  if (options.count) {
    rule.ends = 'after';
    rule.count = options.count;
  }
  if (options.until) {
    rule.ends = 'date';
    rule.untilDate = untilDate(rruleString, options.until, event.timeZone);
  }
  if (options.bymonthday) {
    rule.byMonthDay = [].concat(options.bymonthday)[0];
  }
  // Only weekdays that are in the rule: rrule.js fills options.byweekday with
  // the weekday of today for weekly rules without BYDAY. Plain weekdays are
  // numbers in options.byweekday; "nth weekday" values like -2MO are only in
  // origOptions and can not be shown.
  if (options.byweekday) {
    for (const day of parsed.options.byweekday ?? []) {
      rule.byDay.push(WEEKDAYS[day]);
    }
  }

  // Like the old form: compare the texts of the rebuilt and the original rule.
  // Without the end date: it is read above, and old all-day rules end with a
  // time, which the rebuilt rule writes as a date.
  const withoutUntil = (rrule) => rrule.replace(/;?UNTIL=[^;]*/, '');
  const rebuilt = buildRule(rule, event);
  rule.reproducible = rebuilt !== ''
    && RRule.fromString(withoutUntil(rebuilt)).toText() === RRule.fromString(withoutUntil(rruleString)).toText();
  return rule;
}

/**
 * Text for the user, like "every 2 weeks on Monday, Wednesday", with the
 * translations of the "rrule.*" messages and the day and month names
 *
 * @param {string} rruleString With or without "RRULE:"
 * @returns {string}
 */
export function explain(rruleString) {
  const language = {
    dayNames: ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'].map((day) => t('labels.' + day)),
    monthNames: ['january', 'february', 'march', 'april', 'may', 'june', 'july', 'august', 'september', 'october', 'november', 'december']
      .map((month) => t('labels.' + month)),
  };
  return RRule.fromString(rruleString).toText((word) => t('rrule.' + word), language);
}
