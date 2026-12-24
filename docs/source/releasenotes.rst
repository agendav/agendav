.. _releasenotes:

Release notes
=============

.. _v4.0.0:

4.0.0 (2026-12-21)
------------------

- FEATURE !! Replace FullCalendar with vkurko/calendar component, build the calendar page with Svelte 5 and Vite (#339, #398)

  - Breaking: Build the frontend with Node 20.19+ now (``npm run build``)
  - Breaking: Removed setting ``fullcalendar.languages``, available languages are set in ``languages`` already

- FEATURE !! Replace jQuery, Moment.js and Dust.js templates (#339)

  - Breaking: Port any custom frontend scripts to the new layout

- FEATURE !! Replace Bootstrap with Blades CSS on all pages (#398)

  - Breaking: Port any custom frontend styles to the new layout

- FEATURE !! Merge all default settings into ``config/default.settings.php`` (#350)

  - Breaking: Move any custom changes from ``prod.php``, ``dev.php`` and ``languages.php`` into ``config/settings.php``,
    and remove these files afterwards

- FEATURE !! Revise settings for containers

  - Breaking: Removed ``log.path``, set ``log.file`` instead, e.g. ``'log.file' => '/var/log/agendav/agendav-{date}.log'``
  - Breaking: The HTTP debug log is written to ``log.file`` with the channel "http" instead of an extra file,
    change any watchers for this log file
  - Breaking: Removed ``caldav.publicurls``, set ``caldav.baseurl.public`` instead, or leave it empty to disable

- FEATURE Read secrets and server values from environment

  - Advised: Move any secrets or per-server values into environment variables and only leave general settings
    in the ``config/settings.php`` file - see ``.env.template`` for all available settings

- FEATURE Streamline internal API endpoint naming and accept JSON in all endpoints
- FEATURE Brush up the logo (#397)
- FEATURE Brush up login page
- FEATURE Group preferences
- FEATURE Reformat nav and sidebar and add a toggle
- FEATURE Keep error messages until closed
- FEATURE Show an error ID on error pages
- FEATURE Upgrade error page
- FEATURE Catch slow ICS feed connections
- FEATURE Show event preview as a card
- FEATURE Swipe through the calendar views on phones
- FEATURE Add quick-create form to calendar (#352)
- FEATURE Validate ICS URLs (#393)
- FEATURE Add ICS export for calendars and single events (#16, #354)
- FEATURE Add import for ICS files (#16, #355)
- FEATURE Show clickable links in event descriptions and locations (#257)
- FEATURE Make AgenDAV installable as web app
- FEATURE Add support to write event colors as CSS3 names (#328) - Thanks to @ghsioux
- FEATURE Use CSS3 colors for the default palette (#328)
- FEATURE Add simple log rotation (#403)
- FEATURE Add Docker image for production (#401, #356)
- FEATURE Docs: Document all settings
- FEATURE Docs: Explain docker structure
- BUGFIX Prepare var and config dir in docker image (#382) - Thanks to @ddoyaguez
- BUGFIX Keep the last repetition of all-day events east of UTC (#394)
- BUGFIX Keep duplicated all-day events consistent (#395)
- BUGFIX Clean up debug mode settings
- BUGFIX Decouple session.key storage from log.path
- BUGFIX Import recurring events from Outlook ICS export (#404)

.. _v3.4.1:

3.4.1 (2026-12-20)
------------------

- BUGFIX Disable session locking on SQLite (#405)
- BUGFIX Log unhandled server errors again
- BUGFIX Fetch events only by their exact UID
- TASK Add Dependabot configuration
- TASK Update Slim framework & dependencies to the latest security release

.. _v3.4.0:

3.4.0 (2026-11-22)
-------------------

- FEATURE Add dark mode with light/dark/auto color scheme preference (#325)
- FEATURE Show event STATUS (cancelled, tentative, and confirmed events) (#59)
- FEATURE Add option calendar.start_hidden to hide all calendars on page load (#258, #316)
- FEATURE Add optional automatic login (#373) - Thanks to @tetzlav
- FEATURE Add read-only mode option calendar.read_only (#373) - Thanks to @tetzlav
- FEATURE Add kiosk mode option calendar.kiosk_mode for unattended wall screens (#373)
- FEATURE Sort calendar list by server order - Thanks to @tetzlav
- FEATURE Add quickstart guide to the documentation
- BUGFIX Handle zero-duration events with same start and end (#381)
- BUGFIX Accept CSS3 color names in event and calendar colors (#328) - Thanks to @ghsioux
- BUGFIX Fix login failure on databases upgraded from AgenDAV 2.x (#387) - Thanks to @ghsioux
- BUGFIX Add PostgreSQL extension to Docker images (#384) - Thanks to @ddoyaguez
- BUGFIX Switch to day view when clicking a day in the week view

.. _v3.3.1:

3.3.1 (2026-07-02)
-------------------

- BUGFIX Remove dead Transifex translations, document manual translation process (#370)
- BUGFIX Add missing french translations (#369) - Thanks to @adri-M
- BUGFIX Skip blocked proxied calendars (#368)
- BUGFIX Skip blocked calendar events (#368)
- BUGFIX Show warning icon on unreadable delegated calendars (#368) - Thanks to @adri-M
- BUGFIX Strip redundant RRULE in recurring events (#367)
- BUGFIX Replace empty-body probe in digest authentication (#191, #364)
- BUGFIX Change cursor on all action links

.. _v3.3.0:

3.3.0 (2026-06-29)
-------------------

- FEATURE Display delegated / proxied calendars (#40) - Thanks to @tomabrafix
- FEATURE Handle read-only calendars - hide action buttons and prevent writes
- FEATURE Add DD.MM.YYYY date format option (#349)
- FEATURE Add cache:clear and cache:purge CLI commands
- FEATURE Replace preference action buttons
- FEATURE Replace ext-sodium with ext-openssl for password encryption (#345)
- FEATURE Show distinct error when CalDAV server URL is not a CalDAV endpoint
- FEATURE Replace inline JS config with JSON to satisfy strict CSP policies (#358)
- FEATURE Drop calendar-access requirement in authentication
- BUGFIX Fix SSO/reverse-proxy setups broken by separate jssettings.js request - Thanks to @madtibo

.. _v3.2.0:

3.2.0 (2026-06-09)
-------------------

- FEATURE Add duplicate event action
- FEATURE Add automatic calendar refresh every 5 minutes
- FEATURE Add preference to hide weekends and working hours
- FEATURE Add default reminder preference for new events
- FEATURE Show full event title on hover
- FEATURE Use English as fallback language
- FEATURE Provide default settings template file
- FEATURE Replace static frontend library copies with NPM packages
- FEATURE Bump frontend dependencies (bootstrap, jquery, fullcalendar, moment)
- FEATURE Consolidate public asset directories under single symlink
- BUGFIX Remove duplicate sess_lifetime database migration

.. _v3.1.1:

3.1.1 (2026-06-05)
-------------------

- BUGFIX Fix middleware language order, using the users language preference (#340)
- BUGFIX Fix missing sess_lifetime column in sessions table (#308)
- BUGFIX Fix repetitions and keep removed events removed (#261)

.. _v3.1.0:

3.1.0 (2026-06-04)
-------------------

- FEATURE iCalendar URL subscription support (fixes #156)
- FEATURE Allow to enable/disable iCal subscriptions per instance
- FEATURE Add RFC 7986 color support for VEVENT objects
- FEATURE Add Chinese (zh_CN) language
- FEATURE Add stdout logging support (configurable in settings)
- FEATURE Add Code Style Fixers
- BUGFIX Events do not load in week view (#303)
- BUGFIX Escape event title in modal to prevent XSS
- BUGFIX Do not leak user data to ICS subscription target

.. _v3.0.0:

3.0.0 (2026-06-02)
-------------------

- FEATURE !! Drop support for PHP < 8.5; PHP 8.5 is now the minimum and only supported runtime

  - Breaking: Upgrade to PHP 8.5

- FEATURE !! Replace Silex 2 with Slim 4 + PHP-DI 7
- FEATURE !! Flatten project structure and remove redundant web dir

  - Breaking: Change web server document root from ``web/public/`` to ``public/``
  - Breaking: Move ``web/config/settings.php`` to ``config/settings.php``
  - Breaking: Clear the ``var/`` directory

- FEATURE !! Move binary ``agendavcli`` to ``bin/cli``

  - Breaking: Change CLI command from ``agendavcli`` to ``bin/agendavcli``

- FEATURE !! Upgrade Symfony and ORM components

  - Breaking: Run database migrations ``bin/agendavcli migrations:migrate``
  - Breaking: Dropped support for ``url`` shorthand config in ``db.options``,
    replace with explicit ``driver``, ``host``, ``dbname``, ``user``, ``password`` keys (see example in ``default.settings.php``)

- FEATURE Modernize test framework PHPUnit 5 → 9.6
- FEATURE Drop the ``mcrypt`` Ansible/php.ini references (extension removed since PHP 7.2)
- FEATURE Drop PHP versions in CI, remove Travis
- FEATURE Add docker stack for local development
- TASK Drop vagrant stack for local development
- FEATURE Move path options from prod.php to default.settings.php
- FEATURE Render unknown routes as a proper 404 instead of a 500 error page
- TASK Update upgrade & installation docs

.. _v2.6.0:

2.6.0 (2022-11-10)
-------------------

* FEATURE Docs: Replace outdated badge links
* FEATURE Composer: Bump versions & version ranges
* FEATURE Replace deprecated license identifier
* FEATURE !! Drop support for PHP < 7.2

.. _v2.5.0:

2.5.0 (2022-09-06)
-------------------

* FEATURE Pass username to CalDAV baseurl (#254)
* FEATURE Add minimal GitHub CI workflow to easen compatibility tests
* FEATURE Pin base PHP version in .php-version
* FEATURE Docs: Add docker image hint
* FEATURE Composer: Update all dependency packages
* BUGFIX Send expected Content-Type application/xml in WebDAV ACL (#252)
* BUGFIX Restore vagrant test box

.. _v2.4.0:

2.4.0 (2021-04-28)
-------------------

* FEATURE Allow login with HTTP Authorization header
* FEATURE Add a lang attribute on the html tag
* FEATURE Stop using bower, use npm instead
* FEATURE️Update Symfony components
* FEATURE Upgrade to jQuery 3.3.1 and Fullcalendar 3.8.0
* FEATURE Docs: Explain maintenance mode

.. _v2.3.0:

2.3.0 (2021-04-27)
-------------------

* FEATURE Flag session cookies with HttpOnly by default (#215)
* FEATURE Make README more verbose and welcome contributions
* FEATURE Enable estonian calendar translation (#220)
* TASK Upgrade Symfony components to 2.8.28
* BUGFIX Make vagrant test box startable again (#278)

.. _v2.2.1:

2.2.1 (2021-04-26)
-------------------

* Update display dates timezone table (#272)

.. _v2.2.0:

2.2.0 (2017-05-23)
-------------------

* PHP 5.6 or greater is required.
* Silex 2.0 is now being used, so any modifications prepared for AgenDAV 2.1.x (which was based
  on Silex 1.x) will probably be broken.

.. _v2.0.0:

2.0.0 (2016-11-19)
------------------------

Relevant release notes from all 2.0.0 release candidates and betas:

* Note that AgenDAV now requires PHP 5.5.9 or greater.
* AgenDAV needs `Composer <http://getcomposer.org>`_. If you are using the
  tarball from the website you don't have to worry at all. Otherwise, you'll
  have to install it and fetch AgenDAV dependencies. You'll find instructions on
  :ref:`download_dependencies`.
* AgenDAV now uses a single ``settings.php`` file. Details on this file are provided on
  :ref:`configuration`.
* Deep database changes are required. Instructions are provided on :ref:`dbupgrade`
* If you want to upgrade from AgenDAV 1.2.6.2 and you use calendar sharing, note that running an SQL
  statement is required to complete the upgrade.  More details can be found in the
  :doc:`admin/upgrading` section.
* Read the `CHANGELOG
  <https://github.com/adobo/agendav/blob/develop/CHANGELOG.md>`_ for a detailed list of changes.

.. _v2.0.0-rc2:

2.0.0-rc2 (2016-11-05)
------------------------

* This release includes updated translations. They were missing on rc1

.. _v2.0.0-rc1:

2.0.0-rc1 (2016-11-05)
------------------------

* This release candidate handles shared calendars again. If you want to upgrade from AgenDAV 1.2.6.2 and
  you use calendar sharing, note that running an SQL statement is required to complete the upgrade.
  More details can be found in the :doc:`admin/upgrading` section.
* Read the `CHANGELOG
  <https://github.com/adobo/agendav/blob/develop/CHANGELOG.md>`_ for a detailed list of changes.

.. _v2.0.0-beta2:

2.0.0-beta2 (2016-04-20)
------------------------

* Note that AgenDAV now requires PHP 5.5.0 or greater.
* **This beta release cannot handle shared calendars yet**, and your existing shares will
  be removed from the database. Please, make sure you are not upgrading a production
  environment which uses calendar sharing.
* Read the `CHANGELOG
  <https://github.com/adobo/agendav/blob/develop/CHANGELOG.md>`_ for a detailed list of changes.

.. _v2.0.0-beta1:

2.0.0-beta1 (2015-08-26)
------------------------

* AgenDAV needs `Composer <http://getcomposer.org>`_. If you are using the
  tarball from the website you don't have to worry at all. Otherwise, you'll
  have to install it and fetch AgenDAV dependencies. You'll find instructions on
  :ref:`download_dependencies`.
* AgenDAV now uses a single ``settings.php`` file. Details on this file are provided on
  :ref:`configuration`.
* Deep database changes are required. Instructions are provided on :ref:`dbupgrade`
* **This beta release cannot handle shared calendars**, and your existing shares will
  be removed from the database. Please, make sure you are not upgrading a production
  environment which uses calendar sharing.
* Read the `CHANGELOG
  <https://github.com/adobo/agendav/blob/develop/CHANGELOG.md>`_ for a detailed list of changes.

.. _v1.2.6.2:

1.2.6.1 and 1.2.6.2 (2012-10-15)
--------------------------------

This release just fixes a problem with some timezones which have three
components, such as America/Argentina/Cordoba. AgenDAV 1.2.6 refused to parse calendars
that contained events with those kind of timezones.

.. _v1.2.6:


1.2.6 (2012-09-03)
------------------

* This release requires neither configuration changes nor DB schema updates.
* Reminders feature has been added. Reminders will be attached to events, but this version of AgenDAV is not capable of showing popups for them yet. Other CalDAV clients, such as smartphones and desktop applications, will understand them.
* A new ``log_create_permissions`` option has been added to ``advanced.php`` configuration file. Default is ``0640``

.. _v1.2.5.1:

1.2.5.1 (2012-06-11)
--------------------

.. note::

   This version has a bug that will make :ref:`dbupgrade` to fail if you
   have AgenDAV configured to use a language other than English. Please, set
   :confval:`default_language` to ``en`` before running ``agendav
   dbupdate``

* This release fixes some invalid SQL queries included in the database update process


.. _v1.2.5:

1.2.5 (2012-06-07)
------------------

* DB schema needs to be updated, but a new database upgrade process is now available. No more ``*.sql`` files, just read :ref:`dbupgrade` section.

* This release requires PHP cURL support. Make sure your PHP installation
  has the cURL module enabled

* Now you can share a calendar in read-only mode. You're advised to create a
  new ``caldav.php`` configuration file using the provided template

* Date and time format options have been moved inside ``config.php``. Prior
  to this release they were set inside lang files, which didn't make much
  sense. Have a look at new options :confval:`format_full_date`,
  :confval:`format_column_month`, :confval:`format_column_week`,
  :confval:`format_column_day`, :confval:`format_column_table`,
  :confval:`format_title_month`, :confval:`format_title_week`,
  :confval:`format_title_day` and :confval:`format_title_table`

* Translations are now managed using `Transifex <https://www.transifex.net/projects/p/agendav/>`_. Note that default language has been renamed from ``en_US`` to ``en``, as I think it's a neutral English

.. _v1.2.4:

1.2.4 (2012-01-16)
------------------

This release requires no database changes. Contains a fix for localization
support for IE7, and lots of aesthetical changes, besides upgraded libraries
(jQuery 1.7.1, qTip2 and iCalcreator). Session cookies are now smaller and
contain only session identifiers.

* You have to create a new ``caldav.php`` config file using the provided template (``caldav.php.template``) because :confval:`caldav_url` has been split into two new configuration parameters. Some CalDAV servers use different URLs for principals and calendar collections/resources, and the previous model didn't work with them:

 * :confval:`caldav_principal_url` will be used to generate principal URLs
 * :confval:`caldav_calendar_url` will be used to generate calendar and resource URLs

* A new :confval:`enable_calendar_sharing` setting has been added to ``caldav.php`` to disable calendar sharing for those servers that don't support WebDAV ACLs

* ``advanced.php`` configuration file has been updated, make sure you don't overwrite your own changes.

* Note that required PHP version is 5.3.0 and not 5.2, there was an error on the requisites list.

* A setup test script has been included to check if your system meets some basic requisites. Follow the :doc:`admin/troubleshooting` section for more details.

.. _v1.2.3:

1.2.3 (2011-11-08)
------------------

This release fixes some bugs with am/pm indicators under some circumstances,
editing recurring events, include_path problems and other bugs.

It also introduces dynamic text color calculation and new default calendar
colors, so it's recommended to remove the following settings from
``config.php``:

* :confval:`default_calendar_color`: now the first color from :confval:`calendar_colors` is used
* :confval:`additional_calendar_colors`: this option has been replaced by :confval:`calendar_colors`

Copy :confval:`calendar_colors` definition from ``config.php.template`` to your ``config.php``

This release requires no database upgrades.

.. _v1.2.2:

1.2.2 (2011-10-25)
------------------

This release fixes important issues with recurrent events. It also fixes
the am/pm indicator on times.

It requires no database upgrades.

.. _v1.2.1:

1.2.1 (2011-10-24)
------------------

This release mainly fixes issues with timezone differences and Daylight Save
Time problems.

Also updates iCalcreator library to latest version (2.10.15) and qTip2.

It requires no database upgrades.


.. _v1.2:

1.2 (2011-10-17)
----------------

* DB schema needs to be altered. UTF8 wasn't being used by default, and
  sessions table wasn't using InnoDB. Apply the changes on
  ``sql/changes/1.1.1_to_1.2.mysql``, which are the following::

        ALTER DATABASE agendav CHARACTER SET utf8 COLLATE utf8_general_ci;
        ALTER TABLE sessions CONVERT TO CHARACTER SET utf8;
        ALTER TABLE sessions ENGINE InnoDB;
        ALTER TABLE shared CONVERT TO CHARACTER SET utf8;

* Main configuration file (``config.php``) has been completely **rewritten**
  to make it easier to write. Please, use the provided ``config.php.template``
  as the base for a new ``config.php``

* Interface translation and timezone configuration is now possible in
  AgenDAV. Please, make sure you set correct values on ``config.php``

* AgenDAV has lots of corrections and fixes. See the ``CHANGELOG``

.. _v1.1.1:

1.1.1 (2011-09-24)
------------------

* Fix DB schema. Wasn't properlty updated on sql/schema.sql, which
  caused a problem with sessions

  To correct this issue without completely recreating your current database,
  run the following two queries::

        CREATE INDEX last_activity_idx ON sessions(last_activity);
        ALTER TABLE sessions MODIFY user_agent VARCHAR(120);

* Remove LDAP dependency. AgenDAV now authenticates against CalDAV
  server.

  Before this change, AgenDAV authenticated users at first using LDAP, and
  then your CalDAV server had to authenticate them again. With this change,
  AgenDAV completely relies on your CalDAV server.
