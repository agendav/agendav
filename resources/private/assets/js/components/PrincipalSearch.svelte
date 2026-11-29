<!--
  Search field for principals (users) to share a calendar with.
  Same behavior as the jQuery UI autocomplete it replaces: searches from
  3 characters after a short pause, caches results per search term, only
  shows the response of the latest request, arrow keys, Enter and Escape.

  <PrincipalSearch onselect={(principal) => …} />
-->
<script>
  import { get } from '../lib/api.js';

  const MIN_LENGTH = 3;
  const DELAY = 300;

  let { onselect, id } = $props();

  let term = $state('');
  let results = $state([]);
  let active = $state(-1);
  let input = $state();

  const cache = {};
  let latest = 0;
  let timer;

  export function focus() {
    input.focus();
  }

  function onInput() {
    clearTimeout(timer);
    if (term.length < MIN_LENGTH) {
      results = [];
      return;
    }
    timer = setTimeout(search, DELAY);
  }

  async function search() {
    const current = term;
    if (current in cache) {
      show(cache[current]);
      return;
    }
    const request = ++latest;
    let found;
    try {
      found = await get('principals', { term: current });
    } catch (error) {
      // Like the old autocomplete: a failed search just shows no results
      found = [];
    }
    cache[current] = found;
    // An older request that answers late must not replace newer results
    if (request === latest) {
      show(found);
    }
  }

  function show(found) {
    results = found;
    active = -1;
  }

  function choose(principal) {
    onselect(principal);
    term = '';
    results = [];
    input.focus();
  }

  function onKeydown(event) {
    if (results.length === 0) {
      return;
    }
    if (event.key === 'ArrowDown') {
      event.preventDefault();
      active = (active + 1) % results.length;
    }
    if (event.key === 'ArrowUp') {
      event.preventDefault();
      active = (active - 1 + results.length) % results.length;
    }
    if (event.key === 'Enter' && active >= 0) {
      event.preventDefault();
      choose(results[active]);
    }
    if (event.key === 'Escape') {
      // Close the result list, not the dialog
      event.preventDefault();
      results = [];
    }
  }
</script>

<div class="principal-search">
  <input
    {id}
    type="search"
    maxlength="255"
    autocomplete="off"
    role="combobox"
    aria-expanded={results.length > 0}
    aria-controls="principal-search-results"
    bind:this={input}
    bind:value={term}
    oninput={onInput}
    onkeydown={onKeydown}
  />
  {#if results.length > 0}
    <ul id="principal-search-results" role="listbox">
      {#each results as principal, index}
        <li role="option" aria-selected={index === active}>
          <button type="button" class:active={index === active} onclick={() => choose(principal)}>
            {principal.displayname}
            {#if principal.email}<em>&lt;{principal.email}&gt;</em>{/if}
          </button>
        </li>
      {/each}
    </ul>
  {/if}
</div>

<style>
  .principal-search {
    position: relative;
  }

  ul {
    position: absolute;
    z-index: 10;
    left: 0;
    right: 0;
    margin: calc(var(--pico-spacing) * -0.75) 0 0;
    padding: 0.25rem 0;
    list-style: none;
    background: var(--pico-card-background-color);
    border: 1px solid var(--pico-muted-border-color);
    border-radius: var(--pico-border-radius);
    box-shadow: var(--pico-card-box-shadow);
  }

  li {
    margin: 0;
    padding: 0;
    list-style: none;
  }

  button {
    width: 100%;
    margin: 0;
    padding: 0.25rem 0.75rem;
    text-align: left;
    border: none;
    border-radius: 0;
    background: none;
    /* Blades sets --pico-color on buttons themselves, take the dialog's text color */
    color: inherit;
  }

  button:hover,
  button.active {
    background: var(--pico-dropdown-hover-background-color);
  }
</style>
