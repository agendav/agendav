// Temporary bridge between the new components and the old app.js, which owns
// the calendar (FullCalendar) until it is replaced. Both sides talk through
// DOM events on document. Remove this file together with app.js.

// app.js -> components
export const SHOW_EVENT_DETAILS = 'agendav:show-event-details';
export const SHOW_CALENDAR_MODIFY = 'agendav:show-calendar-modify';
export const SHOW_EVENT_CREATE = 'agendav:show-event-create';

// components -> app.js
export const CALENDARS_CHANGED = 'agendav:calendars-changed';
export const CALENDAR_DELETED = 'agendav:calendar-deleted';
export const EVENT_DELETED = 'agendav:event-deleted';
export const EVENTS_CHANGED = 'agendav:events-changed';
export const NOTIFY = 'agendav:notify';

/**
 * @param {string} name One of the event names above
 * @param {function(object)} handler Gets the event detail
 */
export function on(name, handler) {
  document.addEventListener(name, (event) => handler(event.detail));
}

/**
 * @param {string} name One of the event names above
 * @param {object} detail
 */
export function fire(name, detail) {
  document.dispatchEvent(new CustomEvent(name, { detail }));
}

/**
 * Shows a message in the message box of app.js (show_error / show_success)
 *
 * @param {string} title
 * @param {string} message
 * @param {string} type "error" or "success"
 */
export function notify(title, message, type = 'error') {
  fire(NOTIFY, { title, message, type });
}

/**
 * Shows an ApiError like send_form() in app.js: expected problems with a
 * title for the context, everything else as an unexpected error
 *
 * @param {import('./api.js').ApiError} error
 * @param {string} title Title for EXCEPTION results, already translated
 * @param {string} unexpectedTitle Title for ERROR results, already translated
 */
export function notifyApiError(error, title, unexpectedTitle) {
  notify(error.result === 'EXCEPTION' ? title : unexpectedTitle, error.message);
}
