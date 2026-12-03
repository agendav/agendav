<!--
  The calendar view (vkurko/calendar). Replaces FullCalendar 3 and the
  calendar part of the old app.js: views and settings from the preferences,
  events of the shown calendars, drag and drop, resizing, selecting a time
  range, the event popup, "Refresh" and "jump to date".
-->
<script>
  import { Calendar, DayGrid, TimeGrid, List, Interaction } from '@event-calendar/core';
  import '@event-calendar/core/index.css';
  import { untrack } from 'svelte';
  import { t } from '../lib/i18n.js';
  import { get, post, ApiError } from '../lib/api.js';
  import { showMessage, showApiError } from '../lib/messages.svelte.js';
  import { startLoading, stopLoading } from '../lib/loading.js';
  import { calendarList, eventsReload, findCalendar, markWarning, loadCalendars, reloadEvents } from '../lib/calendars.svelte.js';
  import { toLocale, formatEventDates, eventTooltip, textColorFor, wallString, weekNumber } from '../lib/calendarText.js';
  import { iconSvg } from '../lib/icons.js';
  import { faArrowsRotate, faCalendarDays, faPlus, faRotateRight } from '@fortawesome/free-solid-svg-icons';
  import Icon from './Icon.svelte';
  import { faBell } from '@fortawesome/free-regular-svg-icons';

  /**
   * @type {{ config: object, preferences: object, onclick: function(object, number, number), onselect: function(object, number, number), oncreatecalendar: function }}
   *   onclick: event popup (event details, pageX, pageY); onselect: new event for a time range (event, pageX, pageY);
   *   oncreatecalendar: button of the hint shown without any calendar
   */
  let { config, preferences, onclick, onselect, oncreatecalendar } = $props();

  const kiosk = config.calendar_kiosk_mode === true;
  const readOnly = config.calendar_read_only === true;
  const timeZone = preferences.timezone;
  const locale = toLocale(preferences.language);
  const timeFormat = String(preferences.time_format);

  // Length of a time slot, also of the selection when clicking into the week view
  const SLOT_MINUTES = 30;

  // Preference value -> view
  const VIEWS = { month: 'dayGridMonth', week: 'timeGridWeek', day: 'timeGridDay', list: 'listCustom' };

  // Swipe over the calendar: to the next or previous period, like the arrow
  // buttons. Only a clear horizontal movement counts, so scrolling still works.
  const SWIPE_MIN = 50;
  let swipeStart = null;

  function onTouchStart(event) {
    swipeStart = event.touches.length === 1 ? { x: event.touches[0].clientX, y: event.touches[0].clientY } : null;
  }

  function onTouchEnd(event) {
    if (!swipeStart || kiosk || calendarList.empty) {
      return;
    }
    const dx = event.changedTouches[0].clientX - swipeStart.x;
    const dy = event.changedTouches[0].clientY - swipeStart.y;
    swipeStart = null;
    if (Math.abs(dx) < SWIPE_MIN || Math.abs(dx) < Math.abs(dy) * 2) {
      return;
    }
    if (dx < 0) {
      ec.next();
    } else {
      ec.prev();
    }
  }

  let ec = $state();
  let datePicker = $state();
  let container = $state();

  // Events of the server per calendar and range: "url|start|end" -> events
  const cache = new Map();

  // Late answers of an older load (other range, before refetch()) would
  // replace newer events in vkurko/calendar, so they are dropped
  let loadGeneration = 0;

  const isSubscription = (calendar) => calendar.is_subscribed === true;

  function refetch() {
    loadGeneration++;
    ec?.refetchEvents();
  }

  function isCurrentLoad(fetchInfo, startedIn) {
    const view = ec.getView();
    return startedIn === loadGeneration
      && view.activeStart.getTime() === fetchInfo.start.getTime()
      && view.activeEnd.getTime() === fetchInfo.end.getTime();
  }

  // Only the current range stays cached
  function keepCacheFor(start, end) {
    for (const key of cache.keys()) {
      if (!key.endsWith('|' + start + '|' + end)) {
        cache.delete(key);
      }
    }
  }

  function shownCalendars(filter) {
    return calendarList.calendars.filter((calendar) => !calendarList.hidden.includes(calendar.calendar) && filter(calendar));
  }

  /**
   * Events of one calendar for a range, [] if they can not be loaded
   */
  async function fetchCalendarEvents(calendar, start, end) {
    const key = calendar.calendar + '|' + start + '|' + end;
    // The cache holds the request itself, so a second load at the same
    // time waits for it instead of sending another one
    if (!cache.has(key)) {
      cache.set(key, get('events', { calendar: calendar.calendar, is_subscribed: calendar.is_subscribed, timezone: timeZone, start, end }));
    }
    const request = cache.get(key);
    try {
      return (await request).map((event) => toCalendarEvent(event, calendar));
    } catch (error) {
      // Two loads at the same time wait for the same request: only the
      // first one reports its error
      if (cache.get(key) !== request) {
        return [];
      }
      cache.delete(key);
      if (!(error instanceof ApiError)) {
        throw error;
      }
      // Readable calendar whose events are not: warning on the calendar
      if (error.status === 403) {
        markWarning(calendar.calendar, t('labels.calendar_not_readable'));
      } else {
        showMessage(t('messages.error_interfacefailure'), t('messages.error_loadevents', { cal: calendar.calendar }));
      }
      return [];
    }
  }

  /**
   * Event source for the shown calendars that match the filter. The CalDAV
   * calendars and the subscriptions are two sources, so the calendars show
   * up together without waiting for the subscriptions, which can be slow
   * (external feeds).
   */
  function eventSource(filter) {
    return {
      events: (fetchInfo, success, failure) => void fetchEvents(filter, fetchInfo, success, failure),
    };
  }

  async function fetchEvents(filter, fetchInfo, success, failure) {
    const startedIn = loadGeneration;
    const start = wallString(fetchInfo.start, false);
    const end = wallString(fetchInfo.end, false);
    keepCacheFor(start, end);

    let lists;
    try {
      lists = await Promise.all(shownCalendars(filter).map((calendar) => fetchCalendarEvents(calendar, start, end)));
    } catch (error) {
      // Unexpected error: failure() stops the loading indicator of
      // vkurko/calendar, which waits for success() or failure()
      failure(error);
      throw error;
    }

    if (isCurrentLoad(fetchInfo, startedIn)) {
      success(lists.flat());
    } else {
      failure();
    }
  }

  /**
   * Server event -> vkurko/calendar event, colored like its calendar
   */
  function toCalendarEvent(event, calendar) {
    const color = event.color || calendar.color;
    const statusClass = { CANCELLED: 'event-status-cancelled', TENTATIVE: 'event-status-tentative' }[event.status];
    // Events of calendars shared read-only with the user can not be moved
    const editable = !readOnly && !kiosk && !(calendar.is_shared === true && calendar.writable === false);
    return {
      id: event.id,
      title: event.title,
      // All-day events come as midnight UTC ("2026-12-09T00:00:00+00:00").
      // Passed as dates only, so the user's time zone does not move their
      // end into the next day
      start: event.allDay ? event.start.slice(0, 10) : event.start,
      end: event.allDay ? event.end.slice(0, 10) : event.end,
      allDay: event.allDay,
      backgroundColor: color,
      textColor: textColorFor(color),
      classNames: statusClass ? [statusClass] : [],
      editable,
      startEditable: editable,
      durationEditable: editable,
      extendedProps: event,
    };
  }

  // Easter egg of the old calendar, kept on purpose
  const LITTLE_PORTAL = {
    events: () => [{ id: 'little-portal', title: 'Little portal', start: '1985-02-15', end: '1985-02-16', allDay: true, editable: false, backgroundColor: '#E78AEF' }],
  };

  function onEventClick(info) {
    const event = info.event.extendedProps;
    const calendar = findCalendar(event.calendar);
    if (!calendar) {
      showMessage(t('messages.error_interfacefailure'), t('messages.error_calendarnotfound', { calendar: event.calendar }));
      return;
    }
    const allDay = info.event.allDay;
    onclick({
      ...event,
      readable_dates: formatEventDates({ start: info.event.start, end: info.event.end, allDay }, { locale, timeFormat }),
      calendar_name: calendar.displayname,
      calendar_color: calendar.color,
      reminders: event.reminders ?? [],
      actions: !readOnly && calendar.writable !== false,
      recurrent: event.rrule !== undefined,
      // Wall clock times in the user's time zone, for the dialogs
      start: wallString(info.event.start, allDay),
      end: info.event.end ? wallString(info.event.end, allDay) : null,
      allDay,
    }, info.jsEvent.pageX, info.jsEvent.pageY);
  }

  // A selected time range creates an event (like slots_drag_callback()),
  // the quick create popup opens at the pointer
  function onSelect(info) {
    const view = info.view.type;
    const lastDay = new Date(info.end.getFullYear(), info.end.getMonth(), info.end.getDate() - 1);
    const { pageX, pageY } = info.jsEvent;
    ec.unselect();
    if (view === 'dayGridMonth') {
      onselect({ start: wallString(info.start, true), end: wallString(lastDay, true), allDay: false, view: 'month' }, pageX, pageY);
    } else if (info.allDay) {
      onselect({ start: wallString(info.start, true), end: wallString(lastDay, true), allDay: true, view }, pageX, pageY);
    } else {
      onselect({ start: wallString(info.start, false), end: wallString(info.end, false), allDay: false, view }, pageX, pageY);
    }
  }

  // A click selects one slot (one day in the month view and the all-day row),
  // like FullCalendar 3; vkurko/calendar only selects by dragging
  function onDateClick(info) {
    const date = info.date;
    const end = info.allDay
      ? new Date(date.getFullYear(), date.getMonth(), date.getDate() + 1)
      : new Date(date.getFullYear(), date.getMonth(), date.getDate(), date.getHours(), date.getMinutes() + SLOT_MINUTES);
    onSelect({ start: date, end, allDay: info.allDay, view: info.view, jsEvent: info.jsEvent });
  }

  const minutes = (duration) => (duration.days ?? 0) * 24 * 60 + Math.round((duration.seconds ?? 0) / 60);

  /**
   * Moved or resized event: POST /events/drop or /events/resize, then load
   * its calendar again (etag, exceptions). On errors the move is undone.
   */
  async function alterEvent(type, info, delta) {
    const event = info.event.extendedProps;
    const data = {
      uid: event.uid,
      calendar: event.calendar,
      etag: event.etag,
      delta: minutes(delta),
      allday: info.event.allDay,
      was_allday: info.oldEvent.allDay,
      timezone: timeZone,
    };
    if (event.rrule !== undefined) {
      data.recurrence_id = event.recurrence_id;
    }
    startLoading();
    try {
      await post('events/' + type, data);
      reloadEvents([event.calendar]);
    } catch (error) {
      info.revert();
      if (!(error instanceof ApiError)) {
        throw error;
      }
      showApiError(error, t('messages.error_modfailed'), t('messages.error_oops'));
    } finally {
      stopLoading();
    }
  }

  function onEventDidMount(info) {
    const event = info.event.extendedProps;
    info.el.title = eventTooltip({ title: info.event.title, start: info.event.start, end: info.event.end, allDay: info.event.allDay }, timeFormat);

    // Too short for time and title below each other: one line, title first
    const minutes = (info.event.end - info.event.start) / 60000;
    if (!info.event.allDay && minutes <= SLOT_MINUTES) {
      info.el.classList.add('event-short');
    }

    // Icons for repeating events and events with reminders
    const icons = [];
    if (event.rrule !== undefined) {
      icons.push(faRotateRight);
    }
    if (event.reminders?.length > 0) {
      icons.push(faBell);
    }
    const title = info.el.querySelector('.ec-event-title');
    if (icons.length > 0 && title) {
      const span = document.createElement('span');
      span.className = 'event-icons';
      span.innerHTML = icons.map((icon) => iconSvg(icon)).join('');
      title.append(span);
    }
  }

  /**
   * The days shown as columns of the current view, without hidden days
   */
  function shownDays() {
    const view = ec.getView();
    const hidden = options.hiddenDays;
    const days = [];
    for (let day = new Date(view.activeStart); day < view.activeEnd; day.setDate(day.getDate() + 1)) {
      if (!hidden.includes(day.getDay())) {
        days.push(wallString(day, true));
      }
    }
    return days;
  }

  // The day header of a week view switches to that day (not in kiosk mode),
  // like clicking a day header in the old calendar
  function onContainerClick(event) {
    const header = event.target.closest?.('.ec-col-head');
    if (!header || kiosk || ec.getView().type !== 'timeGridWeek') {
      return;
    }
    // The <time> of the header has the date, else count the columns
    const time = header.querySelector('time[datetime]');
    const headers = [...header.parentElement.querySelectorAll(':scope > .ec-col-head')];
    const date = time ? time.getAttribute('datetime').slice(0, 10) : shownDays()[headers.indexOf(header)];
    if (date) {
      ec.setOption('view', 'timeGridDay');
      ec.setOption('date', date);
    }
  }

  // vkurko/calendar shows week numbers only in the month view. The week view
  // gets it in the empty corner above the time axis, like the old calendar.
  const VIEW_BUTTONS = ['dayGridMonth', 'timeGridWeek', 'timeGridDay', 'listCustom'];

  // The active view is only marked by color: tell screen readers as well
  function markActiveView(type) {
    for (const name of VIEW_BUTTONS) {
      container?.querySelector('.ec-' + name)?.setAttribute('aria-pressed', String(name === type));
    }
  }

  function onDatesSet(info) {
    showWeekNumber();
    // On the first load the toolbar is rendered after this callback
    setTimeout(() => markActiveView(info.view.type));
  }

  function showWeekNumber() {
    requestAnimationFrame(() => {
      const view = ec?.getView();
      const corner = container?.querySelector('.ec-time-grid .ec-header > .ec-sidebar');
      if (!options.weekNumbers || view?.type !== 'timeGridWeek' || !corner) {
        return;
      }
      corner.innerHTML = '<span class="week-number">' + weekNumber(view.currentStart, options.firstDay) + '</span>';
    });
  }

  /**
   * "Refresh" and the auto-refresh: load the calendar list again, then the
   * events of all calendars (once, like update_calendar_list() of the old
   * app.js). If the list can not be loaded, the shown events stay.
   * @param {boolean} [showLoading] - show the loading indicator for the list
   */
  export function refresh(showLoading = true) {
    cache.clear();
    loadCalendars(showLoading);
  }

  function jumpToDate() {
    datePicker.value = wallString(ec.getOption('date'), true);
    // Over the button, so the browser opens the picker next to it
    const button = container.querySelector('.ec-jumpToDate');
    if (button) {
      const box = button.getBoundingClientRect();
      const origin = container.getBoundingClientRect();
      datePicker.style.top = box.top - origin.top + 'px';
      datePicker.style.left = box.left - origin.left + 'px';
      datePicker.style.width = box.width + 'px';
      datePicker.style.height = box.height + 'px';
    }
    datePicker.showPicker?.();
  }

  // Height: the rest of the window, like calendar_height()
  function height() {
    const top = container ? container.getBoundingClientRect().top + window.scrollY : 0;
    return Math.max(300, window.innerHeight - Math.ceil(top) - 30) + 'px';
  }

  const escapeHtml = (text) => text.replace(/[&<>"']/g, (char) => '&#' + char.charCodeAt(0) + ';');

  const timeOptions = timeFormat === '12'
    ? { hour: 'numeric', minute: '2-digit', hour12: true }
    : { hour: 'numeric', minute: '2-digit', hourCycle: 'h23' };

  let options = $state({
    view: VIEWS[preferences.default_view] ?? 'timeGridWeek',
    views: {
      // Short month names in the title like the week view, fits small screens
      listCustom: {
        type: 'listDay',
        duration: { days: parseInt(preferences.list_days, 10) || 7 },
        titleFormat: { year: 'numeric', month: 'short', day: 'numeric' },
      },
    },
    timeZone,
    locale,
    firstDay: Number(preferences.weekstart) || 0,
    weekNumbers: preferences.show_week_nb === true,
    nowIndicator: preferences.show_now_indicator === true,
    hiddenDays: preferences.hide_weekends ? [0, 6] : [],
    slotMinTime: preferences.working_hours_start || '00:00',
    slotMaxTime: preferences.working_hours_end || '24:00',
    scrollTime: preferences.working_hours_start || '06:00',
    slotDuration: { minutes: SLOT_MINUTES },
    dayMaxEvents: true,
    eventTimeFormat: timeOptions,
    slotLabelFormat: timeOptions,
    height: '600px',
    headerToolbar: kiosk
      ? { start: '', center: 'title', end: '' }
      : { start: 'today prev,next', center: 'title jumpToDate', end: 'dayGridMonth,timeGridWeek,timeGridDay listCustom refresh' },
    buttonText: (text) => ({
      ...text,
      today: t('labels.today'),
      dayGridMonth: t('labels.month'),
      timeGridWeek: t('labels.week'),
      timeGridDay: t('labels.day'),
      listCustom: t('labels.list'),
    }),
    // With icons like the old calendar; "choose a date" only shows its icon,
    // the text is the tooltip and for screen readers
    customButtons: {
      refresh: { text: { html: iconSvg(faArrowsRotate) + ' ' + escapeHtml(t('labels.refresh')) }, click: () => refresh(true) },
      jumpToDate: {
        text: { html: '<span title="' + escapeHtml(t('labels.choose_date')) + '">' + iconSvg(faCalendarDays) + '</span><span class="sr-only">' + escapeHtml(t('labels.choose_date')) + '</span>' },
        click: jumpToDate,
      },
    },
    allDayContent: t('labels.allday'),
    moreLinkContent: (arg) => t('messages.more_events', { count: arg.num }),
    noEventsContent: t('messages.no_events'),
    selectable: !readOnly && !kiosk,
    editable: !readOnly && !kiosk,
    eventSources: [
      eventSource((calendar) => !isSubscription(calendar)),
      eventSource(isSubscription),
      LITTLE_PORTAL,
    ],
    eventClick: kiosk ? undefined : onEventClick,
    select: onSelect,
    dateClick: readOnly || kiosk ? undefined : onDateClick,
    eventDrop: (info) => alterEvent('drop', info, info.delta),
    eventResize: (info) => alterEvent('resize', info, info.endDelta),
    eventDidMount: onEventDidMount,
    datesSet: onDatesSet,
    viewDidMount: showWeekNumber,
    loading: (isLoading) => (isLoading ? startLoading() : stopLoading()),
  });

  // The list or the shown calendars changed: load the events again
  $effect(() => {
    calendarList.calendars;
    calendarList.hidden.length;
    untrack(() => refetch());
  });

  // A dialog changed events of some calendars
  $effect(() => {
    if (eventsReload.count === 0) {
      return;
    }
    const urls = eventsReload.urls;
    untrack(() => {
      for (const key of [...cache.keys()]) {
        if (urls === null || urls.some((url) => key.startsWith(url + '|'))) {
          cache.delete(key);
        }
      }
      refetch();
    });
  });

  $effect(() => {
    options.height = height();
    const onResize = () => (options.height = height());
    window.addEventListener('resize', onResize);
    return () => window.removeEventListener('resize', onResize);
  });

  /**
   * The date shown in the calendar, for the "Create event" button
   */
  export function currentDate() {
    return wallString(ec.getOption('date'), true);
  }
</script>

<!-- svelte-ignore a11y_click_events_have_key_events, a11y_no_static_element_interactions -->
<div
  bind:this={container}
  class="calendar"
  class:ec-dark={preferences.color_scheme === 'dark'}
  class:ec-auto-dark={preferences.color_scheme === 'auto'}
  class:kiosk
  onclick={onContainerClick}
  ontouchstart={onTouchStart}
  ontouchend={onTouchEnd}
>
  <Calendar bind:this={ec} plugins={[DayGrid, TimeGrid, List, Interaction]} {options} />
  {#if calendarList.empty}
    <!-- No calendar at all: a hint over the calendar instead of an empty grid -->
    <div class="empty-state">
      <article>
        <p>{t('messages.notice_no_calendars')}</p>
        {#if !readOnly}
          <button type="button" onclick={oncreatecalendar}><Icon icon={faPlus} /> {t('labels.create_calendar')}</button>
        {/if}
      </article>
    </div>
  {/if}
  <input
    type="date"
    class="jump-to-date"
    tabindex="-1"
    aria-hidden="true"
    bind:this={datePicker}
    onchange={() => datePicker.value && ec.setOption('date', datePicker.value)}
  />
</div>

<style>
  .calendar {
    position: relative;
  }

  .calendar,
  .calendar :global(*) {
    touch-action: pan-y pinch-zoom;
  }

  /* Native date picker of the "jump to date" button, not shown itself.
     jumpToDate() puts it over the button. */
  .jump-to-date {
    position: absolute;
    top: 0;
    left: 0;
    width: 0;
    height: 0;
    margin: 0;
    border: 0;
    padding: 0;
    opacity: 0;
    pointer-events: none;
  }

  /* Hint without any calendar: a card in the middle, the grid stays visible
     behind it but can not be clicked, the toolbar can */
  .empty-state {
    position: absolute;
    inset: 0;
    z-index: 10;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: var(--pico-spacing);
  }

  .empty-state article {
    margin: 0;
    text-align: center;
  }

  .empty-state button {
    margin: 0;
  }

  /* The toolbar stays usable above the hint (views, "Refresh") */
  .calendar :global(.ec-toolbar) {
    position: relative;
    z-index: 11;
  }

  /* Day headers of the week view switch to that day */
  .calendar:not(.kiosk) :global(.ec-time-grid .ec-col-head) {
    cursor: pointer;
  }

  /* Date of today in bold: the background color alone is hard to see and
     not enough without seeing colors (WCAG 1.4.1) */
  .calendar :global(:is(.ec-col-head.ec-today, .ec-day.ec-today .ec-day-head) time) {
    font-weight: 600;
  }

  :global(.ec-event.event-status-cancelled .ec-event-title) {
    text-decoration: line-through;
  }

  :global(.ec-time-grid .ec-event.event-short .ec-event-body) {
    flex-direction: row;
    gap: 0.25em;
    overflow: hidden;
  }

  /* The title keeps its space, the time is cut first */
  :global(.ec-time-grid .ec-event.event-short .ec-event-title) {
    order: -1;
    position: static;
    flex-shrink: 0;
    max-width: 100%;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  :global(.ec-time-grid .ec-event.event-short .ec-event-time) {
    flex-shrink: 1;
    min-width: 0;
    text-overflow: ellipsis;
  }

  :global(.ec-event.event-status-tentative) {
    opacity: 0.6;
  }

  :global(.ec-event .event-icons) {
    margin-left: 3px;
    font-size: 90%;
  }

  :global(.ec-event .event-icons .icon) {
    margin-right: 2px;
  }

  /* Phones: the toolbar wraps into several lines */
  @media (max-width: 767px) {
    .calendar :global(.ec-toolbar) {
      flex-wrap: wrap;
      gap: 0.5rem;
    }

    .calendar :global(.ec-title) {
      font-size: 1.25rem;
    }
  }

  /* Week number in the corner of the week view (showWeekNumber) */
  :global(.ec-time-grid .ec-header > .ec-sidebar) {
    display: flex;
    align-items: center;
    justify-content: center;
  }

  :global(.ec-time-grid .week-number) {
    font-size: 0.85em;
    color: var(--pico-muted-color);
  }

  /* Calendar colors are often pastel, dim them to fit the dark background */
  .ec-dark :global(.ec-event) {
    filter: brightness(0.8);
  }

  @media (prefers-color-scheme: dark) {
    .ec-auto-dark :global(.ec-event) {
      filter: brightness(0.8);
    }
  }
</style>
