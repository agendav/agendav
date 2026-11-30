// Texts for events in the calendar: dates in the event popup, the hover
// tooltip, time formats and text colors. Replaces Moment.js and
// AgenDAVDateAndTime of the old datetime.js, see calendarText.test.js.
//
// Dates are JavaScript Date objects whose local fields are the wall clock
// time in the user's time zone, as vkurko/calendar passes them.

/**
 * AgenDAV language ("de_DE", "en") to a locale for Intl ("de-DE", "en")
 */
export function toLocale(language) {
  return (language || 'en').replace('_', '-');
}

/**
 * Time like the old preference formats: "14:30" (24) or "02:30 PM" (12)
 */
export function formatTime(date, timeFormat) {
  const hours = date.getHours();
  const minutes = String(date.getMinutes()).padStart(2, '0');
  if (String(timeFormat) === '12') {
    const hour12 = String(((hours + 11) % 12) + 1).padStart(2, '0');
    return hour12 + ':' + minutes + ' ' + (hours < 12 ? 'AM' : 'PM');
  }
  return String(hours).padStart(2, '0') + ':' + minutes;
}

/**
 * Long date in the user's language, like Moment.js "LL": "November 25, 2026",
 * "25. November 2026"
 */
export function formatDate(date, locale) {
  const wall = new Date(Date.UTC(date.getFullYear(), date.getMonth(), date.getDate()));
  return new Intl.DateTimeFormat(locale, { dateStyle: 'long', timeZone: 'UTC' }).format(wall);
}

const sameDay = (a, b) => a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth() && a.getDate() === b.getDate();
const addDays = (date, days) => new Date(date.getFullYear(), date.getMonth(), date.getDate() + days, date.getHours(), date.getMinutes());

/**
 * Start and end of an event as text for the event popup, like
 * formatEventDates() of the old code:
 * - all-day: "November 24, 2026" or "November 24, 2026 - November 26, 2026"
 *   (the calendar's end is exclusive)
 * - timed: "November 25, 2026 14:00 - 15:00", or with the end date if it
 *   ends on another day
 * - timed without duration: only the start
 *
 * @param {{start: Date, end: Date|null, allDay: boolean}} event
 * @param {{locale: string, timeFormat: string}} options
 */
export function formatEventDates({ start, end, allDay }, { locale, timeFormat }) {
  if (allDay) {
    const last = end ? addDays(end, -1) : start;
    let result = formatDate(start, locale);
    if (!sameDay(start, last) && last > start) {
      result += ' - ' + formatDate(last, locale);
    }
    return result;
  }

  const startText = formatDate(start, locale) + ' ' + formatTime(start, timeFormat);
  if (!end || end.getTime() === start.getTime()) {
    return startText;
  }
  const endText = sameDay(start, end)
    ? formatTime(end, timeFormat)
    : formatDate(end, locale) + ' ' + formatTime(end, timeFormat);
  return startText + ' - ' + endText;
}

/**
 * Hover tooltip of an event: the title, for timed events with the times
 */
export function eventTooltip({ title, start, end, allDay }, timeFormat) {
  if (allDay) {
    return title;
  }
  const endText = end && end.getTime() !== start.getTime() ? ' - ' + formatTime(end, timeFormat) : '';
  return formatTime(start, timeFormat) + endText + ' ' + title;
}

/**
 * Text color for a background color: black or white, whichever has the
 * higher contrast (relative luminance and contrast ratio of WCAG 2)
 */
export function textColorFor(color) {
  const value = parseInt(String(color).replace('#', '').slice(0, 6), 16);
  const channels = [value >>> 16, (value >>> 8) & 0xff, value & 0xff].map((channel) => {
    const c = channel / 255;
    return c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
  });
  const luminance = 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
  const contrastWithWhite = 1.05 / (luminance + 0.05);
  const contrastWithBlack = (luminance + 0.05) / 0.05;
  return contrastWithWhite > contrastWithBlack ? '#ffffff' : '#000000';
}

/**
 * Wall clock date and time of a Date as "YYYY-MM-DDTHH:mm:ss" without offset,
 * or "YYYY-MM-DD" for all-day dates (for the event dialog)
 */
export function wallString(date, allDay) {
  const pad = (number) => String(number).padStart(2, '0');
  const day = date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate());
  return allDay ? day : day + 'T' + pad(date.getHours()) + ':' + pad(date.getMinutes()) + ':00';
}

/**
 * Week number label like the month view of vkurko/calendar shows it ("W48"):
 * ISO weeks, Western weeks if the week starts on Sunday
 * @param {Date} date - a day of the week (wall clock)
 * @param {number} firstDay - 0 Sunday, 1 Monday
 * @returns {string}
 */
export function weekNumber(date, firstDay) {
  const day = new Date(Date.UTC(date.getFullYear(), date.getMonth(), date.getDate()));
  if (firstDay === 0) {
    // Western: the Saturday of this week decides the year
    day.setUTCDate(day.getUTCDate() + 6 - day.getUTCDay());
  } else {
    // ISO: the Thursday of this week decides the year
    day.setUTCDate(day.getUTCDate() + 4 - (day.getUTCDay() || 7));
  }
  const yearStart = Date.UTC(day.getUTCFullYear(), 0, 1);
  const week = Math.ceil(((day - yearStart) / 86400000 + 1) / 7);
  return 'W' + String(week).padStart(2, '0');
}
