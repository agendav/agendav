<!--
  Modifies a calendar: name, color and, for own calendars, the shares.
  Calendars that are not subscriptions also get an Import/Export tab, if
  export or import is enabled.
  Opened by the gear icon of a calendar in the sidebar.
-->
<script>
  import { tick } from 'svelte';
  import Dialog from './Dialog.svelte';
  import ColorPicker from './ColorPicker.svelte';
  import PrincipalSearch from './PrincipalSearch.svelte';
  import CalendarTransferPanel from './CalendarTransferPanel.svelte';
  import { t } from '../lib/i18n.js';
  import { loadConfig } from '../lib/config.js';
  import { post, ApiError } from '../lib/api.js';
  import { loadCalendars } from '../lib/calendars.svelte.js';
  import { showApiError } from '../lib/messages.svelte.js';

  /** @type {{ ondelete: function(object) }} Opens the delete dialog for the calendar */
  let { ondelete } = $props();

  let open = $state(false);
  let busy = $state(false);
  let tab = $state('general');
  let calendar = $state(null);
  let config = $state({});
  let displayname = $state('');
  let color = $state('');
  let shares = $state([]);
  let adding = $state(false);
  let newRw = $state('0');
  let search = $state();

  // Sharing only for own calendars, and only if enabled
  let canShare = $derived(config.enable_calendar_sharing === true && calendar?.is_shared !== true);
  // Subscriptions have their own feed URL, admins can disable export and
  // import, the import needs a writable calendar
  let canTransfer = $derived(
    calendar !== null &&
      calendar.is_subscribed !== true &&
      (config.enable_calendar_export === true || (config.enable_calendar_import === true && calendar.writable !== false))
  );

  let publicUrl = $derived.by(() => {
    if (config.show_public_caldav_url !== true || calendar === null) {
      return null;
    }
    // The URL of a subscription is already absolute
    return calendar.is_subscribed ? calendar.url : config.caldav_public_base_url + calendar.url;
  });

  /**
   * @param {object} data Calendar from the calendar list (app.js)
   */
  export async function show(data) {
    ({ config } = await loadConfig());
    calendar = data;
    displayname = data.displayname ?? '';
    color = data.color;
    shares = (data.shares ?? []).map((share) => ({ ...share, rw: String(share.rw) }));
    adding = false;
    newRw = '0';
    tab = 'general';
    busy = false;
    open = true;
  }

  function addShare(principal) {
    shares.push({ with: principal.url, displayname: principal.url, rw: newRw });
  }

  function remove() {
    open = false;
    ondelete(calendar);
  }

  // The browser checks the required name before this runs
  async function submit(event) {
    event.preventDefault();
    busy = true;
    try {
      const data = {
        calendar: calendar.calendar,
        displayname,
        calendar_color: color,
        is_owned: calendar.is_owned === true,
        is_subscribed: calendar.is_subscribed === true,
      };
      if (canShare) {
        // All shares of the calendar, missing ones are removed
        data.shares = { with: shares.map((share) => share.with), rw: shares.map((share) => share.rw === '1') };
      }
      await post('calendars/save', data);
      loadCalendars();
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

  async function startAdding() {
    adding = true;
    // Wait until the search field exists, then focus it
    await tick();
    search?.focus();
  }
</script>

<Dialog bind:open title={t('labels.modifycalendar')}>
  {#if calendar}
    {#if canShare || canTransfer}
      <div role="tablist" class="tabs">
        <button type="button" role="tab" class:active={tab === 'general'} aria-selected={tab === 'general'} onclick={() => (tab = 'general')}>
          {t('labels.generaloptions')}
        </button>
        {#if canShare}
          <button type="button" role="tab" class:active={tab === 'share'} aria-selected={tab === 'share'} onclick={() => (tab = 'share')}>
            {t('labels.shareoptions')}
          </button>
        {/if}
        {#if canTransfer}
          <button type="button" role="tab" class:active={tab === 'transfer'} aria-selected={tab === 'transfer'} onclick={() => (tab = 'transfer')}>
            {t('labels.importexport')}
          </button>
        {/if}
      </div>
    {/if}

    <form id="calendar-modify-form" onsubmit={submit}>
      <div role="tabpanel" hidden={tab !== 'general'}>
        {#if !calendar.is_owned}
          <p class="share-info">
            {t('messages.info_sharedby', { user: calendar.owner })}
            {#if calendar.writable === false}({t('labels.readonly')}){/if}
          </p>
        {/if}

        <label>
          {t('labels.displayname')}
          <input name="displayname" type="text" maxlength="255" required bind:value={displayname} />
        </label>

        <label for="calendar-modify-color">{t('labels.color')}</label>
        <ColorPicker id="calendar-modify-color" bind:value={color} colors={config.calendar_colors} />

        {#if publicUrl}
          <p class="public-url"><a href={publicUrl}>{t('labels.publicurl')}</a></p>
        {/if}
      </div>

      {#if canShare}
        <div role="tabpanel" hidden={tab !== 'share'}>
          {#if shares.length === 0 && !adding}
            <p class="no-shares">{t('messages.info_notshared')}</p>
          {/if}

          {#each shares as share, index (share.with + index)}
            <div class="share">
              <span class="principal" title={share.with}>
                {share.displayname}
                {#if share.email}<em>&lt;{share.email}&gt;</em>{/if}
              </span>
              <select bind:value={share.rw} aria-label={t('labels.shareoptions')}>
                <option value="0">{t('labels.readonly')}</option>
                <option value="1">{t('labels.readandwrite')}</option>
              </select>
              <button type="button" class="remove secondary outline" aria-label={t('labels.delete')} onclick={() => shares.splice(index, 1)}>&times;</button>
            </div>
          {/each}

          {#if adding}
            <div class="share">
              <PrincipalSearch bind:this={search} onselect={addShare} />
              <select bind:value={newRw} aria-label={t('labels.shareoptions')}>
                <option value="0">{t('labels.readonly')}</option>
                <option value="1">{t('labels.readandwrite')}</option>
              </select>
              <button type="button" class="remove secondary outline" aria-label={t('labels.delete')} onclick={() => (adding = false)}>&times;</button>
            </div>
          {/if}

          <p class="add-share">
            <button type="button" class="outline" onclick={startAdding}>+ {t('labels.add_share')}</button>
          </p>
        </div>
      {/if}
    </form>

    <!-- Outside the form, the tab has its own actions and no Save -->
    {#if canTransfer}
      <div role="tabpanel" hidden={tab !== 'transfer'}>
        <!-- New for every opening: no file or result of the last calendar -->
        {#key calendar}
          <CalendarTransferPanel {calendar} {config} onclose={() => (open = false)} />
        {/key}
      </div>
    {/if}
  {/if}

  {#snippet footer()}
    {#if tab === 'transfer'}
      <button type="button" class="secondary" onclick={() => (open = false)}>{t('labels.close')}</button>
    {:else}
      {#if calendar && calendar.is_shared !== true}
        <button type="button" class="secondary outline delete" disabled={busy} onclick={remove}>
          {calendar.is_subscribed ? t('labels.unsubscribe') : t('labels.deletecalendar')}
        </button>
      {/if}
      <button type="button" class="secondary" disabled={busy} onclick={() => (open = false)}>{t('labels.cancel')}</button>
      <button type="submit" form="calendar-modify-form" disabled={busy} aria-busy={busy}>{t('labels.save')}</button>
    {/if}
  {/snippet}
</Dialog>

<style>
  .tabs {
    display: flex;
    gap: 0.25rem;
    margin-bottom: var(--pico-spacing);
    border-bottom: 1px solid var(--pico-muted-border-color);
  }

  /* Blades sets --pico-color on buttons themselves (white text for filled
     buttons), so these unfilled buttons take the text color of the dialog */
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

  .share {
    display: grid;
    grid-template-columns: 1fr 12rem auto;
    gap: 0.5rem;
    align-items: start;
  }

  .principal {
    padding-top: var(--pico-form-element-spacing-vertical);
    overflow-wrap: anywhere;
  }

  .share select,
  .share .remove {
    margin-bottom: var(--pico-spacing);
  }

  .remove {
    width: auto;
  }

  .share-info,
  .no-shares {
    color: var(--pico-muted-color);
  }

  .public-url {
    text-align: right;
    font-size: 0.875em;
  }

  .add-share {
    text-align: right;
  }

  .add-share button {
    width: auto;
  }

  /* Delete stays on the left, away from Save */
  .delete {
    margin-right: auto !important;
  }
</style>
