<!--
  Event details popup, shown when an event in the calendar is clicked.

  Opened by a click on an event in the calendar (Calendar.svelte). Delete,
  duplicate and modify open the dialogs (main.js).
-->
<script>
  import { tick } from 'svelte';
  import { t } from '../lib/i18n.js';
  import { explain } from '../lib/rrule.js';
  import { faCalendar, faCopy, faPenToSquare, faTrashCan, faBell } from '@fortawesome/free-regular-svg-icons';
  import { faAlignLeft, faLocationDot, faRotateRight } from '@fortawesome/free-solid-svg-icons';
  import Icon from './Icon.svelte';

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

{#snippet detail(icon, label, text)}
  <div class="detail">
    <dt title={label}><Icon {icon} /><span class="sr-only">{label}</span></dt>
    <dd>{text}</dd>
  </div>
{/snippet}

{#if event !== null}
  <div
    class="event-details"
    class:positioned
    style:top="{top}px"
    style:left="{left}px"
    bind:this={popup}
    role="dialog"
    aria-labelledby="event-details-title"
  >
    <!-- Card with a bar in the color of the event at the top -->
    <article style:border-top-color={event.color || event.calendar_color}>
      <header>
        <div>
          <strong id="event-details-title">{event.title}</strong>
          <p class="dates">{event.readable_dates}</p>
        </div>
        <button class="close" aria-label={t('labels.close')} onclick={close}>&times;</button>
      </header>

      <!-- One row per detail, an icon instead of the label (the label stays for
           screen readers and shows on mouse hover) -->
      <dl>
        <div class="detail">
          <dt title={t('labels.calendar')}><Icon icon={faCalendar} /><span class="sr-only">{t('labels.calendar')}</span></dt>
          <dd><span class="calendar-color" style:background-color={event.calendar_color}></span> {event.calendar_name}</dd>
        </div>

        {#if event.location}
          {@render detail(faLocationDot, t('labels.location'), event.location)}
        {/if}

        {#if event.description}
          {@render detail(faAlignLeft, t('labels.description'), event.description)}
        {/if}

        {#if event.rrule}
          {@render detail(faRotateRight, t('labels.repeat'), explain(event.rrule))}
        {/if}

        {#each event.reminders as reminder}
          {@render detail(faBell, t('labels.reminder'), reminder.count + ' ' + t('labels.' + reminder.unit) + ' ' + t('labels.before_start'))}
        {/each}
      </dl>

      {#if event.actions}
        <footer>
          <button class="secondary outline" onclick={() => act(ondelete)}><Icon icon={faTrashCan} /> {t('labels.delete')}</button>
          <button class="secondary outline" onclick={() => act(onduplicate)}><Icon icon={faCopy} /> {t('labels.duplicate')}</button>
          <button onclick={() => act(onmodify)}><Icon icon={faPenToSquare} /> {t('labels.modify')}</button>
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

  /* Bar in the color of the event at the top of the card */
  article {
    margin: 0;
    border-top: 0.375rem solid;
  }

  header {
    display: flex;
    justify-content: space-between;
    align-items: start;
    gap: 1rem;
  }

  header strong {
    font-size: 1.125rem;
    overflow-wrap: anywhere;
  }

  .dates {
    margin: 0.25rem 0 0;
    color: var(--pico-muted-color);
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

  dl {
    display: grid;
    gap: 0.5rem;
    margin: 0;
  }

  .detail {
    display: grid;
    grid-template-columns: 1.25rem 1fr;
    gap: 0.75rem;
    align-items: baseline;
  }

  dt {
    color: var(--pico-muted-color);
    text-align: center;
  }

  dd {
    margin: 0;
    overflow-wrap: anywhere;
  }

  .calendar-color {
    display: inline-block;
    width: 0.75rem;
    height: 0.75rem;
    border-radius: 50%;
    vertical-align: -0.05em;
  }

  /* Actions: delete on the left, duplicate in the middle, modify on the right */
  footer {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 0.5rem;
  }

  /* Compact, so all three fit in one row */
  footer button {
    margin: 0;
    padding: 0.375rem 0.75rem;
    font-size: 0.9375rem;
  }
</style>
