<?php

/**
 * Settings of the online demo. All values are public: the demo runs in the
 * browser of the visitor and holds example data only.
 */
require_once '/app/demo/CalDavHandler.php';

// Written by demo.js: base_path, timezone
$demoConfig = json_decode(file_get_contents('/app/demo/demo.json'), true);

return [
    'site.title' => 'AgenDAV Demo',
    'app.base_path' => $demoConfig['base_path'],
    'db.options' => ['driver' => 'pdo_sqlite', 'path' => '/app/var/agendav.sqlite'],
    'csrf.secret' => 'public-demo',
    'session.encryption.key' => str_repeat('00', 32),
    'session.storage.options' => ['cookie_secure' => false],
    'log.file' => '/app/var/agendav.log',
    'caldav.baseurl' => 'http://caldav.demo/',
    'http.handler' => new CalDavHandler('/app/var/caldav.sqlite'),
    'autologin.username' => 'demo',
    'autologin.password' => 'demo',
    'defaults.timezone' => $demoConfig['timezone'],
    'defaults.weekstart' => 1,
];
