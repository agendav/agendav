<?php
/**
 * AgenDAV instance configuration: Docker development stack.
 *
 * Copied to config/settings.php by smoke-test.sh and reset-events.sh.
 * Not for production use.
 *
 * Only settings that differ from the defaults need to be included here.
 * See default.settings.php for the full list with documentation.
 */

return [
    // ------------------------------------------------------------------
    // Site
    // ------------------------------------------------------------------

    // App title
    'site.title' => 'AgenDAV (docker)',

    'csrf.secret' => 'docker-dev-csrf-secret-do-not-use-in-production',

    // ------------------------------------------------------------------
    // Database
    // ------------------------------------------------------------------

    'db.options' => [
        'driver'   => 'pdo_mysql',
        'host'     => 'db',
        'dbname'   => 'agendav',
        'user'     => 'agendav',
        'password' => 'agendav',
        'charset'  => 'utf8mb4',
    ],

    // ------------------------------------------------------------------
    // CalDAV server
    // ------------------------------------------------------------------

    'caldav.baseurl'        => 'http://baikal/dav.php/',
    'caldav.baseurl.public' => 'http://localhost:8081/dav.php/',

    // ------------------------------------------------------------------
    // Authentication
    // ------------------------------------------------------------------

    // Enable HTTP Basic auth as an alternative to the form login
    'auth.methods' => [\AgenDAV\Authentication\HttpBasic::class],

    // ------------------------------------------------------------------
    // Features
    // ------------------------------------------------------------------

    'calendar.subscriptions' => true,
];
