<?php
/**
 * AgenDAV instance configuration.
 *
 * Copy this file to settings.php and adjust the values for your setup.
 * Do not modify default.settings.php - it is overwritten on upgrades.
 *
 * This file holds the general settings of your organisation, commit it to
 * your own repository. Secrets and per-server values (database, CalDAV URLs,
 * csrf.secret, autologin) belong in environment variables, see .env.template.
 *
 * Only settings that differ from the defaults need to be included here.
 * See default.settings.php for the full list with documentation.
 */

return [
    // ------------------------------------------------------------------
    // Site
    // ------------------------------------------------------------------

    // App title
    'site.title' => 'Our Calendar',

    // Site logo (stored in public/img)
    // 'site.logo' => 'my_logo.svg',
    // 'site.logo_dark' => 'my_logo_dark.svg',

    // ------------------------------------------------------------------
    // Database
    // ------------------------------------------------------------------

    // The connection is set with the environment variables, see
    // »AGENDAV_DB_*« in .env / .env.template. Examples for MySQL/MariaDB,
    // PostgreSQL and SQLite are in the configuration docs (db.options).

    // ------------------------------------------------------------------
    // CalDAV server
    // ------------------------------------------------------------------

    // URLs are merged with the environment variables,
    // see »AGENDAV_CALDAV_*« in .env / .env.template

    // Authentication method: 'basic' or 'digest'
    // 'caldav.authmethod' => 'basic',

    // ------------------------------------------------------------------
    // Features
    // ------------------------------------------------------------------

    // Whether to show CalDAV URLs to users
    // 'caldav.publicurls' => true,

    // Calendar sharing (deprecated - only works with DAViCal)
    // 'calendar.sharing' => true,

    // iCal feed subscriptions, the server fetches external feeds
    // given by the users (SSRF risk, see default.settings.php)
    // 'calendar.subscriptions' => true,

    // ------------------------------------------------------------------
    // User defaults (users can override these in their preferences)
    // ------------------------------------------------------------------

    // 'defaults.color_scheme' => 'auto',

    // 'defaults.timezone'   => 'Europe/Berlin',
    // 'defaults.language'   => 'en',
    // 'defaults.time_format' => '24',
    // 'defaults.date_format' => 'dmy',
    // 'defaults.weekstart'  => 1,
    // 'defaults.show_week_nb'  => true,
];
