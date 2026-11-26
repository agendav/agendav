<!--
  Asks before deleting a calendar or removing a subscription.
  Opened by the delete button of the modify dialog (main.js).
-->
<script>
  import Dialog from './Dialog.svelte';
  import { t } from '../lib/i18n.js';
  import { post, ApiError } from '../lib/api.js';
  import { fire, CALENDAR_DELETED } from '../lib/bridge.js';
  import { showApiError } from '../lib/messages.svelte.js';

  let open = $state(false);
  let busy = $state(false);
  let calendar = $state(null);

  /**
   * @param {object} data Calendar from the calendar list: calendar, displayname, color, is_subscribed
   */
  export function show(data) {
    calendar = data;
    busy = false;
    open = true;
  }

  async function remove() {
    busy = true;
    try {
      const result = await post('calendars/delete', {
        calendar: calendar.calendar,
        is_subscribed: calendar.is_subscribed === true,
      });
      fire(CALENDAR_DELETED, { calendar: result.calendar });
      open = false;
    } catch (error) {
      if (!(error instanceof ApiError)) {
        throw error;
      }
      showApiError(error, t('messages.error_caldelete'), t('messages.error_oops'));
    } finally {
      busy = false;
    }
  }
</script>

<Dialog bind:open title={t('labels.deletecalendar')}>
  {#if calendar}
    <p>{t('messages.info_confirmcaldelete')}</p>
    <p>
      <span class="calendar-color" style:background-color={calendar.color}></span>
      {calendar.displayname}
    </p>
    <p>{t('messages.info_permanentremoval')}</p>
  {/if}

  {#snippet footer()}
    <button type="button" class="secondary" disabled={busy} onclick={() => (open = false)}>{t('labels.cancel')}</button>
    <button type="button" disabled={busy} aria-busy={busy} onclick={remove}>{t('labels.yes')}</button>
  {/snippet}
</Dialog>

<style>
  .calendar-color {
    display: inline-block;
    width: 0.9em;
    height: 0.9em;
    border-radius: 2px;
    vertical-align: -0.1em;
  }
</style>
