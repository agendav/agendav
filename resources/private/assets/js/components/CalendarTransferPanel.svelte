<!--
  Import/Export tab of the calendar dialog: downloads the calendar as .ics
  and adds the events of an .ics file to it.
  Not shown for subscriptions, they have their own feed URL. Export and
  import can be disabled by the admins (calendar.export, calendar.import),
  the import needs a writable calendar.
-->
<script>
  import { t } from '../lib/i18n.js';
  import { post, ApiError } from '../lib/api.js';
  import { reloadEvents } from '../lib/calendars.svelte.js';
  import { showMessage, showApiError } from '../lib/messages.svelte.js';

  /**
   * @type {{ calendar: object, config: object, onclose: function() }}
   * Calendar from the calendar list, app config, closes the dialog
   */
  let { calendar, config, onclose } = $props();

  let files = $state();
  let busy = $state(false);

  let canExport = $derived(config.enable_calendar_export === true);
  let canImport = $derived(config.enable_calendar_import === true && calendar.writable !== false);
  let maxSizeMb = $derived(Math.round((config.calendar_import_max_size / 1024 / 1024) * 10) / 10);

  let exportUrl = $derived(
    config.base_app_url + 'calendars/export?calendar=' + encodeURIComponent(calendar.calendar)
  );

  async function importFile() {
    const file = files?.[0];
    if (!file) {
      return;
    }
    // Hint only, the server checks the size again
    if (file.size > config.calendar_import_max_size) {
      showMessage(t('labels.import'), t('messages.error_import_too_large', { size: maxSizeMb }));
      onclose();
      return;
    }

    busy = true;
    try {
      const data = await post('calendars/import', { calendar: calendar.calendar, ics: await file.text() });
      let result = t('messages.info_import_result', { imported: data.imported, skipped: data.skipped, failed: data.failed });
      if (data.attendees_removed > 0) {
        result += ' ' + t('messages.info_import_attendees', { count: data.attendees_removed });
      }
      showMessage(t('labels.import'), result, 'success');
      reloadEvents([calendar.calendar]);
      onclose();
    } catch (error) {
      if (!(error instanceof ApiError)) {
        throw error;
      }
      showApiError(error, t('labels.import'), t('messages.error_oops'));
      onclose();
    } finally {
      busy = false;
    }
  }
</script>

{#if canImport}
  <section>
    <h3>{t('labels.import')}</h3>
    <p class="hint">{t('labels.import_hint')}</p>
    <label>
      {t('labels.import_file', { size: maxSizeMb })}
      <input type="file" accept=".ics,text/calendar" bind:files disabled={busy} />
    </label>
    <button type="button" class="outline" disabled={busy || !files?.length} aria-busy={busy} onclick={importFile}>
      {t('labels.import_start')}
    </button>
  </section>
{/if}

{#if canExport}
  <section>
    <h3>{t('labels.export')}</h3>
    <p class="hint">{t('labels.export_hint')}</p>
    <a href={exportUrl} download role="button" class="outline">{t('labels.export_download')}</a>
  </section>
{/if}

<style>
  section + section {
    margin-top: calc(var(--pico-spacing) * 1.5);
  }

  h3 {
    margin-bottom: 0.25rem;
    font-size: 1rem;
  }

  .hint {
    color: var(--pico-muted-color);
  }

  button {
    width: auto;
  }
</style>
