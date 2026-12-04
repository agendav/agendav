.. _configuration:

Configuration
=============

AgenDAV is configured in two places:

- ``config/settings.php`` holds the general settings of your organisation.
  It is the same on all servers, so commit it to your own repository.
- Environment variables hold everything that differs between servers (for
  example live, test and local development) and all secrets: the CSRF secret,
  the database credentials, the CalDAV URLs and the autologin credentials.
  Never commit them.

Set the environment variables in your web server or Docker configuration, or
in a ``.env`` file in the AgenDAV root directory. Variables set by the web
server or Docker take precedence over ``.env``. The ``.env`` file is not read
at all when the environment variable ``APP_ENV`` is set.

The quickest way to get started is to copy the provided templates::

  $ cp .env.template .env
  $ cp config/settings.template.php config/settings.php

You only need to set ``AGENDAV_CSRF_SECRET``, the ``AGENDAV_DB_*`` values and
``AGENDAV_CALDAV_BASEURL`` to get a working installation.

``settings.php`` is a PHP file, so it can read your own environment variables
as well, for example to enable a feature on the test server only::

    'calendar.sharing' => getenv('APP_SHARING') === 'true',

The environment variables map to these settings:

- ``AGENDAV_ENVIRONMENT`` - ``prod`` (default) or ``dev``, see
  :ref:`development_environment`
- ``AGENDAV_CSRF_SECRET`` - :confval:`csrf.secret`
- ``AGENDAV_DB_DRIVER``, ``AGENDAV_DB_HOST``, ``AGENDAV_DB_NAME``,
  ``AGENDAV_DB_USER``, ``AGENDAV_DB_PASSWORD``, ``AGENDAV_DB_CHARSET``,
  ``AGENDAV_DB_PATH`` - :confval:`db.options`
- ``AGENDAV_CALDAV_BASEURL`` - :confval:`caldav.baseurl`
- ``AGENDAV_CALDAV_BASEURL_PUBLIC`` - :confval:`caldav.baseurl.public`
- ``AGENDAV_AUTOLOGIN_USERNAME``, ``AGENDAV_AUTOLOGIN_PASSWORD`` -
  :confval:`autologin.username`, :confval:`autologin.password`

Values set in ``settings.php`` win over the environment variables, so do not
set these settings there.

All available settings with full documentation are listed in
``default.settings.php``. Do not modify ``default.settings.php`` - it is
overwritten on upgrades.

``settings.php`` is merged over the defaults. Nested settings with named keys
(like ``session.storage.options``) are merged key by key, so you only need the
keys you change. Lists (like ``proxies`` or ``calendar.colors``) are replaced
as a whole.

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

.. confval:: log.level

   Level of logging. Can be one from DEBUG, INFO, WARNING, ERROR.

   Server errors are logged at level ERROR, client errors (like 404 or a
   missing CSRF token) at level DEBUG. Each logged error gets a short error
   ID, which the error page shows to the user. Search the log for it, for
   example ``grep b7c16b98 var/log/*.log``. Default setting::

    'log.level' => 'INFO',

.. confval:: log.trace

   Write the stack trace of errors to the log. Turn it off to keep the log
   small, for example with log level DEBUG in production. Default setting::

    'log.trace' => true,

.. confval:: log.path

   Directory where log files are created. Add a trailing slash. Example::

    'log.path' => '/var/log/agendav/',

   Make sure the user that runs your web server has write permission on that
   directory.

.. confval:: log.file

   Full path to the log file. When left empty (the default), AgenDAV generates
   a dated file inside ``log.path`` (e.g. ``2024-01-15.log``).

   Set to ``php://stdout`` to write logs to standard output instead of a file,
   which is the recommended approach for container and Docker deployments::

    'log.file' => 'php://stdout',

   When set to a file path, make sure the web server user has write permission
   on that file.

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

   You have to specify which HTTP authentication method does your CalDAV server
   require. Both basic and digest authentication methods are supported.

   Example::

    // SabreDAV
    $app['caldav.authmethod'] = 'digest';

    // DAViCal
    $app['caldav.authmethod'] = 'basic';

.. confval:: caldav.publicurls

   Whether to show CalDAV URL links or not in the edit dialog

   .. seealso:: :confval:`caldav.baseurl.public`

.. confval:: caldav.baseurl.public

   The base URL that will be shown to users if :confval:`caldav.publicurls` is
   enabled. It's not used for internal connections.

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
   recommended, but can be disabled if the CalDAV server is using a self-signed certificate or a
   certificate issued by a non-trusted CA.

   Example::

    // Do not verify SSL certificate, it is self signed
    $app['caldav.certificate.verify'] = false;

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
   and Etar through it).

.. confval:: calendar.start_hidden

   Hides all calendars when the page loads, so no events are fetched until
   the user enables a calendar in the sidebar. Useful for accounts with many
   calendars, to reduce the load on the CalDAV server. Disabled by default.

.. confval:: calendar.read_only

   Makes the whole instance read-only for every session, regardless of the
   login method: disables creating, editing and deleting events and
   calendars, and hides the preferences page. Useful for a team calendar
   where users can see their own calendars but not change them.

.. confval:: calendar.kiosk_mode

   Kiosk mode for an unattended wall screen: hides the navbar, the sidebar
   and the calendar controls, disables clicks on events and reloads the
   page every night shortly after midnight. Always enables
   :confval:`calendar.read_only` automatically.

   Recommended setup: a dedicated AgenDAV instance with
   :confval:`autologin.username` and :confval:`autologin.password`, using
   a low-privilege CalDAV account that only has read access to the calendars to show,
   since all calendars of this account are shown. Set the default view and other
   preferences with the ``defaults.*`` settings, e.g.
   :confval:`defaults.default_view`.
   Fullscreen view is handled by the browser, e.g. ``chromium --kiosk``.

.. confval:: autologin.username

   Username for the automatic login, set it as environment variable
   ``AGENDAV_AUTOLOGIN_USERNAME``. Together with
   :confval:`autologin.password`, AgenDAV logs in this account without
   showing the login page, and hides the logout button. Leave both empty
   to disable the autologin feature. Use a dedicated, low-privilege CalDAV account.

.. confval:: autologin.password

   Password for :confval:`autologin.username`, set it as environment variable
   ``AGENDAV_AUTOLOGIN_PASSWORD``.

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
