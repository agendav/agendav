<!--
  Event details popup, shown when an event in the calendar is clicked.

  app.js prepares the data (the dates as text and the whole event) and calls
  show() through the bridge. Delete, duplicate and modify open the dialogs of
  the new frontend (main.js).
-->
<script>
  import { tick } from 'svelte';
  import { t } from '../lib/i18n.js';
  import { explain } from '../lib/rrule.js';
  import { theme } from '../lib/theme.js';

  /** @type {{ ondelete: function(object), onmodify: function(object), onduplicate: function(object) }} */
  let { ondelete, onmodify, onduplicate } = $props();

  // Space between the click point and the popup, in pixels
  const GAP = 10;

  // Shown event, null while the popup is closed
  let event = $state(null);
  let top = $state(0);
  let left = $state(0);
  let positioned = $state(false);
  let popup = $state();

  /**
   * @param {object} data Event data prepared by app.js
   * @param {number} pageX Click position
   * @param {number} pageY Click position
   */
  export async function show(data, pageX, pageY) {
    event = data;
    positioned = false;
    await tick();

    // Centered above the click point and kept inside the calendar area,
    // below the click point if there is not enough space above
    const area = document.getElementById('calendar_view').getBoundingClientRect();
    const areaLeft = area.left + window.scrollX;
    const areaRight = area.right + window.scrollX;
    const areaTop = area.top + window.scrollY;

    left = Math.max(areaLeft, Math.min(pageX - popup.offsetWidth / 2, areaRight - popup.offsetWidth));
    top = pageY - popup.offsetHeight - GAP;
    if (top < areaTop) {
      top = pageY + GAP;
    }
    positioned = true;
  }

  function close() {
    event = null;
  }

  // Closes the popup and hands the event to a dialog
  function act(handler) {
    const shown = event;
    close();
    handler(shown);
  }

  // A click outside closes the popup. The click on another event then opens it again.
  function onMousedown(domEvent) {
    if (event !== null && !popup.contains(domEvent.target)) {
      close();
    }
  }

  function onKeydown(domEvent) {
    if (event !== null && domEvent.key === 'Escape') {
      close();
    }
  }
</script>

<svelte:window onmousedown={onMousedown} onkeydown={onKeydown} />

{#if event !== null}
  <div
    class="pico event-details"
    class:positioned
    style:top="{top}px"
    style:left="{left}px"
    bind:this={popup}
    role="dialog"
    aria-labelledby="event-details-title"
  >
    <article data-theme={theme()}>
      <header>
        <strong id="event-details-title">{event.title}</strong>
        <button class="close" aria-label={t('labels.close')} onclick={close}>&times;</button>
      </header>

      <p class="dates">{event.readable_dates}</p>

      <dl>
        <dt>{t('labels.calendar')}</dt>
        <dd>
          <span class="calendar-color" style:background-color={event.calendar_color}></span>
          {event.calendar_name}
        </dd>

        {#if event.location}
          <dt>{t('labels.location')}</dt>
          <dd>{event.location}</dd>
        {/if}

        {#if event.description}
          <dt>{t('labels.description')}</dt>
          <dd>{event.description}</dd>
        {/if}

        {#if event.rrule}
          <dt>{t('labels.repeat')}</dt>
          <dd>{explain(event.rrule)}</dd>
        {/if}

        {#each event.reminders as reminder}
          <dt>{t('labels.reminder')}</dt>
          <dd>{reminder.count} {t('labels.' + reminder.unit)} {t('labels.before_start')}</dd>
        {/each}
      </dl>

      {#if event.actions}
        <footer>
          <button class="secondary outline" onclick={() => act(ondelete)}>{t('labels.delete')}</button>
          <button class="secondary outline" onclick={() => act(onduplicate)}>{t('labels.duplicate')}</button>
          <button onclick={() => act(onmodify)}>{t('labels.modify')}</button>
        </footer>
      {/if}
    </article>
  </div>
{/if}

<style>
  .event-details {
    position: absolute;
    z-index: 1050;
    width: 400px;
    max-width: calc(100vw - 2rem);
    /* Measured first, then shown at the right place */
    visibility: hidden;
    background: none;
  }

  .event-details.positioned {
    visibility: visible;
  }

  article {
    margin: 0;
    /* data-theme sits on the article (see lib/theme.js), so it sets its own text color */
    color: var(--pico-color);
  }

  header {
    display: flex;
    justify-content: space-between;
    align-items: start;
    gap: 1rem;
  }

  .close {
    margin: 0;
    padding: 0 0.25rem;
    border: none;
    background: none;
    color: inherit;
    line-height: 1;
    font-size: 1.5rem;
  }

  .dates {
    font-style: italic;
  }

  dl {
    display: grid;
    grid-template-columns: max-content 1fr;
    gap: 0.25rem 1rem;
    margin: 0;
  }

  dt {
    font-weight: bold;
  }

  dd {
    margin: 0;
    overflow-wrap: anywhere;
  }

  .calendar-color {
    display: inline-block;
    width: 0.9em;
    height: 0.9em;
    border-radius: 2px;
    vertical-align: -0.1em;
  }

  footer {
    display: flex;
    justify-content: space-between;
    gap: 0.5rem;
  }

  footer button {
    margin: 0;
  }
</style>
