<!--
  Creates or modifies an event: "General", "Repeat", "Reminders" and
  "Privacy" tabs. Replaces open_event_edit_dialog(), handle_date_and_time()
  and their templates. Defaults and the data sent are in lib/eventForm.js.
  Existing events get a "Download .ics" button in the footer (events/export).
-->
<script>
  import Dialog from './Dialog.svelte';
  import ColorPicker from './ColorPicker.svelte';
  import RepeatRule from './RepeatRule.svelte';
  import Reminders from './Reminders.svelte';
  import DateTimeField from './DateTimeField.svelte';
  import { t } from '../lib/i18n.js';
  import { loadConfig } from '../lib/config.js';
  import { get, post, ApiError } from '../lib/api.js';
  import { reloadEvents } from '../lib/calendars.svelte.js';
  import { showApiError } from '../lib/messages.svelte.js';
  import { prepareEvent, eventPayload } from '../lib/eventForm.js';
  import { addMinutes, minutesBetween } from '../lib/datetime.js';

  let open = $state(false);
  let busy = $state(false);
  let tab = $state('general');
  let form = $state(null);
  let rrule = $state('');
  let calendars = $state([]);
  let colors = $state([]);
  let timeZone = $state('UTC');
  // Formats of the date and time fields (preferences)
  let dateFormat = $state('ymd');
  let timeFormat = $state('24');
  // Opening counter: the tabs are created new for every event
  let opened = $state(0);
  // Duration in minutes, kept when the start time changes
  let duration = 0;

  let baseAppUrl = $state('');

  let calendarColor = $derived(calendars.find((calendar) => calendar.calendar === form?.calendar)?.color);

  // Saved version of an existing event, without reminders and attendees
  let exportUrl = $derived(
    form === null || form.isNew
      ? null
      : baseAppUrl + 'events/export?calendar=' + encodeURIComponent(form.originalCalendar) + '&uid=' + encodeURIComponent(form.uid)
  );

  /**
   * @param {object} event See prepareEvent() in lib/eventForm.js
   */
  export async function show(event) {
    const { config, preferences } = await loadConfig();
    timeZone = preferences.timezone;
    dateFormat = preferences.date_format;
    timeFormat = String(preferences.time_format);
    colors = config.calendar_colors;
    baseAppUrl = config.base_app_url;

    // Writable calendars of the calendar list (not the ones hidden in the preferences)
    const hidden = preferences.hidden_calendars ?? {};
    calendars = (await get('calendars')).filter((calendar) => calendar.writable && hidden[calendar.calendar] === undefined);

    form = prepareEvent(event, {
      timeZone,
      now: new Date(),
      defaultCalendar: preferences.default_calendar,
      defaultReminder: preferences.default_reminder,
    });
    duration = minutesBetween(form.startDate, form.startTime, form.endDate, form.endTime, timeZone);
    rrule = form.rrule;
    tab = 'general';
    busy = false;
    opened++;
    open = true;
  }

  // Moving the start time moves the end, the duration stays (like the old form)
  function onStartTimeChange() {
    const end = addMinutes(form.startDate, form.startTime, duration, timeZone);
    form.endDate = end.date;
    form.endTime = end.time;
  }

  // The end date can not be before the start date: it moves along, like the
  // minDate of the old date picker
  function onStartDateChange() {
    if (form.endDate < form.startDate) {
      form.endDate = form.startDate;
    }
  }

  function onEndTimeChange() {
    duration = minutesBetween(form.startDate, form.startTime, form.endDate, form.endTime, timeZone);
  }

  // The browser checks required fields, dates and times before this runs
  async function submit(event) {
    event.preventDefault();
    busy = true;
    try {
      const result = await post('events/save', eventPayload(form, rrule, timeZone));
      // Reload only the calendars that changed
      reloadEvents(result.calendars);
      open = false;
    } catch (error) {
      if (!(error instanceof ApiError)) {
        throw error;
      }
      showApiError(error, t('messages.error_invalidinput'), t('messages.error_oops'));
    } finally {
      busy = false;
    }
  }

  const TABS = [
    ['general', 'labels.generaloptions'],
    ['repeat', 'labels.repeatoptions'],
    ['reminders', 'labels.remindersoptions'],
    ['privacy', 'labels.workgroupoptions'],
  ];
</script>

<Dialog bind:open title={form?.isNew ? t('labels.createevent') : t('labels.editevent')}>
  {#if form}
    <div role="tablist" class="tabs">
      {#each TABS as [name, label]}
        <button type="button" role="tab" class:active={tab === name} aria-selected={tab === name} onclick={() => (tab = name)}>
          {t(label)}
        </button>
      {/each}
    </div>

    {#key opened}
      <form id="event-form" onsubmit={submit}>
        <div role="tabpanel" hidden={tab !== 'general'}>
          <label>
            {t('labels.summary')}
            <!-- svelte-ignore a11y_autofocus -->
            <input type="text" maxlength="255" required autofocus bind:value={form.summary} />
          </label>

          <label>
            {t('labels.location')}
            <input type="text" maxlength="255" bind:value={form.location} />
          </label>

          <label>
            {t('labels.calendar')}
            <select bind:value={form.calendar} disabled={form.fixedCalendar}>
              {#each calendars as calendar}
                <option value={calendar.calendar}>{calendar.displayname}</option>
              {/each}
            </select>
          </label>

          <label for="event-start-date">{t('labels.startdate')}</label>
          <div class="date-time">
            <DateTimeField type="date" id="event-start-date" required bind:value={form.startDate} format={dateFormat} onchange={onStartDateChange} />
            {#if !form.allDay}
              <DateTimeField type="time" required bind:value={form.startTime} format={timeFormat} onchange={onStartTimeChange} label={t('labels.starttime')} />
            {/if}
          </div>

          <label for="event-end-date">{t('labels.enddate')}</label>
          <div class="date-time">
            <DateTimeField type="date" id="event-end-date" required min={form.startDate} bind:value={form.endDate} format={dateFormat} />
            {#if !form.allDay}
              <DateTimeField type="time" required bind:value={form.endTime} format={timeFormat} onchange={onEndTimeChange} label={t('labels.endtime')} />
            {/if}
          </div>

          <label>
            <input type="checkbox" bind:checked={form.allDay} />
            {t('labels.alldayform')}
          </label>

          <label>
            {t('labels.description')}
            <textarea rows="4" bind:value={form.description}></textarea>
          </label>

          <label for="event-color">{t('labels.color')}</label>
          <ColorPicker id="event-color" bind:value={form.color} {colors} resetColor={calendarColor ?? ''} />
        </div>

        <div role="tabpanel" hidden={tab !== 'repeat'}>
          <RepeatRule
            bind:rrule
            original={form.rrule}
            fixed={form.fixedRule}
            allDay={form.allDay}
            startTime={form.startTime}
            startDate={form.startDate}
            {dateFormat}
            {timeZone}
          />
        </div>

        <div role="tabpanel" hidden={tab !== 'reminders'}>
          <Reminders bind:reminders={form.reminders} />
        </div>

        <div role="tabpanel" hidden={tab !== 'privacy'}>
          <label>
            {t('labels.privacy')}
            <select bind:value={form.icalendarClass}>
              <option value="PUBLIC">{t('labels.public')}</option>
              <option value="PRIVATE">{t('labels.private')}</option>
              <option value="CONFIDENTIAL">{t('labels.confidential')}</option>
            </select>
          </label>
          <label>
            {t('labels.transp')}
            <select bind:value={form.transp}>
              <option value="OPAQUE">{t('labels.opaque')}</option>
              <option value="TRANSPARENT">{t('labels.transparent')}</option>
            </select>
          </label>
        </div>
      </form>
    {/key}
  {/if}

  {#snippet footer()}
    {#if exportUrl}
      <a href={exportUrl} download role="button" class="secondary outline export">{t('labels.export_download')}</a>
    {/if}
    <button type="button" class="secondary" disabled={busy} onclick={() => (open = false)}>{t('labels.cancel')}</button>
    <button type="submit" form="event-form" disabled={busy} aria-busy={busy}>{t('labels.save')}</button>
  {/snippet}
</Dialog>

<style>
  /* Blades sets --pico-color on buttons themselves (white text for filled
     buttons), so these unfilled buttons take the text color of the dialog */
  .tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 0.25rem;
    margin-bottom: var(--pico-spacing);
    border-bottom: 1px solid var(--pico-muted-border-color);
  }

  .tabs button {
    width: auto;
    margin: 0 0 -1px;
    border: 1px solid transparent;
    border-radius: var(--pico-border-radius) var(--pico-border-radius) 0 0;
    background: none;
    color: inherit;
    opacity: 0.7;
  }

  .tabs button.active {
    border-color: var(--pico-muted-border-color) var(--pico-muted-border-color) var(--pico-card-background-color);
    opacity: 1;
  }

  /* Export stays on the left, away from Save */
  .export {
    margin-right: auto !important;
  }

  .date-time {
    display: flex;
    gap: 0.5rem;
  }

  /* Phones: date and time below each other, the date does not fit otherwise */
  @media (max-width: 575px) {
    .date-time {
      flex-direction: column;
      gap: 0;
    }
  }
</style>
