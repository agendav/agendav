// The calendar list of the sidebar and which calendars are shown in the
// calendar view. Same rules as update_calendar_list() and the show/hide
// functions of the old app.js.

import { t } from './i18n.js';
import { get, ApiError } from './api.js';
import { loadConfig } from './config.js';
import { showMessage } from './messages.svelte.js';
import { startLoading, stopLoading } from './loading.js';

export const calendarList = $state({
  // Calendars of the list, sorted, without the ones hidden in the preferences
  calendars: [],
  // URLs of calendars whose events are not shown
  hidden: [],
  // URL -> warning text (calendar whose events can not be read)
  warnings: {},
  // No calendars at all, even after asking twice: "Create event" is disabled,
  // the calendar shows a hint with "Create new calendar" (Calendar.svelte)
  empty: false,
  loaded: false,
});

let emptyOnce = false;

/**
 * Sorted like the server's calendar order, then by name
 */
function sortCalendars(calendars) {
  const order = (calendar) => {
    const value = parseInt(calendar.order, 10);
    return Number.isNaN(value) ? 0 : value;
  };
  return calendars.sort((a, b) => order(a) - order(b) || (a.displayname || '').localeCompare(b.displayname || ''));
}

/**
 * Loads the calendar list (GET /calendars)
 *
 * @param {boolean} showLoading Shows the loading indicator (first load, "Refresh")
 */
export async function loadCalendars(showLoading = false) {
  const { config, preferences } = await loadConfig();
  if (showLoading) {
    startLoading();
  }

  let found;
  try {
    found = await get('calendars');
  } catch (error) {
    if (!(error instanceof ApiError)) {
      throw error;
    }
    showMessage(t('messages.error_loading_calendar_list'), error.message);
    return;
  } finally {
    if (showLoading) {
      stopLoading();
    }
  }

  const hiddenInPreferences = preferences.hidden_calendars ?? {};
  const calendars = sortCalendars(found)
    .filter((calendar) => hiddenInPreferences[calendar.calendar] === undefined)
    .map((calendar) => ({
      ...calendar,
      // Missing color: the default color; an alpha channel is not used
      color: calendar.color ? calendar.color.slice(0, 7) : config.default_calendar_color,
    }));

  // Some CalDAV servers (e.g. DAViCal) create the first calendar on the
  // first login: ask once more before telling the user there is none
  if (calendars.length === 0) {
    if (!emptyOnce) {
      emptyOnce = true;
      setTimeout(() => loadCalendars(false), 1);
      return;
    }
    calendarList.calendars = [];
    calendarList.hidden = [];
    calendarList.empty = true;
    return;
  }

  // First load with "calendar.start_hidden": all hidden. Later loads keep
  // the hidden state of each calendar.
  const firstLoad = !calendarList.loaded;
  const urls = calendars.map((calendar) => calendar.calendar);
  calendarList.hidden = firstLoad && config.calendar_start_hidden === true
    ? urls
    : calendarList.hidden.filter((url) => urls.includes(url));
  calendarList.calendars = calendars;
  calendarList.empty = false;
  calendarList.loaded = true;
}

export function isHidden(url) {
  return calendarList.hidden.includes(url);
}

export function setHidden(url, hidden) {
  const others = calendarList.hidden.filter((item) => item !== url);
  calendarList.hidden = hidden ? [...others, url] : others;
}

export function toggleCalendar(url) {
  setHidden(url, !isHidden(url));
}

/**
 * Hides a calendar whose events can not be read and shows a warning on it
 */
export function markWarning(url, message) {
  setHidden(url, true);
  calendarList.warnings = { ...calendarList.warnings, [url]: message };
}

export function findCalendar(url) {
  return calendarList.calendars.find((calendar) => calendar.calendar === url);
}

// Events of these calendars are loaded again (Calendar.svelte watches this);
// null means all calendars
export const eventsReload = $state({ urls: null, count: 0 });

/**
 * Loads the events of calendars again, for example after an event was saved
 *
 * @param {string[]|null} urls Calendar URLs, null for all
 */
export function reloadEvents(urls = null) {
  eventsReload.urls = urls;
  eventsReload.count++;
}
