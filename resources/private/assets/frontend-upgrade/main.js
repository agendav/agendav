// Entry point of the new Svelte frontend.
// Components are mounted here step by step, next to the old jQuery code.

// Blades CSS - Use conditional build to not clash with Bootstrap 3 for now
import '@anyblades/blades/css/pico.conditional.min.css';
import './transition.css';

import { mount } from 'svelte';
import { loadTranslations } from './lib/i18n.js';
import { on, SHOW_EVENT_DETAILS, SHOW_CALENDAR_MODIFY, SHOW_EVENT_CREATE, NOTIFY, SESSION_EXPIRED } from './lib/bridge.js';
import { showMessage } from './lib/messages.svelte.js';
import { sessionExpired } from './lib/session.js';
import { duplicateEvent } from './lib/eventForm.js';
import Messages from './components/Messages.svelte';
import EventDetails from './components/EventDetails.svelte';
import EventDelete from './components/EventDelete.svelte';
import EventDialog from './components/EventDialog.svelte';
import EventEditChoice from './components/EventEditChoice.svelte';
import CalendarCreateDialog from './components/CalendarCreateDialog.svelte';
import CalendarDeleteDialog from './components/CalendarDeleteDialog.svelte';
import CalendarModifyDialog from './components/CalendarModifyDialog.svelte';

const translations = loadTranslations();

// Messages in the top right corner, also for app.js (already translated there)
mount(Messages, { target: document.body });
on(NOTIFY, ({ title, message, type }) => showMessage(title, message, type));

// Expired session found by the old code (jQuery requests)
on(SESSION_EXPIRED, async () => {
  await translations;
  sessionExpired();
});

// Event dialog. Recurring events first ask: only this repetition or all.
const eventDialog = mount(EventDialog, { target: document.body });
const eventEditChoice = mount(EventEditChoice, {
  target: document.body,
  props: { onedit: (event) => eventDialog.show(event) },
});

// New events: selected time range or "Create event" button (app.js)
on(SHOW_EVENT_CREATE, async (event) => {
  await translations;
  eventDialog.show(event);
});

// Event details popup, opened by app.js when an event is clicked.
// Its buttons delete, duplicate or modify the event.
const eventDelete = mount(EventDelete, { target: document.body });
const eventDetails = mount(EventDetails, {
  target: document.body,
  props: {
    ondelete: (event) => eventDelete.remove(event),
    onduplicate: (event) => eventDialog.show(duplicateEvent(event)),
    onmodify: (event) => (event.rrule ? eventEditChoice.show(event) : eventDialog.show(event)),
  },
});
on(SHOW_EVENT_DETAILS, async ({ event, pageX, pageY }) => {
  await translations;
  eventDetails.show(event, pageX, pageY);
});

// Create and subscribe dialogs, opened by the "+" buttons of the sidebar
// (missing in read-only mode, the subscribe button also without subscriptions)
const calendarCreate = mount(CalendarCreateDialog, { target: document.body });
document.getElementById('calendar_add')?.addEventListener('click', async () => {
  await translations;
  calendarCreate.show(false);
});
document.getElementById('calendar_subscribe')?.addEventListener('click', async () => {
  await translations;
  calendarCreate.show(true);
});

// Modify dialog, opened by the gear icon of a calendar in the sidebar (app.js).
// Its delete button opens the delete dialog.
const calendarDelete = mount(CalendarDeleteDialog, { target: document.body });
const calendarModify = mount(CalendarModifyDialog, {
  target: document.body,
  props: { ondelete: (calendar) => calendarDelete.show(calendar) },
});
on(SHOW_CALENDAR_MODIFY, async (calendar) => {
  await translations;
  calendarModify.show(calendar);
});
