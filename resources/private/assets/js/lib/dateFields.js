// Date and time fields of the event dialog in the format of the user's
// preferences (date_format, time_format), like the old jQuery date and time
// pickers. Inside the form all values stay ISO: "2026-11-27" and "14:05".

// Order of day, month, year and the separator per date_format preference
const DATE_FORMATS = {
  ymd: { order: ['y', 'm', 'd'], separator: '-' },
  dmy: { order: ['d', 'm', 'y'], separator: '/' },
  dmy_dot: { order: ['d', 'm', 'y'], separator: '.' },
  mdy: { order: ['m', 'd', 'y'], separator: '/' },
};

const pad = (number) => String(number).padStart(2, '0');

const formatOf = (dateFormat) => DATE_FORMATS[dateFormat] ?? DATE_FORMATS.ymd;

/**
 * "2026-11-27" -> "27.11.2026" (dmy_dot); "" stays ""
 * @param {string} iso
 * @param {string} dateFormat - ymd, dmy, dmy_dot or mdy
 * @returns {string}
 */
export function formatDateField(iso, dateFormat) {
  if (!iso) {
    return '';
  }
  const [y, m, d] = iso.split('-');
  const parts = { y, m, d };
  const { order, separator } = formatOf(dateFormat);
  return order.map((part) => parts[part]).join(separator);
}

/**
 * Typed date -> "2026-11-27", or null if it is no valid date. Any of
 * ". / - " separates the parts, day and month may have one digit, a two
 * digit year means 20xx.
 * @param {string} text
 * @param {string} dateFormat - ymd, dmy, dmy_dot or mdy
 * @returns {string|null}
 */
export function parseDateField(text, dateFormat) {
  const numbers = text.trim().split(/[./\-\s]+/);
  const { order } = formatOf(dateFormat);
  if (numbers.length !== 3 || !numbers.every((number) => /^\d+$/.test(number))) {
    return null;
  }
  const parts = {};
  order.forEach((part, index) => (parts[part] = numbers[index]));
  if (parts.y.length === 2) {
    parts.y = '20' + parts.y;
  }
  if (parts.y.length !== 4 || parts.m.length > 2 || parts.d.length > 2) {
    return null;
  }
  const year = Number(parts.y);
  const month = Number(parts.m);
  const day = Number(parts.d);
  // Rejects days that do not exist, like 31 February
  const date = new Date(Date.UTC(year, month - 1, day));
  if (date.getUTCFullYear() !== year || date.getUTCMonth() !== month - 1 || date.getUTCDate() !== day) {
    return null;
  }
  return parts.y + '-' + pad(month) + '-' + pad(day);
}

/**
 * Hint for an empty date field, like "dd.mm.yyyy"
 * @param {string} dateFormat
 * @returns {string}
 */
export function datePattern(dateFormat) {
  const { order, separator } = formatOf(dateFormat);
  const names = { y: 'yyyy', m: 'mm', d: 'dd' };
  return order.map((part) => names[part]).join(separator);
}

/**
 * "14:05" -> "14:05" (24) or "2:05 PM" (12), like the old timepicker
 * @param {string} time - "HH:MM"
 * @param {string} timeFormat - "24" or "12"
 * @returns {string}
 */
export function formatTimeField(time, timeFormat) {
  if (!time) {
    return '';
  }
  const [hours, minutes] = time.split(':').map(Number);
  if (String(timeFormat) !== '12') {
    return pad(hours) + ':' + pad(minutes);
  }
  const suffix = hours < 12 ? 'AM' : 'PM';
  return ((hours % 12) || 12) + ':' + pad(minutes) + ' ' + suffix;
}

/**
 * Typed time -> "HH:MM", or null. Accepts "14:05", "14.05", "1405", "9",
 * and with am/pm "2:05 pm", "2pm", "12 am" (in both time formats).
 * @param {string} text
 * @returns {string|null}
 */
export function parseTimeField(text) {
  const match = text.trim().toLowerCase().match(/^(\d{1,2})(?:[:.]?(\d{2}))?\s*([ap])?\.?\s*m?\.?$/);
  if (!match) {
    return null;
  }
  let hours = Number(match[1]);
  const minutes = Number(match[2] ?? 0);
  const half = match[3];
  if (minutes > 59) {
    return null;
  }
  if (half) {
    if (hours < 1 || hours > 12) {
      return null;
    }
    hours = (hours % 12) + (half === 'p' ? 12 : 0);
  } else if (hours > 23) {
    return null;
  }
  return pad(hours) + ':' + pad(minutes);
}
