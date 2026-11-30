<!--
  Sidebar: "Create event" button and the lists of own, shared and subscribed calendars.
  A click on a calendar shows/hides its events, the gear opens the modify dialog.
-->
<script>
  import { t } from '../lib/i18n.js';
  import { calendarList, toggleCalendar, setHidden, isHidden } from '../lib/calendars.svelte.js';
  import { isSidebarHidden, setSidebarHidden } from '../lib/sidebarToggle.js';
  import { faEye, faEyeSlash, faGears, faLock, faPlus, faShare, faTableColumns, faTriangleExclamation } from '@fortawesome/free-solid-svg-icons';
  import Icon from './Icon.svelte';

  /** @type {{ config: object, preferences: object, oncreateevent: function, oncreatecalendar: function, onsubscribe: function, onmodify: function(object) }} */
  let { config, preferences, oncreateevent, oncreatecalendar, onsubscribe, onmodify } = $props();

  const readOnly = config.calendar_read_only === true;

  let own = $derived(calendarList.calendars.filter((calendar) => calendar.is_shared !== true && calendar.is_subscribed !== true));
  let shared = $derived(calendarList.calendars.filter((calendar) => calendar.is_shared === true));
  let subscribed = $derived(calendarList.calendars.filter((calendar) => calendar.is_shared !== true && calendar.is_subscribed === true));

  // Folded sidebar (wide screens only, see lib/sidebarToggle.js)
  let sidebarHidden = $state(isSidebarHidden());

  function toggleSidebar() {
    sidebarHidden = !sidebarHidden;
    setSidebarHidden(sidebarHidden);
  }

  // "Show/hide all shared calendars" toggles between both states
  let sharedShown = $state(true);

  function toggleShared() {
    sharedShown = !sharedShown;
    for (const calendar of shared) {
      setHidden(calendar.calendar, !sharedShown);
    }
  }
</script>

{#snippet entry(calendar)}
  <li
    data-calendar-url={calendar.url}
    class="available_calendar"
    class:default_calendar={calendar.calendar === preferences.default_calendar}
    class:hidden_calendar={isHidden(calendar.calendar)}
  >
    <button
      type="button"
      class="calendar_toggle"
      aria-pressed={!isHidden(calendar.calendar)}
      title={calendarList.warnings[calendar.calendar] ?? (calendar.is_owned ? undefined : t('messages.info_sharedby', { user: calendar.owner }))}
      onclick={() => toggleCalendar(calendar.calendar)}
    >
      <span class="calendar_color" style:--calendar-color={calendar.color}></span>
      <span class="text">{calendar.displayname}</span>
      <span class="icons">
        {#if calendarList.warnings[calendar.calendar]}
          <span class="calendar_warning" title={calendarList.warnings[calendar.calendar]}><Icon icon={faTriangleExclamation} /></span>
        {/if}
        {#if calendar.is_shared && !calendar.writable}
          <span title={t('labels.readonly')}><Icon icon={faLock} /></span>
        {/if}
        {#if calendar.is_owned && calendar.shares?.length > 0}
          <span title={t('labels.currentlysharing')}><Icon icon={faShare} /></span>
        {/if}
      </span>
    </button>
    {#if !readOnly}
      <button type="button" class="cfg" title={t('labels.modifycalendar')} aria-label={t('labels.modifycalendar')} onclick={() => onmodify(calendar)}>
        <Icon icon={faGears} />
      </button>
    {/if}
  </li>
{/snippet}

<div id="shortcuts" class="block">
  <button
    type="button"
    id="sidebar_toggle"
    aria-controls="sidebar"
    aria-expanded={!sidebarHidden}
    aria-label={t('labels.toggle_sidebar')}
    title={t('labels.toggle_sidebar')}
    onclick={toggleSidebar}
  >
    <Icon icon={faTableColumns} />
  </button>
  {#if !readOnly}
    <button id="shortcut_add_event" class="secondary" disabled={calendarList.empty || !calendarList.loaded} onclick={oncreateevent}>
      <Icon icon={faPlus} /> {t('labels.createevent')}
    </button>
  {/if}
</div>

<section class="block calendar_list" id="own_calendar_list" aria-labelledby="own_calendar_list_title">
  <header>
    <h3 id="own_calendar_list_title">{t('labels.calendars')}</h3>
    {#if !readOnly}
      <button type="button" id="calendar_add" class="icon-button" title={t('labels.create_calendar')} aria-label={t('labels.create_calendar')} onclick={oncreatecalendar}>
        <Icon icon={faPlus} />
      </button>
    {/if}
  </header>
  <ul>
    {#each own as calendar (calendar.calendar)}{@render entry(calendar)}{/each}
  </ul>
</section>

{#if shared.length > 0}
  <section class="block calendar_list shared_calendars" id="shared_calendar_list" aria-labelledby="shared_calendar_list_title">
    <header>
      <h3 id="shared_calendar_list_title">{t('labels.shared_calendars')}</h3>
      <button type="button" id="toggle_all_shared_calendars" class="icon-button" title={t('labels.toggleallcalendars')} aria-label={t('labels.toggleallcalendars')} onclick={toggleShared}>
        <Icon icon={sharedShown ? faEyeSlash : faEye} />
      </button>
    </header>
    <ul>
      {#each shared as calendar (calendar.calendar)}{@render entry(calendar)}{/each}
    </ul>
  </section>
{/if}

{#if config.enable_calendar_subscriptions}
  <section class="block calendar_list subscribed_calendars" id="subscribed_calendar_list" aria-labelledby="subscribed_calendar_list_title">
    <header>
      <h3 id="subscribed_calendar_list_title">{t('labels.subscribed_calendars')}</h3>
      {#if !readOnly}
        <button type="button" id="calendar_subscribe" class="icon-button" title={t('labels.subscribe_ical')} aria-label={t('labels.subscribe_ical')} onclick={onsubscribe}>
          <Icon icon={faPlus} />
        </button>
      {/if}
    </header>
    <ul>
      {#each subscribed as calendar (calendar.calendar)}{@render entry(calendar)}{/each}
    </ul>
  </section>
{/if}
