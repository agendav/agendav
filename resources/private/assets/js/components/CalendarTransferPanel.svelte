<!--
  Import/Export tab of the calendar dialog: downloads the calendar as .ics.
  Not shown for subscriptions, they have their own feed URL, and not when the
  setting calendar.export is disabled.
-->
<script>
  import { t } from '../lib/i18n.js';

  /** @type {{ calendar: object, config: object }} Calendar from the calendar list, app config */
  let { calendar, config } = $props();

  let exportUrl = $derived(
    config.base_app_url + 'calendars/export?calendar=' + encodeURIComponent(calendar.calendar)
  );
</script>

<section>
  <h3>{t('labels.export')}</h3>
  <p class="hint">{t('labels.export_hint')}</p>
  <a href={exportUrl} download role="button" class="outline">{t('labels.export_download')}</a>
</section>

<style>
  h3 {
    margin-bottom: 0.25rem;
    font-size: 1rem;
  }

  .hint {
    color: var(--pico-muted-color);
  }
</style>
