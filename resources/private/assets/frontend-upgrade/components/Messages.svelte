<!--
  Messages for the user in the top right corner (lib/messages.svelte.js).
  Replaces the freeow plugin.
-->
<script>
  import { messages, closeMessage, keepMessage } from '../lib/messages.svelte.js';
</script>

<div class="messages" role="status" aria-live="polite">
  {#each messages as message (message.id)}
    <!-- svelte-ignore a11y_click_events_have_key_events, a11y_no_static_element_interactions -->
    <div
      class="message {message.type}"
      onclick={() => closeMessage(message.id)}
      onmouseenter={() => keepMessage(message.id)}
    >
      <strong>{message.title}</strong>
      {#if message.message}<p>{message.message}</p>{/if}
    </div>
  {/each}
</div>

<style>
  .messages {
    position: fixed;
    top: 40px;
    right: 10px;
    z-index: 9999;
    width: 300px;
    max-width: calc(100vw - 20px);
  }

  .message {
    margin-bottom: 5px;
    padding: 8px 12px;
    border: 3px solid;
    border-radius: 12px;
    box-shadow: 2px 2px 3px #888;
    color: white;
    cursor: pointer;
    opacity: 0.9;
    overflow-wrap: anywhere;
  }

  .message p {
    margin: 4px 0 0;
    font-size: 0.85em;
  }

  .error {
    border-color: #e27782;
    background: #9a1120;
  }

  .error:hover {
    border-color: #77121d;
  }

  .success {
    border-color: #33ac00;
    background: #2f7013;
  }

  .success:hover {
    border-color: #1a390d;
  }
</style>
