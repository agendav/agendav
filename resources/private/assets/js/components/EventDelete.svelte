<!--
	Deletes an event, started by "Delete" in the event details popup.
	Like the old code: a single event is deleted right away, for a recurring
	event a dialog asks whether to delete only this repetition, this and all
	following ones, or all of them.
	The calendar of the event is loaded again afterwards.
-->
<script>
	import Dialog from './Dialog.svelte';
	import { t } from '../lib/i18n.js';
	import { post, ApiError } from '../lib/api.js';
	import { reloadEvents } from '../lib/calendars.svelte.js';
	import { showApiError } from '../lib/messages.svelte.js';

	let open = $state(false);
	let busy = $state(null);
	let event = $state(null);

	/**
	* @param {object} data Event from the popup: id, calendar, uid, href, etag, recurrence_id, recurrent
	*/
	export function remove(data) {
		event = data;
		if (!data.recurrent) {
			send('all');
			return;
		}
		busy = null;
		open = true;
	}

	/**
	* @param {'this'|'following'|'all'} scope Repetitions to delete
	*/
	async function send(scope) {
		busy = scope;
		const data = { calendar: event.calendar, uid: event.uid, href: event.href, etag: event.etag };
		if (scope !== 'all') {
			data.recurrence_id = event.recurrence_id;
		}
		if (scope === 'following') {
			data.following = true;
		}
		try {
			await post('events/delete', data);
			// Loading the calendar again also brings the new etag of the remaining repetitions
			reloadEvents([event.calendar]);
			open = false;
		} catch (error) {
			if (!(error instanceof ApiError)) {
				throw error;
			}
			showApiError(error, t('messages.error_event_not_deleted'), t('messages.error_oops'));
		} finally {
			busy = null;
		}
	}
</script>

<Dialog bind:open title={t('labels.deleteevent')}>
	<p>{t('messages.info_delete_recurrent_event')}</p>

	{#snippet footer()}
		<button type="button" disabled={busy !== null} aria-busy={busy === 'this'} onclick={() => send('this')}>
			{t('labels.delete_only_this_repetition')}
		</button>
		<button type="button" disabled={busy !== null} aria-busy={busy === 'following'} onclick={() => send('following')}>
			{t('labels.delete_this_and_following')}
		</button>
		<button type="button" disabled={busy !== null} aria-busy={busy === 'all'} onclick={() => send('all')}>
			{t('labels.delete_all_repetitions')}
		</button>
	{/snippet}
</Dialog>
