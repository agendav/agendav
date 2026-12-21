.. _configuration:

Configuration
=============

AgenDAV provides a list of default settings which may be overwritten
in two places:

- ``config/settings.php`` holds the general settings of your organisation.
  It is the same on all servers, so commit it to your own repository.
- Environment variables hold everything that differs between servers (for
  example live, test and local development) and all secrets: the CSRF secret,
  the database credentials, the CalDAV URLs and the autologin credentials.
  Never commit them.

The settings in ``settings.php`` are merged over the defaults in
``default.settings.php``. Nested settings with named keys
(like ``session.storage.options``) are merged key by key, so you only
need the keys you change. Lists (like ``stylesheets`` or ``calendar.colors``)
are replaced as a whole.

The default settings may be overwritten by environment variables.
Set the environment variables in your web server or Docker configuration,
or in a ``.env`` file in the AgenDAV root directory.

The quickest way to get started is to copy the provided templates::

  $ cp .env.template .env
  $ cp config/settings.template.php config/settings.php

You only need to set ``AGENDAV_CSRF_SECRET``, the ``AGENDAV_DB_*`` values and
``AGENDAV_CALDAV_BASEURL`` to get a working installation.

All available settings with full documentation are listed in
``default.settings.php``. Do not modify ``default.settings.php`` - it is
overwritten on upgrades.

Reference
---------

.. confval:: site.title

   Title of every page

.. confval:: site.logo

   Image filename which will be used as a logo. Has to be a valid filename
   placed inside ``public/img/`` directory.

   The logo is shown 20 pixels high, so an SVG or a PNG of at least twice that
   height looks sharp. Defaults to ``agendav_logo.svg``. The PNG logos of earlier versions
   (``agendav_100transp.png``, ``agendav_100transp_dark.png``) are still
   shipped, so configurations naming them keep working.

.. confval:: site.logo_dark

   Image filename which will be used as a logo in the dark color scheme. Has to be a
   valid filename placed inside ``public/img/`` directory.

   Defaults to ``agendav_logo_dark.svg``, a dark variant of the default
   logo. When using a custom :confval:`site.logo`, set a matching dark logo
   here, or set it to an empty string to use :confval:`site.logo` in the dark
   color scheme as well.

.. confval:: site.favicon

   Icon filename which will be used as favicon. Has to be placed inside
   ``public/img/``.

.. confval:: site.footer

   Text to be placed in the footer.

.. confval:: app.base_path

   Base path when AgenDAV is served from a subdirectory, for example
   ``/agendav`` behind a reverse proxy. Empty (the default) means AgenDAV is
   served at the root of the domain. Set it as environment variable
   ``AGENDAV_BASE_PATH``. Example::

    AGENDAV_BASE_PATH=/agendav

.. confval:: stylesheets

   List of CSS files loaded on every page, from ``public/assets/dist/css/``.
   Add your own file after ``agendav.css`` to change the look without
   modifying AgenDAV files. The list replaces the default, so keep
   ``agendav.css``. Example::

    'stylesheets' => ['agendav.css', 'custom.css'],

.. confval:: print.stylesheets

   List of CSS files used when printing, from ``public/assets/dist/css/``.
   Defaults to ``['agendav.print.css']``.

.. confval:: scripts

   List of additional JavaScript files loaded on every page, from
   ``public/assets/dist/js/``. The calendar itself is always loaded. Empty by
   default. Example::

    'scripts' => ['custom.js'],

.. confval:: proxies

   Array of IPs of trusted proxies, on which the HTTP_X_FORWARDED_FOR header will be honored.

.. confval:: db.options

   Database connection parameters. Uses Doctrine DBAL syntax, so follow the guide at
   http://docs.doctrine-project.org/projects/doctrine-dbal/en/latest/reference/configuration.html
   for a better reference.

   Set the connection as environment variables.

   MySQL/MariaDB::

        AGENDAV_DB_DRIVER=pdo_mysql
        AGENDAV_DB_HOST=localhost
        AGENDAV_DB_NAME=agendav
        AGENDAV_DB_USER=agendav
        AGENDAV_DB_PASSWORD=password

   PostgreSQL::

        AGENDAV_DB_DRIVER=pdo_pgsql
        AGENDAV_DB_HOST=localhost
        AGENDAV_DB_NAME=agendav
        AGENDAV_DB_USER=agendav
        AGENDAV_DB_PASSWORD=password
        AGENDAV_DB_CHARSET=utf8

   SQLite (testing or single-user only)::

        AGENDAV_DB_DRIVER=pdo_sqlite
        AGENDAV_DB_PATH=/var/lib/agendav/agendav.sqlite

   Other connection parameters, for example a port, go into ``settings.php``
   and are merged with them::

        'db.options' => [
            'port' => 3307,
        ],

.. confval:: csrf.secret

   Per-installation secret used by the CSRF token manager. **Required**: AgenDAV
   refuses to start if this is missing or empty. Generate a value with::

      php -r 'echo bin2hex(random_bytes(32));'

   and set it as ``AGENDAV_CSRF_SECRET`` environment variable. Treat it like any other secret - do not
   commit it, do not share it, and rotate it if you suspect a leak (rotation
   invalidates outstanding sessions and CSRF tokens).

.. confval:: session.encryption.key

   Key to encrypt the CalDAV passwords of the users in the session store,
   64 hex characters (generate one with ``php -r 'echo bin2hex(random_bytes(32));'``).
   Set it as environment variable ``AGENDAV_SESSION_ENCRYPTION_KEY``.

   Optional: when empty (the default), the AgenDAV generates a key and
   stores it in ``var/session.key``. Set it in containers without a persistent
   var volume, or when several servers share the sessions.
   Every change of the key invalidates all existing sessions.

.. confval:: log.level

   Level of logging. Can be one from DEBUG, INFO, WARNING, ERROR.

   Server errors are logged at level ERROR, client errors (like 404 or a
   missing CSRF token) at level DEBUG. Each logged error gets a short error ID,
   which the error page shows to the user. Search the log for it, for
   example ``grep b7c16b98 var/log/*.log``. Set it as environment variable
   ``AGENDAV_LOG_LEVEL``. Default setting::

    'log.level' => 'INFO',

.. confval:: log.trace

   Write the stack trace of errors to the log. Turn it off to keep the log
   small, for example with log level DEBUG in production. Default setting::

    'log.trace' => true,

.. confval:: log.file

   Target of the log. Set it as environment variable ``AGENDAV_LOG_FILE``.
   The string accepts a placeholder ``{date}`` in the file name which is
   replaced with the current date. Old files are deleted, see
   :confval:`log.retention_days`.

   ================================ ==========================================
   Value                            Result
   ================================ ==========================================
   ``var/log/agendav-{date}.log``   One file per day in ``var/log`` (default)
   ``/var/log/agendav/{date}.log``  One file per day in another directory
   ``/var/log/agendav.log``         One file, for example rotated by logrotate
   ``php://stdout``                 Standard output, for containers (default
                                    in the Docker image)
   empty string                     No logs at all
   ================================ ==========================================

   An empty environment variable (``AGENDAV_LOG_FILE=``) disables the logs as
   well. Errors of PHP itself still end up in the log of the web server.

   Make sure the user that runs your web server has write permission on the
   file and its directory.

.. confval:: log.retention_days

   The log may contain personal data like user names and IP addresses,
   or it may grow very large on a busy server, so you should only keep
   these files for a limited time. AgenDAV provides a simple logrotation
   for this, and keeps the log files of the last N days with log entries
   and deletes older ones, if the log file name contains the ``{date}``
   placeholder. Days without log entries have no file and are not counted.
   Set it as environment variable ``AGENDAV_LOG_RETENTION_DAYS``. Default setting::

    'log.retention_days' => 7,

   Old files are deleted when the first entry of a new day is written. On an
   low traffic instance this means that old files may stay on disc until then.

   Without the ``{date}`` placeholder (log written to one file or ``php://stdout``)
   nothing is deleted. Use a tool like logrotate or the log retention of your
   container platform instead.
   Example for ``/var/log/agendav.log`` in ``/etc/logrotate.d/agendav``::

    /var/log/agendav.log {
        daily
        rotate 7
        missingok
        notifempty
        copytruncate
    }

.. confval:: debug

   Shows the error details (class, message, file and line) on error pages.
   Enabled in the development environment (``AGENDAV_ENVIRONMENT=dev``),
   disabled otherwise. Never enable it on a public server, see
   :ref:`development_environment`.

.. confval:: http.debug

   Writes every request to the CalDAV server and its response, including
   the bodies, to :confval:`log.file` (lines marked with ``http:``). For
   debugging CalDAV problems only: the log grows fast and contains the
   calendar data of all users. Enabled in the development environment,
   disabled otherwise.

.. confval:: caldav.baseurl

   Base CalDAV URL used to build all CalDAV URLs. Set it as
   environment variable ``AGENDAV_CALDAV_BASEURL``.

   If you want to pass the username you enter on login into AgenDAV,
   then add a '%u' placeholder to your baseurl. It will be replaced dynamically.

   Examples::

    # SabreDAV
    AGENDAV_CALDAV_BASEURL=https://caldav.server/cal.php

    # DAViCal
    AGENDAV_CALDAV_BASEURL=https://caldav.server/caldav.php

    # Radicale
    AGENDAV_CALDAV_BASEURL=https://caldav.server/%u

    # A local Baikal host
    AGENDAV_CALDAV_BASEURL=http://localhost:81/dav.php

   .. note::
      If you are configuring AgenDAV to connect to a CalDAV server using HTTPS,
      certificate validation will be performed. Both CA and hostname will be verified. If you are
      having trouble with your certificate, make sure you have your CA recognized by your system.

.. confval:: caldav.authmethod

   The HTTP authentication method your CalDAV server requires, ``basic``
   (default) or ``digest``. Set it as environment variable
   ``AGENDAV_CALDAV_AUTHMETHOD``. Example::

    AGENDAV_CALDAV_AUTHMETHOD=digest

.. confval:: caldav.baseurl.public

   The base URL of the CalDAV server shown to users in the calendar dialog.
   It's not used for internal connections. Leave it empty (the default) to show
   no CalDAV URLs.

   Do not add a trailing slash. The calendar path sent by the CalDAV server
   (for example ``/dav.php/calendars/user/default/``) is added to it.

   Set it as environment variable ``AGENDAV_CALDAV_BASEURL_PUBLIC``. Example::

    AGENDAV_CALDAV_BASEURL_PUBLIC=https://public.caldav.tld

.. confval:: caldav.connect.timeout

   Timeout in seconds for connections to the CalDAV server and to subscribed calendar feeds.
   Defaults to 10. A value of 0 means to wait indefinitely.

   Example::

    // Timeout after 5 seconds if connection to the CalDAV server is not ready
    $app['caldav.connect.timeout'] = 5;

.. confval:: caldav.response.timeout

   Timeout in seconds for a whole request to the CalDAV server or to a subscribed calendar feed,
   including the response. Defaults to 30. A value of 0 means to wait indefinitely.

   Example::

    // Timeout after 10 seconds if server hasn't answered
    $app['caldav.response.timeout'] = 10;

.. confval:: caldav.certificate.verify

   Whether to verify the SSL certificate using available CA bundles. Defaults to yes, which is
   recommended of course. May be disabled if the CalDAV server is using a self-signed
   certificate etc.

   Example::

    # Do not verify SSL certificate, it is self signed
    AGENDAV_CALDAV_CERTIFICATE_VERIFY=0

.. confval:: principal.email.attribute

   WebDAV property of a principal (user) holding its email address. Defaults
   to ``{DAV:}email``. Change it if your CalDAV server stores the email in a
   different property.

.. confval:: calendar.sharing

   .. deprecated::

      This feature is only known to work with DAViCal. On all other CalDAV
      servers (Nextcloud, Baikal, Radicale, etc.) use server-side delegation
      instead - see :ref:`delegations`.

   Enables AgenDAV-managed WebDAV ACL sharing between users. Requires full
   WebDAV ACL support on the CalDAV server.

.. confval:: calendar.subscriptions

   Allows users to subscribe to external iCal feeds. Disabled by default
   because it causes the server to fetch arbitrary external URLs on behalf
   of users. Set to ``true`` to enable the subscriptions box in the sidebar.

.. confval:: calendar.export

   Allows users to download a calendar as ``.ics`` file, see
   :ref:`importexport`. Enabled by default. One export loads all events of
   the calendar from the CalDAV server in one request, similar to the first
   sync of a CalDAV client like Thunderbird or DAVx5.
   Set to ``false`` to remove the export feature from the Import/Export tab.

.. confval:: calendar.import

   Allows users to upload an ``.ics`` file into a calendar, see
   :ref:`importexport`. Enabled by default. Each event of the file is saved
   with one request to the CalDAV server. The file is never stored on the filesystem,
   it is parsed in the browser and sent to the server in one request.
   Set to ``false`` to remove the import feature from the Import/Export tab.

.. confval:: calendar.import.max_size

   Largest ``.ics`` file for the import, in bytes. Default: ``2097152``
   (2 MB). Larger files are rejected before they are read. Note: The file is
   sent as request body, so a value above the PHP setting
   ``post_max_size`` (default 8 MB) needs a larger ``post_max_size`` too.

.. confval:: calendar.import.max_events

   Number of maximum events in one ``.ics`` file for the import. Default: ``1000``.
   A recurring event with its changed repetitions counts as one event.

.. confval:: calendar.sharing.permissions

   .. deprecated::

      Only relevant when ``calendar.sharing`` is enabled. See deprecation
      note on that setting.

   Configures ACL permissions for calendar sharing. The default values will
   work with DAViCal.

.. confval:: calendar.event_color_format

   Format used to write the ``COLOR`` property of events. ``hex`` (default)
   writes ``#rrggbb``. ``css3`` writes the closest CSS3 color name, as
   defined by RFC 7986, for clients that only read color names (e.g. DAVx5,
   and Etar through it). The color is converted when an event is saved
   from the event form. Moving or resizing an event keeps its stored color.
   Calendar colors are always written as hex: their property
   (``calendar-color``) has no standard format, and clients expect hex.

.. confval:: calendar.start_hidden

   Hides all calendars when the page loads, so no events are fetched until
   the user enables a calendar in the sidebar. Useful for accounts with many
   calendars, to reduce the load on the CalDAV server. Disabled by default.

.. confval:: calendar.read_only

   Makes the whole instance read-only for every session, regardless of the
   login method: disables creating, editing and deleting events and
   calendars, and hides the preferences page. Useful for a team calendar
   where users can see their own calendars but not change them. See
   :ref:`kiosk`.

.. confval:: calendar.kiosk_mode

   Kiosk mode for an unattended wall screen: hides the navbar, the sidebar
   and the calendar controls, disables clicks on events and reloads the
   page every night shortly after midnight. Always enables
   :confval:`calendar.read_only` automatically. See :ref:`kiosk` for the
   recommended setup.

.. confval:: calendar.colors

   List of colors offered when creating or editing a calendar or an event,
   as hex codes. The first color is the default for new calendars. The list
   replaces the default palette. Example::

    'calendar.colors' => ['#00bfff', '#3cb371', '#ff6347', '#ffd700'],

.. confval:: autologin.username

   Username for the automatic login, set it as environment variable
   ``AGENDAV_AUTOLOGIN_USERNAME``. Together with
   :confval:`autologin.password`, AgenDAV logs in this account without
   showing the login page, and hides the logout button. Leave both empty
   to disable the autologin feature. Use a dedicated, low-privilege CalDAV account.

.. confval:: autologin.password

   Password for :confval:`autologin.username`, set it as environment variable
   ``AGENDAV_AUTOLOGIN_PASSWORD``.

.. confval:: auth.methods

   List of additional login methods, as class names implementing
   ``AgenDAV\Authentication\AuthenticationMethodInterface``. Empty by
   default, which means only the login form. Add HTTP Basic authentication,
   for example for scripts using the API::

    'auth.methods' => [\AgenDAV\Authentication\HttpBasic::class],

.. confval:: languages

   Languages users can choose in their preferences, as code and name.
   Defaults to all shipped languages. The list replaces the default, so set
   it to offer fewer languages. Example::

    'languages' => [
        'de_DE' => 'Deutsch (Deutschland)',
        'en' => 'English',
    ],

.. confval:: defaults.timezone

   Timezone to be used by default.

   Make sure you use a valid timezone from http://php.net/timezones

.. confval:: defaults.language

   Default language to be used on AgenDAV interface.

   Have a look at directory ``resources/private/lang/`` for a list of available languages.

.. confval:: defaults.time_format

   Preferred time format: 12 hours (e.g. 3pm / 2:30am) or 24 hours
   (e.g. 15:00 / 2:30).

   Set this option using a **string** (``'12'`` or ``'24'``).

.. confval:: defaults.date_format

   Default date format.

   Available options are:

   * ``ymd``: e.g. 2011/10/22
   * ``dmy``: e.g. 22/10/2011
   * ``mdy``: e.g. 10/22/2011

.. confval:: defaults.weekstart

   Which day should be considered the default first day of week.

   0 means Sunday, 1 means Monday

   Specify it as a number.

.. confval:: defaults.show_week_nb

   Whether or not to show week numbers in views by default

   Specify it as a boolean ("true" or "false").

.. confval:: defaults.show_now_indicator

   Whether or not to show a marker indicating current time

   Specify it as a boolean ("true" or "false").

.. confval:: defaults.list_days

   Default number of days covered by the "list" (agenda) view. Allowed values: 7, 14 or 31

   Specify it as an integer.

.. confval:: defaults.default_view

   Default calendar view when accessing AgenDAV. Allowed values: month, week, day and list

   Specify it as a string.

.. confval:: defaults.color_scheme

   Default color scheme. Users may change it in their preferences. Allowed
   values: light, dark and auto (follows the color scheme of the operating
   system)

   Specify it as a string.

.. confval:: logout.redirection

   When logging out from AgenDAV, the URL the user will be redirected to.

   Can be left empty to redirect user to login page again.


Sessions
--------

AgenDAV uses `php.ini session settings <http://php.net/session.configuration>`_. You can override
most of them inside `settings.php` by using the `session.storage.options`. Only set the keys
you want to change, the other defaults from `default.settings.php` are kept.

The following example makes sessions expire after 20 minutes of closing your browser in a low
traffic instance::

    'session.storage.options' => [
        // Every request has 10% chance of triggering session GC
        'gc_probability' => 1,
        'gc_divisor' => 10,
        'gc_maxlifetime' => 1200,
    ],

.. confval:: session.storage.options

   Options of the PHP session, see above. Defaults set by AgenDAV:

   - ``name``: ``agendav_sess``, name of the session cookie
   - ``cookie_lifetime``: ``0``, the cookie is deleted when the browser closes
   - ``cookie_httponly``: ``true``, JavaScript cannot read the cookie
   - ``cookie_secure``: ``true``, the cookie is only sent over HTTPS (``false``
     in the development environment). Set it to ``false`` only if AgenDAV is
     intentionally served over plain HTTP, otherwise the login does not work
     over HTTP
   - ``cookie_samesite``: ``Lax``, blocks cross-site form submissions
   - ``use_strict_mode``: ``1``, refuses session IDs the server did not create

.. confval:: session.handler

   Where sessions are stored: ``pdo`` (default) stores them in the database,
   ``native`` uses the PHP file sessions. Use ``native`` on hosts where the
   MariaDB function ``GET_LOCK()`` is not available. See "Sessions" in
   :doc:`installation` for the downsides of ``native`` and the session
   locking on SQLite.

Cache
-----

.. confval:: orm.cache

   Cache of the database layer (Doctrine ORM metadata and queries).
   ``filesystem`` (default) writes to ``var/cache/``, ``redis`` uses the Redis
   server at :confval:`orm.cache.redis.dsn`.

.. confval:: orm.cache.redis.dsn

   Connection to the Redis server, used when :confval:`orm.cache` is
   ``redis``. Default: ``redis://localhost:6379``.
