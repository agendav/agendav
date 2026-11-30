<!--
  Date or time field in the format of the user's preferences (date_format,
  time_format), like the old jQuery date and time pickers. The button next to
  it opens the browser's own picker. The value stays ISO: "2026-11-27" or
  "14:05" (lib/dateFields.js).

  <DateTimeField type="date" bind:value format={preferences.date_format} min="2026-11-01" />
  <DateTimeField type="time" bind:value format={preferences.time_format} onchange={…} />

  onchange runs when the user is done with a change (leaving the field or
  picking a value), not on every key.
-->
<script>
  import { untrack } from 'svelte';
  import { faCalendarDays, faClock } from '@fortawesome/free-regular-svg-icons';
  import Icon from './Icon.svelte';
  import { t } from '../lib/i18n.js';
  import { formatDateField, parseDateField, datePattern, formatTimeField, parseTimeField } from '../lib/dateFields.js';

  /**
   * @type {{ type: 'date'|'time', value?: string, format: string, id?: string, label?: string, required?: boolean, min?: string, onchange?: function }}
   */
  let { type, value = $bindable(''), format, id = undefined, label = undefined, required = false, min = '', onchange = undefined } = $props();

  const isDate = type === 'date';
  const toText = (iso) => (isDate ? formatDateField(iso, format) : formatTimeField(iso, format));
  const toIso = (text) => (isDate ? parseDateField(text, format) : parseTimeField(text));

  let text = $state(untrack(() => toText(value)));
  let field = $state();
  let picker = $state();

  // Invalid text, or a date before min: the browser blocks sending the form
  function check() {
    const iso = toIso(text);
    const invalid = text.trim() !== '' && (iso === null || (min !== '' && iso < min));
    field?.setCustomValidity(invalid ? t('messages.error_invalidinput') : '');
  }

  // The value changed from outside (for example the end follows the start)
  $effect(() => {
    const current = value;
    untrack(() => {
      if (toIso(text) !== current) {
        text = toText(current);
      }
      check();
    });
  });

  // A new min (the start date changed) can make the date invalid
  $effect(() => {
    min;
    untrack(check);
  });

  function onInput() {
    const iso = toIso(text);
    if (iso !== null) {
      value = iso;
    } else if (text.trim() === '') {
      value = '';
    }
    check();
  }

  // Done with the change: show the typed value in the full format ("7.11.26" -> "07.11.2026")
  function onChange() {
    const iso = toIso(text);
    if (iso !== null) {
      text = toText(iso);
    }
    onchange?.();
  }

  function openPicker() {
    picker.value = value;
    try {
      picker.showPicker();
    } catch {
      // No picker for this field type in this browser: type the value
      field.focus();
    }
  }

  function onPick() {
    if (picker.value === '') {
      return;
    }
    value = picker.value;
    text = toText(value);
    check();
    onchange?.();
  }

  const placeholder = isDate ? datePattern(format) : String(format) === '12' ? 'h:mm AM' : 'hh:mm';
</script>

<div class="date-time-field">
  <input
    bind:this={field}
    {id}
    type="text"
    autocomplete="off"
    {required}
    {placeholder}
    aria-label={label}
    bind:value={text}
    oninput={onInput}
    onchange={onChange}
  />
  <button type="button" class="picker" aria-label={isDate ? t('labels.choose_date') : label} onclick={openPicker}>
    <Icon icon={isDate ? faCalendarDays : faClock} />
  </button>
  <input bind:this={picker} {type} class="native" tabindex="-1" aria-hidden="true" min={min || undefined} onchange={onPick} />
</div>

<style>
  .date-time-field {
    position: relative;
    display: flex;
    flex: 1;
    align-items: start;
  }

  .date-time-field input[type='text'] {
    flex: 1;
    min-width: 0;
    padding-right: 2.5rem;
  }

  /* The button sits inside the field on the right, like the native picker icon */
  .picker {
    position: absolute;
    top: 0;
    right: 0;
    width: auto;
    height: calc(1rem * var(--pico-line-height) + var(--pico-form-element-spacing-vertical) * 2 + var(--pico-border-width) * 2);
    margin: 0;
    padding: 0 0.75rem;
    border: none;
    background: none;
    color: var(--pico-muted-color);
  }

  .picker:hover {
    color: var(--pico-color);
  }

  /* Only for showPicker(): invisible, over the button, so the browser opens
     the picker next to it (a 0x0 field gets it in the corner of the window) */
  .native {
    position: absolute;
    top: 0;
    right: 0;
    width: 2.5rem;
    height: calc(1rem * var(--pico-line-height) + var(--pico-form-element-spacing-vertical) * 2 + var(--pico-border-width) * 2);
    margin: 0;
    padding: 0;
    border: 0;
    opacity: 0;
    pointer-events: none;
  }
</style>
