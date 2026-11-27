<!--
  Messages for the user in the top right corner (lib/messages.svelte.js).
  Replaces the freeow plugin. Errors are announced right away (role alert),
  success messages politely (role status).
-->
<script>
  import { fly, fade } from 'svelte/transition';
  import { flip } from 'svelte/animate';
  import { t } from '../lib/i18n.js';
  import { messages, closeMessage, keepMessage } from '../lib/messages.svelte.js';
</script>

<div class="messages">
  {#each messages as message (message.id)}
    <!-- svelte-ignore a11y_click_events_have_key_events -->
    <div
      class="message {message.type}"
      role={message.type === 'error' ? 'alert' : 'status'}
      onclick={() => closeMessage(message.id)}
      onmouseenter={() => keepMessage(message.id)}
      in:fly={{ x: 40, duration: 200 }}
      out:fade={{ duration: 150 }}
      animate:flip={{ duration: 200 }}
    >
      <div class="text">
        <strong>{message.title}</strong>
        {#if message.message}<p>{message.message}</p>{/if}
      </div>
      <button class="close" aria-label={t('labels.close')} onclick={() => closeMessage(message.id)}>&times;</button>
    </div>
  {/each}
</div>

<style>
  .messages {
    position: fixed;
    top: 4rem;
    right: 1rem;
    z-index: 9999;
    width: 20rem;
    max-width: calc(100vw - 2rem);
  }

  .message {
    display: flex;
    align-items: start;
    gap: 0.5rem;
    margin-bottom: 0.5rem;
    padding: 0.75rem 1rem;
    border-left: 0.25rem solid;
    border-radius: var(--pico-border-radius);
    background: var(--pico-card-background-color);
    box-shadow: var(--pico-card-box-shadow);
    color: var(--pico-color);
    cursor: pointer;
    overflow-wrap: anywhere;
  }

  .error {
    border-left-color: var(--pico-del-color);
  }

  .error strong {
    color: var(--pico-del-color);
  }

  .success {
    border-left-color: var(--pico-ins-color);
  }

  .success strong {
    color: var(--pico-ins-color);
  }

  .text {
    flex: 1;
  }

  .text p {
    margin: 0.25rem 0 0;
    font-size: 0.875em;
  }

  .close {
    width: auto;
    margin: 0;
    padding: 0 0.25rem;
    border: none;
    background: none;
    color: var(--pico-muted-color);
    font-size: 1.25rem;
    line-height: 1;
  }
</style>
