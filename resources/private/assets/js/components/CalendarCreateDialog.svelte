<!--
  Creates a calendar, or a subscription to an external .ics feed.
  Opened by the "+" buttons of the sidebar (main.js).
-->
<script>
  import Dialog from './Dialog.svelte';
  import ColorPicker from './ColorPicker.svelte';
  import { t } from '../lib/i18n.js';
  import { loadConfig } from '../lib/config.js';
  import { post, ApiError } from '../lib/api.js';
  import { loadCalendars } from '../lib/calendars.svelte.js';
  import { showApiError } from '../lib/messages.svelte.js';

  let open = $state(false);
  let subscribe = $state(false);
  let busy = $state(false);
  let colors = $state([]);
  let displayname = $state('');
  let color = $state('');
  let url = $state('');

  /**
   * @param {boolean} isSubscription true for the "Subscribe to calendar" dialog
   */
  export async function show(isSubscription) {
    const { config } = await loadConfig();
    subscribe = isSubscription;
    colors = config.calendar_colors;
    displayname = '';
    color = config.default_calendar_color;
    url = '';
    busy = false;
    open = true;
  }

  // The browser checks the required fields and the URL format before this runs
  async function submit(event) {
    event.preventDefault();
    busy = true;
    try {
      const data = { displayname, calendar_color: color, is_subscribed: subscribe };
      if (subscribe) {
        // webcal:// is the same feed over https (links of Apple, Google, …),
        // the server only accepts http and https
        data.url = url.replace(/^webcal:\/\//, 'https://');
      }
      await post('calendars/create', data);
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
</script>

<Dialog bind:open title={t('labels.newcalendar')}>
  <form id="calendar-create-form" onsubmit={submit}>
    <label>
      {t('labels.displayname')}
      <!-- svelte-ignore a11y_autofocus -->
      <input name="displayname" type="text" maxlength="255" required autofocus bind:value={displayname} />
    </label>

    <label for="calendar-create-color">{t('labels.color')}</label>
    <ColorPicker id="calendar-create-color" bind:value={color} {colors} />

    {#if subscribe}
      <label>
        {t('labels.url')}
        <!-- Only http(s) and webcal feeds: no local files, ftp, … -->
        <input
          name="url"
          type="url"
          maxlength="255"
          required
          pattern="(https?|webcal)://.+"
          title={t('labels.feed_url_hint')}
          aria-describedby="calendar-create-url-hint"
          bind:value={url}
        />
        <small id="calendar-create-url-hint">{t('labels.feed_url_hint')}</small>
      </label>
    {/if}
  </form>

  {#snippet footer()}
    <button type="button" class="secondary" disabled={busy} onclick={() => (open = false)}>{t('labels.cancel')}</button>
    <button type="submit" form="calendar-create-form" disabled={busy} aria-busy={busy}>
      {subscribe ? t('labels.subscribe') : t('labels.create')}
    </button>
  {/snippet}
</Dialog>
