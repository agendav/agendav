<!--
  "Reminders" tab of the event dialog: a list of "<count> <unit> before start".
  Replaces reminders.dust, reminder_row.dust and reminders_manager().

  <Reminders bind:reminders />   reminders: [{count, unit}]
-->
<script>
  import { t } from '../lib/i18n.js';

  const UNITS = ['minutes', 'hours', 'days', 'weeks', 'months'];

  let { reminders = $bindable([]) } = $props();
</script>

{#if reminders.length === 0}
  <p class="muted">{t('messages.info_noreminders')}</p>
{/if}

{#each reminders as reminder, index}
  <div class="reminder">
    <input type="number" min="0" step="1" required bind:value={reminder.count} aria-label={t('labels.reminder')} />
    <select bind:value={reminder.unit} aria-label={t('labels.reminder')}>
      {#each UNITS as unit}
        <option value={unit}>{t('labels.' + unit)}</option>
      {/each}
    </select>
    <span>{t('labels.before_start')}</span>
    <button type="button" class="remove secondary outline" aria-label={t('labels.delete')} onclick={() => reminders.splice(index, 1)}>&times;</button>
  </div>
{/each}

<p class="add">
  <!-- A new reminder starts at "0 minutes", like the old form -->
  <button type="button" class="outline" onclick={() => reminders.push({ count: 0, unit: 'minutes' })}>+ {t('labels.add_reminder')}</button>
</p>

<p class="muted"><small>{t('messages.info_reminders_agendav_support')}</small></p>

<style>
  .reminder {
    display: grid;
    grid-template-columns: 6rem 10rem 1fr auto;
    gap: 0.5rem;
    align-items: start;
  }

  .reminder span {
    padding-top: var(--pico-form-element-spacing-vertical);
  }

  .remove,
  .add button {
    width: auto;
  }

  .add {
    text-align: right;
  }

  .muted {
    color: var(--pico-muted-color);
  }
</style>
