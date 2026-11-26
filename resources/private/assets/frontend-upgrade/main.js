// Entry point of the new Svelte frontend.
// Components are mounted here step by step, next to the old jQuery code.

// Blades CSS - Use conditional build to not clash with Bootstrap 3 for now
import '@anyblades/blades/css/pico.conditional.min.css';

import { mount } from 'svelte';
import { loadTranslations } from './lib/i18n.js';
import { on, SHOW_EVENT_DETAILS } from './lib/bridge.js';
import EventDetails from './components/EventDetails.svelte';

const translations = loadTranslations();

// Event details popup, opened by app.js when an event is clicked
const eventDetails = mount(EventDetails, { target: document.body });
on(SHOW_EVENT_DETAILS, async ({ event, pageX, pageY }) => {
  await translations;
  eventDetails.show(event, pageX, pageY);
});
