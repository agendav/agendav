// Entry point of the frontend on the calendar page.

// Blades CSS comes with dist/css/agendav.css (all pages)
import { mount } from 'svelte';
import { loadConfig } from './lib/config.js';
import { loadTranslations } from './lib/i18n.js';
import { loadCalendars } from './lib/calendars.svelte.js';
import { isLoading } from './lib/loading.js';
import { setKioskMode } from './lib/messages.svelte.js';
import { sessionExpired } from './lib/session.js';
import { duplicateEvent } from './lib/eventForm.js';
import { restoreSidebarState } from './lib/sidebarToggle.js';
import Messages from './components/Messages.svelte';
import Sidebar from './components/Sidebar.svelte';
import Calendar from './components/Calendar.svelte';
import EventDetails from './components/EventDetails.svelte';
import EventDelete from './components/EventDelete.svelte';
import EventDialog from './components/EventDialog.svelte';
import EventEditChoice from './components/EventEditChoice.svelte';
import QuickCreate from './components/QuickCreate.svelte';
import CalendarCreateDialog from './components/CalendarCreateDialog.svelte';
import CalendarDeleteDialog from './components/CalendarDeleteDialog.svelte';
import CalendarModifyDialog from './components/CalendarModifyDialog.svelte';

// Keep the session alive: a request every 60 seconds (like keep_session_active())
const KEEPALIVE_INTERVAL = 60 * 1000;
// Load calendars and events again every 5 minutes, not while a dialog is open
// or something is loading
const AUTO_REFRESH_INTERVAL = 5 * 60 * 1000;

async function start() {
  restoreSidebarState();

  let config;
  let preferences;
  try {
    ({ config, preferences } = await loadConfig());
    await loadTranslations();
  } catch (error) {
    // Translations are not loaded, so this message can not be translated
    document.getElementById('calendar_view').textContent = error.message;
    return;
  }

  setKioskMode(config.calendar_kiosk_mode === true);
  mount(Messages, { target: document.body });

  // Dialogs
  const eventDialog = mount(EventDialog, { target: document.body });
  const eventEditChoice = mount(EventEditChoice, { target: document.body, props: { onedit: (event) => eventDialog.show(event) } });
  const eventDelete = mount(EventDelete, { target: document.body });
  const calendarCreate = mount(CalendarCreateDialog, { target: document.body });
  const calendarDelete = mount(CalendarDeleteDialog, { target: document.body });
  const calendarModify = mount(CalendarModifyDialog, { target: document.body, props: { ondelete: (calendar) => calendarDelete.show(calendar) } });

  // Event popup: delete, duplicate, modify (recurring events ask first)
  const eventDetails = mount(EventDetails, {
    target: document.body,
    props: {
      ondelete: (event) => eventDelete.remove(event),
      onduplicate: (event) => eventDialog.show(duplicateEvent(event)),
      onmodify: (event) => (event.rrule ? eventEditChoice.show(event) : eventDialog.show(event)),
    },
  });

  // Quick create for a clicked or selected time range, "More details" opens the dialog
  const quickCreate = mount(QuickCreate, { target: document.body, props: { onmore: (event) => eventDialog.show(event) } });

  // Calendar view
  const calendar = mount(Calendar, {
    target: document.getElementById('calendar_view'),
    props: {
      config,
      preferences,
      onclick: (event, pageX, pageY) => eventDetails.show(event, pageX, pageY),
      onselect: (event, pageX, pageY) => quickCreate.show(event, pageX, pageY),
      oncreatecalendar: () => calendarCreate.show(false),
    },
  });

  // Sidebar with the calendar list
  mount(Sidebar, {
    target: document.getElementById('sidebar_calendars'),
    props: {
      config,
      preferences,
      oncreateevent: () => eventDialog.show({ start: calendar.currentDate(), allDay: false, view: 'month' }),
      oncreatecalendar: () => calendarCreate.show(false),
      onsubscribe: () => calendarCreate.show(true),
      onmodify: (entry) => calendarModify.show(entry),
    },
  });

  loadCalendars(true);
  keepAlive(config);

  setInterval(() => {
    if (document.querySelector('dialog[open]') || isLoading()) {
      return;
    }
    calendar.refresh(false);
  }, AUTO_REFRESH_INTERVAL);

  // Kiosk mode: reload the whole page every night at 00:05, so the visible
  // date range moves forward
  if (config.calendar_kiosk_mode === true) {
    const now = new Date();
    const nextReload = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1, 0, 5, 0);
    setTimeout(() => window.location.reload(), nextReload - now);
  }
}

/**
 * GET /keepalive every 60 seconds, the next one only after a successful one
 */
async function keepAlive(config) {
  try {
    const response = await fetch(config.base_app_url + 'keepalive', {
      cache: 'no-store',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
    });
    if (response.status === 401) {
      sessionExpired();
      return;
    }
    if (!response.ok) {
      return;
    }
  } catch (error) {
    return;
  }
  setTimeout(() => keepAlive(config), KEEPALIVE_INTERVAL);
}

start();
