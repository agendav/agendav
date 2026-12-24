<!--
	Input for user email to share a calendar with.

	NOTE: this is needed for Sabre/DAV since their principal-property-search is
          broken <https://github.com/sabre-io/dav/issues/989> and anyway it requires
          users to be admins to get other users principals. If a user supplies a
          non-existing email, this will not fail.

	<PrincipalInput onselect={(email) => …} />
-->
<script>
	let { onselect, id } = $props();

	let term = $state('');
	let input = $state();

	export function focus() {
		input.focus();
	}

	function select(email) {
		onselect(email);
		term = '';
		input.focus();
	}

	function onKeydown(event) {
		if (event.key === 'Enter') {
			event.preventDefault();
			select(term);
		}
	}
</script>

<div class="principal-input">
	<input
		{id}
		maxlength="255"
		autocomplete="off"
		role="combobox"
		bind:this={input}
		bind:value={term}
		onkeydown={onKeydown}
	/>
</div>

<style>
	.principal-input {
		position: relative;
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
