<!--
  Deletes an event, started by "Delete" in the event details popup.
  Like the old code: a single event is deleted right away, for a recurring
  event a dialog asks whether to delete only this repetition or all of them.
  app.js then removes the event from the calendar (bridge).
-->
<script>
  import Dialog from './Dialog.svelte';
  import { t } from '../lib/i18n.js';
  import { post, ApiError } from '../lib/api.js';
  import { fire, EVENT_DELETED } from '../lib/bridge.js';
  import { showApiError } from '../lib/messages.svelte.js';

  let open = $state(false);
  let busy = $state(null);
  let event = $state(null);

  /**
   * @param {object} data Event from the popup: id, calendar, uid, href, etag, recurrence_id, recurrent
   */
  export function remove(data) {
    event = data;
    if (!data.recurrent) {
      send(false);
      return;
    }
    busy = null;
    open = true;
  }

  /**
   * @param {boolean} onlyThis true deletes only this repetition
   */
  async function send(onlyThis) {
    busy = onlyThis ? 'this' : 'all';
    const data = { calendar: event.calendar, uid: event.uid, href: event.href, etag: event.etag };
    if (onlyThis) {
      data.recurrence_id = event.recurrence_id;
    }
    try {
      const result = await post('events/delete', data);
      // The server returns a new etag for the remaining repetitions
      fire(EVENT_DELETED, { id: event.id, all: !onlyThis, etag: result.etag });
      open = false;
    } catch (error) {
      if (!(error instanceof ApiError)) {
        throw error;
      }
      showApiError(error, t('messages.error_event_not_deleted'), t('messages.error_oops'));
    } finally {
      busy = null;
    }
  }
</script>

<Dialog bind:open title={t('labels.deleteevent')}>
  <p>{t('messages.info_delete_recurrent_event')}</p>

  {#snippet footer()}
    <button type="button" disabled={busy !== null} aria-busy={busy === 'this'} onclick={() => send(true)}>
      {t('labels.delete_only_this_repetition')}
    </button>
    <button type="button" disabled={busy !== null} aria-busy={busy === 'all'} onclick={() => send(false)}>
      {t('labels.delete_all_repetitions')}
    </button>
  {/snippet}
</Dialog>
