<!--
  Sidebar: "Create event" button and the lists of own, shared and subscribed
  calendars. Replaces the calendar list of the old app.js and
  calendar_list_entry.dust. Same markup and CSS classes as before, so the
  old styles apply until the style pass.

  A click on a calendar shows or hides its events, the gear opens the modify dialog.
-->
<script>
  import { t } from '../lib/i18n.js';
  import { calendarList, toggleCalendar, setHidden, isHidden } from '../lib/calendars.svelte.js';

  /** @type {{ config: object, preferences: object, oncreateevent: function, oncreatecalendar: function, onsubscribe: function, onmodify: function(object) }} */
  let { config, preferences, oncreateevent, oncreatecalendar, onsubscribe, onmodify } = $props();

  const readOnly = config.calendar_read_only === true;

  let own = $derived(calendarList.calendars.filter((calendar) => calendar.is_shared !== true && calendar.is_subscribed !== true));
  let shared = $derived(calendarList.calendars.filter((calendar) => calendar.is_shared === true));
  let subscribed = $derived(calendarList.calendars.filter((calendar) => calendar.is_shared !== true && calendar.is_subscribed === true));

  // "Show/hide all shared calendars" toggles between both states
  let sharedShown = $state(true);

  function toggleShared() {
    sharedShown = !sharedShown;
    for (const calendar of shared) {
      setHidden(calendar.calendar, !sharedShown);
    }
  }

  function modify(event, calendar) {
    // Not a click on the calendar itself (show/hide)
    event.stopPropagation();
    onmodify(calendar);
  }
</script>

{#snippet entry(calendar)}
  <!-- svelte-ignore a11y_click_events_have_key_events, a11y_no_noninteractive_element_interactions -->
  <li
    data-calendar-url={calendar.url}
    class="available_calendar"
    class:default_calendar={calendar.calendar === preferences.default_calendar}
    class:hidden_calendar={isHidden(calendar.calendar)}
    title={calendarList.warnings[calendar.calendar]}
    onclick={() => toggleCalendar(calendar.calendar)}
  >
    <i class="calendar_color fa fa-lg fa-square fa-li" style:color={calendar.color}></i>
    <span class="icons">
      {#if calendarList.warnings[calendar.calendar]}
        <i class="calendar_warning fa fa-exclamation-triangle" title={calendarList.warnings[calendar.calendar]}></i>
      {/if}
      {#if calendar.is_shared && !calendar.writable}
        <i title={t('labels.readonly')} class="fa fa-lock"></i>
      {/if}
      {#if calendar.is_owned && calendar.shares?.length > 0}
        <i title={t('labels.currentlysharing')} class="fa fa-share"></i>
      {/if}
    </span>
    <span class="text" title={calendar.is_owned ? undefined : t('messages.info_sharedby', { user: calendar.owner })}>{calendar.displayname}</span>
    {#if !readOnly}
      <!-- svelte-ignore a11y_click_events_have_key_events, a11y_no_static_element_interactions -->
      <i title={t('labels.modifycalendar')} class="cfg pseudobutton fa fa-cogs" onclick={(event) => modify(event, calendar)}></i>
    {/if}
  </li>
{/snippet}

{#if !readOnly}
  <div id="shortcuts" class="block">
    <button id="shortcut_add_event" class="btn btn-default btn-block" disabled={calendarList.empty || !calendarList.loaded} onclick={oncreateevent}>
      <i class="fa fa-plus"></i> {t('labels.createevent')}
    </button>
  </div>
{/if}

<div class="block calendar_list panel panel-default" id="own_calendar_list">
  <div class="panel-heading">
    <h3 class="panel-title">{t('labels.calendars')}</h3>
  </div>
  <div class="panel-body">
    <ul class="fa-ul">
      {#each own as calendar (calendar.calendar)}{@render entry(calendar)}{/each}
    </ul>
    {#if !readOnly}
      <div class="buttons">
        <!-- svelte-ignore a11y_click_events_have_key_events, a11y_no_static_element_interactions -->
        <i title={t('labels.create_calendar')} id="calendar_add" class="pseudobutton fa fa-plus" onclick={oncreatecalendar}></i>
      </div>
    {/if}
  </div>
</div>

{#if shared.length > 0}
  <div class="block calendar_list panel panel-default shared_calendars" id="shared_calendar_list">
    <div class="panel-heading">
      <h3 class="panel-title">{t('labels.shared_calendars')}</h3>
    </div>
    <div class="panel-body">
      <ul class="fa-ul">
        {#each shared as calendar (calendar.calendar)}{@render entry(calendar)}{/each}
      </ul>
      <div class="buttons">
        <!-- svelte-ignore a11y_click_events_have_key_events, a11y_no_static_element_interactions -->
        <span id="toggle_all_shared_calendars" class="pseudobutton" title={t('labels.toggleallcalendars')} onclick={toggleShared}>
          <i class="fa fa-lg" class:fa-eye-slash={sharedShown} class:fa-eye={!sharedShown}></i>
        </span>
      </div>
    </div>
  </div>
{/if}

{#if config.enable_calendar_subscriptions}
  <div class="block calendar_list panel panel-default subscribed_calendars" id="subscribed_calendar_list">
    <div class="panel-heading">
      <h3 class="panel-title">{t('labels.subscribed_calendars')}</h3>
    </div>
    <div class="panel-body">
      <ul class="fa-ul">
        {#each subscribed as calendar (calendar.calendar)}{@render entry(calendar)}{/each}
      </ul>
      {#if !readOnly}
        <div class="buttons">
          <!-- svelte-ignore a11y_click_events_have_key_events, a11y_no_static_element_interactions -->
          <i title={t('labels.subscribe_ical')} id="calendar_subscribe" class="pseudobutton fa fa-plus" onclick={onsubscribe}></i>
        </div>
      {/if}
    </div>
  </div>
{/if}
