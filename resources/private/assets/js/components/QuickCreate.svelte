<!--
  Quick create: a small popup at the clicked or selected time range in the
  calendar, with the title and, for more than one writable calendar, the
  calendar (the default calendar preselected). Enter saves the event with
  the defaults of the event dialog (lib/eventForm.js). "More details" opens
  the full event dialog with the title and calendar (main.js).
-->
<script>
  import { tick } from 'svelte';
  import { t } from '../lib/i18n.js';
  import { loadConfig } from '../lib/config.js';
  import { post, ApiError } from '../lib/api.js';
  import { calendarList, reloadEvents } from '../lib/calendars.svelte.js';
  import { showApiError } from '../lib/messages.svelte.js';
  import { prepareEvent, eventPayload, addDays } from '../lib/eventForm.js';
  import { toLocale, formatEventDates } from '../lib/calendarText.js';
  import { popupPosition } from '../lib/popup.js';

  /** @type {{ onmore: function(object) }} */
  let { onmore } = $props();

  // Selected time range, null while the popup is closed
  let event = $state(null);
  let form = $state(null);
  // Writable calendars to choose from, the default calendar preselected
  let calendars = $state([]);
  let calendar = $derived(calendars.find((entry) => entry.calendar === form?.calendar));
  let dates = $state('');
  let timeZone = 'UTC';
  let busy = $state(false);
  let top = $state(0);
  let left = $state(0);
  let positioned = $state(false);
  let popup = $state();
  let input = $state();

  // Date and time of the form as a Date whose local fields are the wall
  // clock time, for formatEventDates()
  const wallDate = (date, time) => new Date(date + 'T' + time);

  /**
   * @param {object} selection Selected time range, see prepareEvent() in lib/eventForm.js
   * @param {number} pageX Click position
   * @param {number} pageY Click position
   */
  export async function show(selection, pageX, pageY) {
    const { preferences } = await loadConfig();
    const writable = calendarList.calendars.filter((entry) => entry.writable);
    const found = writable.find((entry) => entry.calendar === preferences.default_calendar) ?? writable[0];
    // No calendar to save in: the event dialog explains it
    if (!found) {
      onmore(selection);
      return;
    }

    timeZone = preferences.timezone;
    form = prepareEvent(selection, {
      timeZone,
      now: new Date(),
      defaultCalendar: found.calendar,
      defaultReminder: preferences.default_reminder,
    });
    const end = form.allDay ? wallDate(addDays(form.endDate, 1), '00:00') : wallDate(form.endDate, form.endTime);
    dates = formatEventDates(
      { start: wallDate(form.startDate, form.allDay ? '00:00' : form.startTime), end, allDay: form.allDay },
      { locale: toLocale(preferences.language), timeFormat: String(preferences.time_format) },
    );
    calendars = writable;
    event = selection;
    busy = false;
    positioned = false;
    await tick();
    ({ top, left } = popupPosition(popup, pageX, pageY));
    positioned = true;
    // Hidden fields can not get the focus, so only after it is shown
    await tick();
    input.focus();
  }

  function close() {
    event = null;
  }

  // Full event dialog with the title and calendar chosen so far
  function more() {
    const selection = { ...event, title: form.summary, calendar: form.calendar };
    close();
    onmore(selection);
  }

  // The browser checks the required title before this runs
  async function submit(domEvent) {
    domEvent.preventDefault();
    busy = true;
    try {
      const result = await post('events/save', eventPayload(form, '', timeZone));
      reloadEvents(result.calendars);
      close();
    } catch (error) {
      if (!(error instanceof ApiError)) {
        throw error;
      }
      showApiError(error, t('messages.error_invalidinput'), t('messages.error_oops'));
    } finally {
      busy = false;
    }
  }

  // A click outside closes the popup. A click into the calendar then opens it again.
  function onMousedown(domEvent) {
    if (event !== null && !popup.contains(domEvent.target)) {
      close();
    }
  }

  function onKeydown(domEvent) {
    if (event !== null && domEvent.key === 'Escape') {
      close();
    }
  }
</script>

<svelte:window onmousedown={onMousedown} onkeydown={onKeydown} />

{#if event !== null}
  <div
    class="quick-create"
    class:positioned
    style:top="{top}px"
    style:left="{left}px"
    bind:this={popup}
    role="dialog"
    aria-label={t('labels.createevent')}
  >
    <!-- Card with a bar in the color of the calendar at the top, like the event popup -->
    <article style:border-top-color={calendar?.color}>
      <form onsubmit={submit}>
        <input
          type="text"
          maxlength="255"
          required
          placeholder={t('labels.summary')}
          aria-label={t('labels.summary')}
          bind:value={form.summary}
          bind:this={input}
        />
        <p class="details">
          {dates}
          {#if calendars.length === 1}
            <br /><span class="calendar-color" style:background-color={calendar.color}></span> {calendar.displayname}
          {/if}
        </p>
        {#if calendars.length > 1}
          <select aria-label={t('labels.calendar')} bind:value={form.calendar}>
            {#each calendars as entry}
              <option value={entry.calendar}>{entry.displayname}</option>
            {/each}
          </select>
        {/if}
        <footer>
          <button type="button" class="secondary outline" onclick={more}>{t('labels.more_details')}</button>
          <button type="submit" disabled={busy} aria-busy={busy}>{t('labels.save')}</button>
        </footer>
      </form>
    </article>
  </div>
{/if}

<style>
  .quick-create {
    position: absolute;
    z-index: 1050;
    width: 320px;
    max-width: calc(100vw - 2rem);
    /* Measured first, then shown at the right place */
    visibility: hidden;
  }

  .quick-create.positioned {
    visibility: visible;
  }

  article {
    margin: 0;
    border-top: 0.375rem solid;
  }

  input {
    margin-bottom: 0.5rem;
  }

  select {
    margin: 0.5rem 0 0;
  }

  .details {
    margin: 0;
    color: var(--pico-muted-color);
  }

  .calendar-color {
    display: inline-block;
    width: 0.75rem;
    height: 0.75rem;
    border-radius: 50%;
    vertical-align: -0.05em;
  }

  footer {
    display: flex;
    justify-content: space-between;
    gap: 0.5rem;
    margin-top: 0.75rem;
  }

  /* Blades makes submit buttons full width */
  footer button {
    width: auto;
    margin: 0;
    padding: 0.375rem 0.75rem;
    font-size: 0.9375rem;
  }
</style>
