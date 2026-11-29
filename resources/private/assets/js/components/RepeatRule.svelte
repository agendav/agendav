<!--
  "Repeat" tab of the event dialog. Replaces repeat_rule_form.dust and
  repeat-form.js; the rules themselves are in lib/rrule.js.

  <RepeatRule bind:rrule original={event.rrule} fixed={…} allDay startTime startDate dateFormat timeZone />

  rrule is the result: "RRULE:…", "" for no repetition, or the original rule
  if it can not be shown in the form and the user keeps it.
-->
<script>
  import { t } from '../lib/i18n.js';
  import DateTimeField from './DateTimeField.svelte';
  import { parseRule, buildRule, emptyRule, explain, fieldsFor } from '../lib/rrule.js';

  let {
    rrule = $bindable(''),
    original = '',
    fixed = false,
    allDay = false,
    startTime = '00:00',
    startDate = '',
    dateFormat = 'ymd',
    timeZone,
  } = $props();

  const NUMBERS = Array.from({ length: 31 }, (_, index) => index + 1);
  const DAYS = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];

  // Form state of the original rule (read once when the dialog opens)
  const initial = original ? parseRule(original, { allDay, startTime, timeZone }) : { ...emptyRule(), reproducible: true };
  let rule = $state(initial);
  // Rules the form can not show can be kept as they are
  const canKeep = original !== '' && !initial.reproducible;
  let frequency = $state(canKeep ? 'keep-original' : initial.frequency);

  let fields = $derived(fieldsFor(frequency));

  // "Repeat until" can not be before the start date: it moves along, like the
  // minDate of the old date picker
  $effect(() => {
    if (rule.untilDate !== '' && startDate !== '' && rule.untilDate < startDate) {
      rule.untilDate = startDate;
    }
  });

  // The rule follows start time and "all day", like the old form
  $effect(() => {
    if (fixed) {
      rrule = original;
      return;
    }
    if (frequency === 'keep-original') {
      rrule = original;
      return;
    }
    rule.frequency = frequency;
    rrule = buildRule(rule, { allDay, startTime, timeZone });
  });

  let explanation = $derived(rrule ? explain(rrule) : '');
</script>

{#if fixed}
  <p class="warning">{t('messages.info_rrule_protected')}</p>
  <p><strong>{t('labels.repeat_explanation')}:</strong> {explain(original)}</p>
{:else}
  {#if canKeep}
    <p class="warning">{t('messages.info_rrule_not_reproducible')}</p>
  {/if}

  <label>
    {t('labels.repeat')}
    <select bind:value={frequency}>
      {#if canKeep}
        <option value="keep-original">{t('labels.keep_rrule')}</option>
      {/if}
      <option value="none">{t('labels.repeatno')}</option>
      <option value="daily">{t('labels.repeatdaily')}</option>
      <option value="weekly">{t('labels.repeatweekly')}</option>
      <option value="monthly">{t('labels.repeatmonthly')}</option>
      <option value="yearly">{t('labels.repeatyearly')}</option>
    </select>
  </label>

  {#if frequency !== 'none' && frequency !== 'keep-original'}
    <label>
      {t('labels.every')}
      <select bind:value={rule.interval} class="number">
        {#each NUMBERS as number}<option value={number}>{number}</option>{/each}
      </select>
    </label>

    {#if fields.byDay}
      <fieldset>
        <legend>{t('labels.repeat_by_day')}</legend>
        {#each DAYS as day}
          <label class="day">
            <input type="checkbox" value={day} bind:group={rule.byDay} />
            {t('labels.' + day + '_short')}
          </label>
        {/each}
      </fieldset>
    {/if}

    {#if fields.byMonthDay}
      <label>
        {t('labels.repeat_by_month_day')}
        <select bind:value={rule.byMonthDay} class="number">
          <option value="">-</option>
          {#each NUMBERS as number}<option value={number}>{number}</option>{/each}
        </select>
      </label>
    {/if}

    <label for="repeat-ends">{t('labels.ends')}</label>
    <div class="ends">
      <select id="repeat-ends" bind:value={rule.ends}>
        <option value="never">{t('labels.never')}</option>
        <option value="after">{t('labels.after')}</option>
        <option value="date">{t('labels.choose_date')}</option>
      </select>
      {#if rule.ends === 'after'}
        <select bind:value={rule.count} class="number" aria-label={t('labels.occurrences')}>
          {#each NUMBERS as number}<option value={number}>{number}</option>{/each}
        </select>
        <span>{t('labels.occurrences')}</span>
      {/if}
      {#if rule.ends === 'date'}
        <DateTimeField type="date" bind:value={rule.untilDate} min={startDate} format={dateFormat} label={t('labels.choose_date')} />
      {/if}
    </div>
  {/if}

  {#if explanation}
    <p><strong>{t('labels.repeat_explanation')}:</strong> <em>{explanation}</em></p>
  {/if}
{/if}

<style>
  .warning {
    color: var(--pico-del-color);
  }

  .number {
    width: 6rem;
  }

  .day {
    display: inline-flex;
    gap: 0.25rem;
    margin-right: 1rem;
  }

  .ends {
    display: flex;
    gap: 0.5rem;
    align-items: start;
  }

  .ends select,
  .ends input {
    width: auto;
  }

  .ends span {
    padding-top: var(--pico-form-element-spacing-vertical);
  }
</style>
