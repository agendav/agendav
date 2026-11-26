// Entry point of the new Svelte frontend.
// Components are mounted here step by step, next to the old jQuery code.

// Blades CSS - Use conditional build to not clash with Bootstrap 3 for now
import '@anyblades/blades/css/pico.conditional.min.css';
import './transition.css';

import { mount } from 'svelte';
import { loadTranslations } from './lib/i18n.js';
import { on, SHOW_EVENT_DETAILS, SHOW_CALENDAR_MODIFY } from './lib/bridge.js';
import EventDetails from './components/EventDetails.svelte';
import EventDelete from './components/EventDelete.svelte';
import CalendarCreateDialog from './components/CalendarCreateDialog.svelte';
import CalendarDeleteDialog from './components/CalendarDeleteDialog.svelte';
import CalendarModifyDialog from './components/CalendarModifyDialog.svelte';

const translations = loadTranslations();

// Event details popup, opened by app.js when an event is clicked.
// Its delete button deletes the event (with a dialog for recurring events).
const eventDelete = mount(EventDelete, { target: document.body });
const eventDetails = mount(EventDetails, {
  target: document.body,
  props: { ondelete: (event) => eventDelete.remove(event) },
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
