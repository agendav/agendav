<!--
  Color picker: a swatch button opens a palette of the configured calendar
  colors (calendar.colors) and a field for any hex color.
  Replaces the jQuery colorPicker plugin.

  <ColorPicker bind:value colors={config.calendar_colors} />
-->
<script>
  import { t } from '../lib/i18n.js';

  let { value = $bindable(), colors = [], id } = $props();

  let showing = $state(false);
  let custom = $state('');
  let picker = $state();

  function toggle() {
    showing = !showing;
    custom = value ?? '';
  }

  function choose(color) {
    value = color;
    showing = false;
  }

  // Enter takes the typed color, Escape closes the palette
  function onCustomKeydown(event) {
    if (event.key === 'Enter') {
      event.preventDefault();
      choose(custom);
    }
    if (event.key === 'Escape') {
      event.preventDefault();
      event.stopPropagation();
      showing = false;
    }
  }

  // A click outside closes the palette
  function onMousedown(event) {
    if (showing && !picker.contains(event.target)) {
      showing = false;
    }
  }
</script>

<svelte:window onmousedown={onMousedown} />

<div class="color-picker" bind:this={picker}>
  <button
    type="button"
    {id}
    class="swatch current"
    style:background-color={value}
    aria-label={t('labels.color') + ' ' + (value ?? '')}
    aria-expanded={showing}
    onclick={toggle}
  ></button>

  {#if showing}
    <div class="palette">
      {#each colors as color}
        <button
          type="button"
          class="swatch"
          class:selected={color.toLowerCase() === (value ?? '').toLowerCase()}
          style:background-color={color}
          aria-label={color}
          onclick={() => choose(color)}
        ></button>
      {/each}
      <input type="text" bind:value={custom} onkeydown={onCustomKeydown} aria-label={t('labels.color')} size="9" maxlength="9" />
    </div>
  {/if}
</div>

<style>
  .color-picker {
    position: relative;
    margin-bottom: var(--pico-spacing);
  }

  .swatch {
    width: 2rem;
    height: 2rem;
    margin: 0;
    padding: 0;
    border: 1px solid var(--pico-muted-border-color);
    border-radius: var(--pico-border-radius);
  }

  .current {
    width: 3rem;
  }

  .selected {
    outline: 2px solid var(--pico-primary);
    outline-offset: 1px;
  }

  /* Opens below the swatch inside the form, so a scrolling dialog never cuts it off */
  .palette {
    width: max-content;
    margin-top: 0.5rem;
    display: grid;
    grid-template-columns: repeat(6, 2rem);
    gap: 0.25rem;
    padding: 0.5rem;
    background: var(--pico-card-background-color);
    border: 1px solid var(--pico-muted-border-color);
    border-radius: var(--pico-border-radius);
    box-shadow: var(--pico-card-box-shadow);
  }

  .palette input {
    grid-column: 1 / -1;
    margin: 0.25rem 0 0;
  }
</style>
