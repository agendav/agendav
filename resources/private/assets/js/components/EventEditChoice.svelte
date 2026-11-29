<!--
  Modify a recurring event: only this repetition, or all repetitions (the
  whole series, loaded with GET /events/definition). Replaces
  open_event_modify_recurrent_dialog() and load_base_event_for().
-->
<script>
  import Dialog from './Dialog.svelte';
  import { t } from '../lib/i18n.js';
  import { loadConfig } from '../lib/config.js';
  import { get, ApiError } from '../lib/api.js';
  import { showMessage } from '../lib/messages.svelte.js';

  /** @type {{ onedit: function(object) }} Opens the event dialog */
  let { onedit } = $props();

  let open = $state(false);
  let busy = $state(false);
  let event = $state(null);

  /**
   * @param {object} data One repetition of a recurring event
   */
  export function show(data) {
    event = data;
    busy = false;
    open = true;
  }

  function onlyThis() {
    open = false;
    onedit(event);
  }

  async function all() {
    busy = true;
    try {
      const { preferences } = await loadConfig();
      const series = await get('events/definition', { calendar: event.calendar, uid: event.uid, timezone: preferences.timezone });
      open = false;
      onedit(series);
    } catch (error) {
      if (!(error instanceof ApiError)) {
        throw error;
      }
      showMessage(t('messages.error_interfacefailure'), error.message);
    } finally {
      busy = false;
    }
  }
</script>

<Dialog bind:open title={t('labels.editevent')}>
  <p>{t('messages.info_edit_recurrent_event')}</p>
  {#if event?.has_exceptions}
    <p>{t('messages.info_base_event_with_exceptions_modification')}</p>
  {/if}

  {#snippet footer()}
    <button type="button" disabled={busy} onclick={onlyThis}>{t('labels.edit_only_this_repetition')}</button>
    <button type="button" disabled={busy} aria-busy={busy} onclick={all}>{t('labels.edit_all_repetitions')}</button>
  {/snippet}
</Dialog>
