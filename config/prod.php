<?php

return [
    'debug' => false,

    // Assets
    'stylesheets' => ['agendav.css'],
    'print.stylesheets' => ['agendav.print.css'],
    // Scripts of pages using parts/bottom.html; the calendar page loads its own
    'scripts' => [],

    // Session parameters
    'session.storage.options' => [
        'name' => 'agendav_sess',
        'cookie_lifetime' => 0,
        'cookie_httponly' => true,
        // HTTPS-only cookie. Override to false in dev.php for local plain-HTTP
        // testing, or set to false here if AgenDAV is intentionally served
        // over HTTP (not recommended).
        'cookie_secure' => true,
        // Lax tolerates top-level navigations from third parties (clicked
        // links) but blocks cross-site form submissions / iframes — the
        // common-sense baseline for a webapp that doesn't need cross-site GETs.
        'cookie_samesite' => 'Lax',
        // Refuse uninitialised session ids supplied by clients (prevents
        // session-fixation pre-login by planting a known cookie).
        'use_strict_mode' => 1,
    ],
];
