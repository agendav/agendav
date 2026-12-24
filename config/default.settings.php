<?php
/**
 * App configuration defaults.
 *
 * IMPORTANT: These are AgenDAV defaults. Do not change this file, apply your
 * changes to settings.php. Copy the template file config/settings.php.template
 * to config/settings.php and edit it as needed.
 *
 * NOTE: Some values change depending on the environment. Particularly:
 * - debug
 * - http.debug
 * - log.level
 * - twig.options
 * - session.storage.options.cookie_secure
 */

$isDevelopment = getenv('AGENDAV_ENVIRONMENT') === 'dev';

return [
    // Site title
    'site.title' => 'AgenDAV',

    // Site logo (stored in public/img)
    'site.logo' => 'agendav_logo.svg',

    // Site logo for the dark color scheme (stored in public/img)
    // When using a custom site.logo, set a matching dark logo here, or leave
    // it empty to use the regular logo in the dark color scheme as well
    'site.logo_dark' => 'agendav_logo_dark.svg',

    // Site favicon (stored public/img)
    'site.favicon' => 'favicon.ico',

    // Site footer. Optional
    'site.footer' => 'AgenDAV ' . \AgenDAV\Version::V,

    // Base path when AgenDAV is served from a subdirectory (e.g. '/agendav').
    // Empty string means it is served at the root of the domain. Used to set
    // Slim's base path (routing + url_for) and to prefix generated asset URLs.
    // (environment variable AGENDAV_BASE_PATH)
    'app.base_path' => getenv('AGENDAV_BASE_PATH') ?: '',

    // Trusted proxy ips
    'proxies' => [],

    // Database settings (environment variables AGENDAV_DB_*)
    // AGENDAV_DB_PATH is the database file for pdo_sqlite
    'db.options' => [
        'driver' => getenv('AGENDAV_DB_DRIVER') ?: 'pdo_mysql',
        'host' => getenv('AGENDAV_DB_HOST') ?: 'localhost',
        'dbname' => getenv('AGENDAV_DB_NAME') ?: 'agendav',
        'user' => getenv('AGENDAV_DB_USER') ?: 'root',
        'password' => getenv('AGENDAV_DB_PASSWORD') ?: '',
        'charset' => getenv('AGENDAV_DB_CHARSET') ?: null,
        'path' => getenv('AGENDAV_DB_PATH') ?: null,
    ],

    // CSRF secret (environment variable AGENDAV_CSRF_SECRET) - REQUIRED, a per-installation
    // random string. Generate with: php -r 'echo bin2hex(random_bytes(32))."\n";'
    'csrf.secret' => getenv('AGENDAV_CSRF_SECRET') ?: '',

    // Key to encrypt CalDAV passwords of the users in the session store,
    // 64 hex characters (generate one with: php -r 'echo bin2hex(random_bytes(32));')
    // When empty (the default), then AgenDAV generates a key and stores
    // it in `var/session.key`. Set it in containers without a persistent
    // var volume, or when several servers share the sessions.
    // Every change of the key invalidates all existing sessions.
    // (environment variable `AGENDAV_SESSION_ENCRYPTION_KEY`).
    'session.encryption.key' => getenv('AGENDAV_SESSION_ENCRYPTION_KEY') ?: '',

    // Languages
    'languages' => [
        'br'    => 'Brezhoneg',
        'ca'    => 'Català',
        'de_DE' => 'Deutsch (Deutschland)',
        'en'    => 'English',
        'es_ES' => 'Español (España)',
        'et'    => 'Eesti',
        'fi'    => 'Suomi',
        'fr_FR' => 'Français (France)',
        'cs_CZ' => 'Čeština (Česká republika)',
        'hr_HR' => 'Hrvatski (Hrvatska)',
        'hu_HU' => 'Magyar (Magyarország)',
        'it_IT' => 'Italiano (Italia)',
        'ja_JP' => '日本語',
        'nb_NO' => 'Norsk bokmål',
        'nl_NL' => 'Nederlands (Nederland)',
        'pl'    => 'Polski',
        'pt_BR' => 'Português (Brasil)',
        'pt_PT' => 'Português (Portugal)',
        'ru_RU' => 'Русский (Россия)',
        'sk'    => 'Slovenčina',
        'sv_SE' => 'Svenska (Sverige)',
        'tr'    => 'Türkçe',
        'zh_CN' => '中文（简体）',
    ],

    // Debug mode - show exception details (class, message, file:line)
    // on error pages (true in development environment)
    'debug' => $isDevelopment,

    // Session parameters
    'session.storage.options' => [
        'name' => 'agendav_sess',
        'cookie_lifetime' => 0,
        'cookie_httponly' => true,
        // HTTPS-only cookie. Set to false if AgenDAV is intentionally served
        // over plain HTTP (not recommended). False in the development environment
        'cookie_secure' => !$isDevelopment,
        // Lax tolerates top-level navigations from third parties,
        // but blocks cross-site form submissions and iframes
        'cookie_samesite' => 'Lax',
        // Refuse uninitialised session ids supplied by clients
        'use_strict_mode' => 1,
    ],

    // Stylesheets and print stylesheets
    'stylesheets' => ['agendav.css'],
    'print.stylesheets' => ['agendav.print.css'],

    // Additional JavaScript (calendar is always included)
    'scripts' => [],

    // Twig templates path
    'twig.path' => [__DIR__ . '/../resources/private/templates'],

    // Twig options (no cache and debug on in the development environment)
    'twig.options' => [
        'cache' => $isDevelopment ? false : __DIR__ . '/../var/cache/twig',
        'debug' => $isDevelopment,
    ],

    // Log file (environment variable AGENDAV_LOG_FILE). {date} is replaced
    // with the current date (one file per day). Set to 'php://stdout' to send
    // logs to standard output in containers, or to an empty string to write
    // no logs at all. An empty environment variable disables logs as well.
    'log.file' => getenv('AGENDAV_LOG_FILE') !== false
        ? getenv('AGENDAV_LOG_FILE')
        : __DIR__ . '/../var/log/agendav-{date}.log',

    // Days with log entries to keep (environment variable
    // AGENDAV_LOG_RETENTION_DAYS), older files are deleted. Only applies when
    // log.file contains {date}. 0 keeps all files.
    'log.retention_days' => getenv('AGENDAV_LOG_RETENTION_DAYS') !== false
        ? (int) getenv('AGENDAV_LOG_RETENTION_DAYS')
        : 7,

    // Logging level (environment variable AGENDAV_LOG_LEVEL, DEBUG in the
    // development environment, INFO otherwise)
    'log.level' => getenv('AGENDAV_LOG_LEVEL') ?: ($isDevelopment ? 'DEBUG' : 'INFO'),

    // Write the stack trace of errors to the log
    'log.trace' => true,

    // Internal URL used by AgenDAV to talk to the CalDAV server
    // (environment variable AGENDAV_CALDAV_BASEURL)
    'caldav.baseurl' => getenv('AGENDAV_CALDAV_BASEURL') ?: 'http://localhost:81/',

    // Authentication method required by CalDAV server (basic or digest)
    // (environment variable AGENDAV_CALDAV_AUTHMETHOD)
    'caldav.authmethod' => getenv('AGENDAV_CALDAV_AUTHMETHOD') ?: 'basic',

    // Base URL of the CalDAV server shown to users, the calendar path sent by
    // the CalDAV server is added to it. Empty = no CalDAV URLs are shown
    // (environment variable AGENDAV_CALDAV_BASEURL_PUBLIC)
    'caldav.baseurl.public' => getenv('AGENDAV_CALDAV_BASEURL_PUBLIC') ?: '',

    // Connection timeout in seconds for CalDAV requests and subscribed
    // calendar feeds, 0 waits forever
    'caldav.connect.timeout' => 10,

    // Timeout in seconds for the whole CalDAV request or subscribed calendar
    // feed, including the response, 0 waits forever
    'caldav.response.timeout' => 30,

    // Whether to verify the SSL certificate of the CalDAV server
    // (environment variable AGENDAV_CALDAV_CERTIFICATE_VERIFY, '0' or 'false'
    // disables it, for an internal server with a self-signed certificate)
    'caldav.certificate.verify' => !in_array(getenv('AGENDAV_CALDAV_CERTIFICATE_VERIFY'), ['0', 'false'], true),

    // Email attribute name
    'principal.email.attribute' => '{DAV:}email',

    // Calendar sharing (deprecated - only works with DAViCal)
    // For Nextcloud, Baikal and other servers use server-side delegation instead.
    'calendar.sharing' => false,

    // Enable iCal feed subscriptions
    // Disabled by default because it causes the server to fetch external
    // URLs on behalf of users. Only http/https URLs are accepted.
    // Do not enable on servers reachable from untrusted users if
    // AgenDAV runs in a local network and may expose internal services (SSRF risk).
    'calendar.subscriptions' => false,

    // Allow users to download a calendar as .ics file (Import/Export tab)
    // One export loads all events of the calendar from the CalDAV server
    'calendar.export' => true,

    // Allow users to upload an .ics file into a calendar (Import/Export tab)
    // Each event of the file is saved with one request to the CalDAV server
    'calendar.import' => true,

    // Largest .ics file for the import, in bytes (default: 2 MB)
    'calendar.import.max_size' => 2 * 1024 * 1024,

    // Most events in one .ics file for the import
    'calendar.import.max_events' => 1000,

    // Calendar sharing permissions (deprecated - only relevant when calendar.sharing is enabled)
    // These defaults are only useful for DAViCal (http://wiki.davical.org/index.php/Permissions)
    'calendar.sharing.permissions' => [
        'owner' => [
            '{DAV:}all',
            '{DAV:}read',
            '{DAV:}unlock',
            '{DAV:}read-acl',
            '{DAV:}read-current-user-privilege-set',
            '{DAV:}write-acl',
            '{urn:ietf:params:xml:ns:caldav}read-free-busy',
            '{DAV:}write',
            '{DAV:}write-properties',
            '{DAV:}write-content',
            '{DAV:}bind',
            '{DAV:}unbind',
        ],
        'read-only' => ['{DAV:}read', '{urn:ietf:params:xml:ns:caldav}read-free-busy'],
        'read-write' => ['{DAV:}read', '{DAV:}write', '{urn:ietf:params:xml:ns:caldav}read-free-busy'],
        'default' => ['{urn:ietf:params:xml:ns:caldav}read-free-busy'],
    ],

    // Default timezone
    'defaults.timezone' => 'Europe/Madrid',

    // Default language
    'defaults.language' => 'en',

    // Default time format. Options: '12' / '24'
    'defaults.time_format' => '24',

    // Default date format. Options: ymd, dmy, mdy
    'defaults.date_format' => 'ymd',

    // Default first day of week. Options: 0 (Sunday), 1 (Monday)
    'defaults.weekstart' => 0,

    // Default for showing the week numbers. Options: true/false
    'defaults.show_week_nb' => false,

    // Default for showing the "now" indicator
    'defaults.show_now_indicator' => true,

    // Default number of days covered by the "list" (agenda) view. Allowed values: 7, 14 or 31
    'defaults.list_days' => 7,

    // Default view (month, week, day or list)
    'defaults.default_view' => 'month',

    // Default color scheme. Options: light, dark, auto (follows the operating system)
    'defaults.color_scheme' => 'light',

    // Logout redirection. Optional
    'logout.redirection' => '',

    // Calendar and event colors (hex codes). The defaults are CSS3 compliant colors,
    // so the 'css3' option in calendar.event_color_format writes them
    // without any change.
    // @deprecated Bare hex without '#' (e.g. '00bfff') is still accepted but deprecated
    'calendar.colors' => [
        // deepskyblue, royalblue, tomato, crimson, darkorchid, slateblue
        '#00bfff', '#4169e1', '#ff6347', '#dc143c', '#9932cc', '#6a5acd',
        // lightblue, lightsteelblue, mistyrose, pink, thistle, lavender
        '#add8e6', '#b0c4de', '#ffe4e1', '#ffc0cb', '#d8bfd8', '#e6e6fa',
        // mediumseagreen, gold, yellowgreen, darkorange, sienna, darkgray
        '#3cb371', '#ffd700', '#9acd32', '#ff8c00', '#a0522d', '#a9a9a9',
        // lightgreen, lemonchiffon, lightgoldenrodyellow, moccasin, lightgray, whitesmoke
        '#90ee90', '#fffacd', '#fafad2', '#ffe4b5', '#d3d3d3', '#f5f5f5',
    ],

    // Format used to write event colors (COLOR property): 'hex' (#rrggbb) or
    // 'css3' (closest CSS3 color name, as defined by RFC 7986). Use 'css3'
    // to stay compliant with other clients that only read color names,
    // such as DAVx5. Calendar colors are always written as hex, in all clients.
    'calendar.event_color_format' => 'hex',

    // Hide all calendars when the page loads, so no events are fetched until
    // the user enables a calendar.
    'calendar.start_hidden' => false,

    // Make the whole instance read-only: disables creating, editing and
    // deleting events and calendars, and hides the preferences page.
    'calendar.read_only' => false,

    // Kiosk mode for an unattended wall screen: hides the navbar, the
    // sidebar and the calendar controls, disables clicks on events.
    // Shows all calendars of the account. Activates calendar.read_only.
    // Combine this with the autologin settings below.
    'calendar.kiosk_mode' => false,

    // Additional authentication methods (FQCNs implementing AuthenticationMethodInterface)
    'auth.methods' => [],

    // Automatically log in to the CalDAV backend with the credentials below
    // (environment variables AGENDAV_AUTOLOGIN_USERNAME and
    // AGENDAV_AUTOLOGIN_PASSWORD). Leave both empty to disable. Use a
    // dedicated, low-privilege CalDAV account for this, not a personal
    // account. Hides the logout button automatically.
    // Combine with calendar.kiosk_mode for an unattended kiosk display.
    'autologin.username' => getenv('AGENDAV_AUTOLOGIN_USERNAME') ?: '',
    'autologin.password' => getenv('AGENDAV_AUTOLOGIN_PASSWORD') ?: '',

    // Log every request to the CalDAV server and its response to log.file
    // For debugging CalDAV only, true in the development environment
    'http.debug' => $isDevelopment,

    // Session storage backend. 'pdo' uses the database (default); 'native' uses
    // PHP file sessions (useful on hosts where MariaDB GET_LOCK() is unavailable).
    'session.handler' => 'pdo',

    // Doctrine ORM metadata/query cache driver. 'filesystem' (default) writes to
    // var/cache/. Set to 'redis' when a Redis server is reachable at orm.cache.redis.dsn.
    'orm.cache' => 'filesystem',

    // Redis DSN used when orm.cache = 'redis'. Example: 'redis://localhost:6379'
    'orm.cache.redis.dsn' => 'redis://localhost:6379',
];
