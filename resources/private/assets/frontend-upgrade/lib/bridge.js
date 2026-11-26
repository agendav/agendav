// Temporary bridge between the new components and the old app.js, which owns
// the calendar (FullCalendar) until it is replaced. Both sides talk through
// DOM events on document. Remove this file together with app.js.

// app.js -> components
export const SHOW_EVENT_DETAILS = 'agendav:show-event-details';
export const SHOW_CALENDAR_MODIFY = 'agendav:show-calendar-modify';
export const SHOW_EVENT_CREATE = 'agendav:show-event-create';
// Messages and expired sessions of app.js, shown by the new frontend
export const NOTIFY = 'agendav:notify';
export const SESSION_EXPIRED = 'agendav:session-expired';

// components -> app.js
export const CALENDARS_CHANGED = 'agendav:calendars-changed';
export const CALENDAR_DELETED = 'agendav:calendar-deleted';
export const EVENT_DELETED = 'agendav:event-deleted';
export const EVENTS_CHANGED = 'agendav:events-changed';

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
