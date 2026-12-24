<!--
	Modify a recurring event: only this repetition, this and all following ones
	(the rest of the series), or all repetitions (the whole series). The series
	is loaded with GET /events/definition. Replaces
	open_event_modify_recurrent_dialog() and load_base_event_for().
-->
<script>
	import Dialog from './Dialog.svelte';
	import { t } from '../lib/i18n.js';
	import { loadConfig } from '../lib/config.js';
	import { get, ApiError } from '../lib/api.js';
	import { showMessage } from '../lib/messages.svelte.js';

	/** @type {{ onedit: function(object) }} Opens the event dialog */
	let { onedit } = $props();

	let open = $state(false);
	let busy = $state(null);
	let event = $state(null);

	/**
	* @param {object} data One repetition of a recurring event
	*/
	export function show(data) {
		event = data;
		busy = null;
		open = true;
	}

	function onlyThis() {
		open = false;
		onedit(event);
	}

	/**
	* @param {'following'|'all'} scope Repetitions to edit
	*/
	async function editSeries(scope) {
		busy = scope;
		// Marks the loaded series as "this and following", also when it is saved
		const following = scope === 'following' ? { recurrence_id: event.recurrence_id } : {};
		try {
			const { preferences } = await loadConfig();
			const series = await get('events/definition', {
				calendar: event.calendar,
				uid: event.uid,
				timezone: preferences.timezone,
				...following,
			});
			open = false;
			onedit({ ...series, ...following, following: scope === 'following' });
		} catch (error) {
			if (!(error instanceof ApiError)) {
				throw error;
			}
			showMessage(t('messages.error_interfacefailure'), error.message);
		} finally {
			busy = null;
		}
	}
</script>

<Dialog bind:open title={t('labels.editevent')}>
	<p>{t('messages.info_edit_recurrent_event')}</p>
	<p>{t('messages.info_edit_following_splits_series')}</p>
	{#if event?.has_exceptions}
		<p>{t('messages.info_base_event_with_exceptions_modification')}</p>
	{/if}

	{#snippet footer()}
		<button type="button" disabled={busy !== null} onclick={onlyThis}>{t('labels.edit_only_this_repetition')}</button>
		<button type="button" disabled={busy !== null} aria-busy={busy === 'following'} onclick={() => editSeries('following')}>
			{t('labels.edit_this_and_following')}
		</button>
		<button type="button" disabled={busy !== null} aria-busy={busy === 'all'} onclick={() => editSeries('all')}>
			{t('labels.edit_all_repetitions')}
		</button>
	{/snippet}
</Dialog>
