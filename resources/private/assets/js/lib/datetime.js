// Dates and times in the user's time zone (preference "timezone"), which can
// differ from the browser's time zone. Uses the browser's Intl, no Moment.js.
//
// Dates are "YYYY-MM-DD" and times "HH:mm", the values of native
// <input type="date"> and <input type="time">. The server expects UTC strings
// like "2026-11-25T13:00:00.000Z" (see docs, development/api: event dates).
//
// Same results as the old code (moment-timezone), see datetime.test.js.

const MINUTE = 60 * 1000;
const DAY = 24 * 60 * MINUTE;

const formatters = new Map();

function formatter(timeZone) {
  if (!formatters.has(timeZone)) {
    formatters.set(timeZone, new Intl.DateTimeFormat('en-US', {
      timeZone,
      hourCycle: 'h23',
      year: 'numeric',
      month: '2-digit',
      day: '2-digit',
      hour: '2-digit',
      minute: '2-digit',
      second: '2-digit',
    }));
  }
  return formatters.get(timeZone);
}

/**
 * Wall clock time of an instant in a time zone
 */
function wallClock(epoch, timeZone) {
  const parts = {};
  for (const { type, value } of formatter(timeZone).formatToParts(new Date(epoch))) {
    parts[type] = Number(value);
  }
  return parts;
}

/**
 * Offset of a time zone from UTC at an instant, in milliseconds
 */
function offsetAt(epoch, timeZone) {
  const wall = wallClock(epoch, timeZone);
  const wallAsUtc = Date.UTC(wall.year, wall.month - 1, wall.day, wall.hour, wall.minute, wall.second);
  return wallAsUtc - Math.floor(epoch / 1000) * 1000;
}

const pad = (number, length = 2) => String(number).padStart(length, '0');

/**
 * Converts a date and time in a time zone to a UTC string for the server.
 *
 * Like moment.tz(): a time that does not exist (the hour skipped when daylight
 * saving time starts) moves forward by the skipped time, a time that exists
 * twice (when daylight saving time ends) uses the first one.
 *
 * @param {string} date "YYYY-MM-DD"
 * @param {string} time "HH:mm"
 * @param {string} timeZone IANA time zone, for example "Europe/Berlin"
 * @returns {string} "YYYY-MM-DDTHH:mm:ss.000Z"
 */
export function zonedToUtc(date, time, timeZone) {
  const [year, month, day] = date.split('-').map(Number);
  const [hour, minute] = time.split(':').map(Number);
  const wallAsUtc = Date.UTC(year, month - 1, day, hour, minute);

  // The offset before and after a possible switch around this time
  const offsetBefore = offsetAt(wallAsUtc - DAY, timeZone);
  const offsetAfter = offsetAt(wallAsUtc + DAY, timeZone);

  // Candidates whose wall clock time in the zone is the wanted one
  const matches = [wallAsUtc - offsetBefore, wallAsUtc - offsetAfter].filter((epoch) => {
    const wall = wallClock(epoch, timeZone);
    return Date.UTC(wall.year, wall.month - 1, wall.day, wall.hour, wall.minute) === wallAsUtc;
  });

  // Exists twice: the first one. Does not exist: the offset before the switch,
  // which moves the time forward by the skipped time.
  const epoch = matches.length > 0 ? Math.min(...matches) : wallAsUtc - offsetBefore;
  return new Date(epoch).toISOString();
}

/**
 * Converts an all-day date to the UTC string the server expects for all-day
 * events. All-day dates are not converted between time zones.
 *
 * @param {string} date "YYYY-MM-DD"
 * @returns {string} "YYYY-MM-DDT00:00:00.000Z"
 */
export function allDayToUtc(date) {
  return date + 'T00:00:00.000Z';
}

/**
 * Splits a date string into date and time in a time zone.
 *
 * Strings with an offset or "Z" (from the server) are converted into the
 * time zone. Strings without (from FullCalendar, for example when a time range
 * is selected) already are the wall clock time and are only split.
 *
 * @param {string} iso "2026-11-25T14:00:00+01:00", "2026-11-25T13:00:00.000Z",
 *                     "2026-11-25T10:00:00" or "2026-11-25"
 * @param {string} timeZone IANA time zone
 * @returns {{date: string, time: string}} "YYYY-MM-DD" and "HH:mm"
 */
export function zonedParts(iso, timeZone) {
  if (!/(Z|[+-]\d\d:?\d\d)$/i.test(iso)) {
    return { date: iso.slice(0, 10), time: iso.length > 10 ? iso.slice(11, 16) : '00:00' };
  }
  const wall = wallClock(Date.parse(iso), timeZone);
  return {
    date: pad(wall.year, 4) + '-' + pad(wall.month) + '-' + pad(wall.day),
    time: pad(wall.hour) + ':' + pad(wall.minute),
  };
}

/**
 * Adds minutes to a date and time in a time zone. Minutes are real time, so
 * across a daylight saving switch the wall clock moves by one hour more or
 * less, like moment's add().
 *
 * @returns {{date: string, time: string}}
 */
export function addMinutes(date, time, minutes, timeZone) {
  const epoch = Date.parse(zonedToUtc(date, time, timeZone)) + minutes * MINUTE;
  return zonedParts(new Date(epoch).toISOString(), timeZone);
}

/**
 * Minutes between two dates and times in a time zone, always positive
 * (like calculate_event_duration() in the old code).
 */
export function minutesBetween(startDate, startTime, endDate, endTime, timeZone) {
  const start = Date.parse(zonedToUtc(startDate, startTime, timeZone));
  const end = Date.parse(zonedToUtc(endDate, endTime, timeZone));
  return Math.abs(end - start) / MINUTE;
}
