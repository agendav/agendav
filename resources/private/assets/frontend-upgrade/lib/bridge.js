// Temporary bridge between the new components and the old app.js, which owns
// the calendar (FullCalendar) until it is replaced. Both sides talk through
// DOM events on document. Remove this file together with app.js.

// app.js -> components
export const SHOW_EVENT_DETAILS = 'agendav:show-event-details';

// components -> app.js
export const EVENT_DELETE = 'agendav:event-delete';
export const EVENT_DUPLICATE = 'agendav:event-duplicate';
export const EVENT_MODIFY = 'agendav:event-modify';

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
