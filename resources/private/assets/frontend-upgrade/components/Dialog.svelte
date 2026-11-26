<!--
  Modal dialog on the native <dialog> element, styled by Blades.
  The browser masks the page behind it, Escape closes it.

  <Dialog bind:open title="…">
    {#snippet footer()}<button>…</button>{/snippet}
    content
  </Dialog>
-->
<script>
  import { t } from '../lib/i18n.js';
  import { theme } from '../lib/theme.js';

  let { open = $bindable(false), title, children, footer } = $props();

  let dialog = $state();

  $effect(() => {
    if (open && !dialog.open) {
      dialog.showModal();
    }
    if (!open && dialog.open) {
      dialog.close();
    }
  });
</script>

<div class="pico">
  <dialog bind:this={dialog} onclose={() => (open = false)}>
    {#if open}
      <article data-theme={theme()}>
        <header>
          <button rel="prev" aria-label={t('labels.close')} onclick={() => (open = false)}></button>
          <h2>{title}</h2>
        </header>
        {@render children()}
        {#if footer}
          <footer>{@render footer()}</footer>
        {/if}
      </article>
    {/if}
  </dialog>
</div>

<style>
  article {
    /* data-theme sits on the article (see lib/theme.js), so it sets its own text color */
    color: var(--pico-color);
  }

  h2 {
    font-size: 1.25rem;
  }

  /* Buttons come from the caller (footer snippet). Blades makes submit
     buttons full width, in the footer they sit side by side on the right. */
  footer {
    display: flex;
    justify-content: flex-end;
    gap: 0.5rem;
  }

  footer :global(button) {
    width: auto;
    margin: 0;
  }
</style>
