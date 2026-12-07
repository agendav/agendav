Development
===========

Please, read this section if you want to contribute to AgenDAV with code. You can even use this
information to confirm a bug.

Local environment
-----------------

Docker Compose (recommended)
****************************

The repository ships a ``docker-compose.yml`` that brings up the full development stack.

.. warning::

   The development stack and its scripts (``docker/reset-events.sh``,
   ``docker/smoke-test.sh``) are for local development only: debug output,
   default passwords, and the scripts delete the calendars of the test user
   and the volumes. They are not part of the production image. To run
   AgenDAV on a server, see :doc:`/admin/docker`.

The stack has these services:

* ``web`` — Apache + PHP (built from ``docker/agendav/Dockerfile``), serving AgenDAV from
  ``public/`` with the source tree bind-mounted at ``/app`` so edits are picked up live
* ``db`` — MariaDB, pre-provisioned with database ``agendav`` and user ``agendav``/``agendav``
* ``baikal`` — a CalDAV server (``ckulka/baikal``) with persistent ``baikal-config`` and
  ``baikal-data`` volumes

Requirements: Docker Engine and the Compose v2 plugin.

Bring the stack up::

   $ docker compose up -d

Once the containers report healthy, AgenDAV is reachable at http://localhost:8080/ and the
Baikal admin UI at http://localhost:8081/.

On the first boot, Baikal is empty. Either:

* finish the Baikal install wizard at http://localhost:8081/ (admin password ``admin``), add a
  user with a calendar, then log in to AgenDAV with those credentials; or
* run the smoke-test script described below, which seeds a ``test/test`` user with a default
  calendar.

The ``AGENDAV_ENVIRONMENT=dev`` environment variable is already set on the ``web`` service, so
AgenDAV uses the development defaults from ``config/default.settings.php`` (Twig cache
disabled, debug on).

Stop and tear down::

   $ docker compose down            # stop containers, keep volumes
   $ docker compose down -v         # also drop the Baikal/MariaDB volumes

Example data
************

To seed the test user with example calendars and events run::

   $ bash docker/reset-events.sh

It creates the calendar "Work" with the test cases (1-hour, 4-hour, concurrent, all-day,
overnight, multi-day, recurring, reminder, zero duration, cancelled and tentative events),
everyday events in "Default calendar" that fill the month view and yearly birthdays in
"Birthdays". The events are placed around today. This removes any existing events and
calendars of the test user in the container.

To place the events around another day, for example to take the README screenshot again
with the same data, set ``SEED_DATE``::

   $ SEED_DATE=2026-12-02 bash docker/reset-events.sh

Validation
----------

A scripted smoke test lives at ``docker/smoke-test.sh``. It runs against the Compose stack and
exercises login (form + HTTP Basic), calendar/event CRUD through Baikal, preferences
persistence, CSRF rejection, and the 404 path::

   $ bash docker/smoke-test.sh           # idempotent; reuses an existing stack
   $ bash docker/smoke-test.sh --reset   # rebuild and re-seed from scratch
   $ bash docker/smoke-test.sh --down    # tear the stack down

Exit code 0 means every assertion passed; failed assertions print to stdout and are also
written to ``var/log/agendav-<today>.log``.

Unit tests
----------

Run the full test suite from the ``tests/`` directory::

   $ cd tests && /usr/bin/php8.5 ../vendor/bin/phpunit

To run a single test file::

   $ cd tests && /usr/bin/php8.5 ../vendor/bin/phpunit AgenDAV/SomeTest.php

Documentation
-------------

Documentation is written in `reStructuredText <https://www.sphinx-doc.org/en/master/usage/restructuredtext/basics.html>`_
and built with `Sphinx <https://www.sphinx-doc.org/>`_. Source files live in ``docs/source/``.
The built documentation is published automatically at https://agendav.readthedocs.io/.

To build the docs locally, install Sphinx and run::

   $ cd docs && make html

The output is written to ``docs/build/html/``.

Translations
------------

Translation files are PHP files in ``resources/private/lang/``. The English file
``en.php`` is the source of truth - compare against it when adding or updating a
translation.

AgenDAV translation system is based on labels which get translated into
full sentences/paragraphs. They can contain placeholders which get replaced
by the system depending on the context.

To add or update a translation:

1. Open ``resources/private/lang/en.php`` to see all available translation keys.
2. Copy ``en.php`` to ``<locale>.php`` (e.g. ``de_DE.php``) for a new language,
   or open the existing file for your locale to update it.
3. Translate the string values, keeping the PHP array key names unchanged.
4. Placeholders like ``{name}`` must be preserved as-is.

Missing keys are shown in English. The browser caches translations until the AgenDAV
version changes, so use a hard reload (Ctrl+Shift+R) or disable the browser cache to see
your changes.

Building assets
---------------

If you are going to work on stylesheets, scripts or templates, you will need `npm
<https://www.npmjs.com/>`_ and Node.js 20.19 or newer (see ``.nvmrc``). Run the following
command to download all required dependencies::

   $ npm ci

Stylesheets
***********

All pages use `Blades CSS <https://blades.dev/>`_ (a fork of Pico CSS) plus plain CSS in
``resources/private/assets/css/agendav.css`` (page layout, navbar, sidebar, login and
preferences). Colors come from the Blades variables (``--pico-*``), so light and dark mode
follow ``data-theme`` on ``<html>``. Blades sits in the cascade layer ``blades``, so the own
rules always win, and a second layer undoes Blades inside the calendar.
The pages use Blades' compact variant (``data-compact`` on ``<html>``, fixed 16px font size).

The print styles are in ``resources/private/assets/css/print.css``. Run the following
command to rebuild ``dist/css/agendav.css`` and ``dist/css/agendav.print.css``::

   $ npm run build:css

Preferences page script
***********************

The preferences page uses a small plain script, ``resources/private/assets/js/preferences.js``.
Run the following command to copy it to the public directory::

   $ npm run build:js

Frontend (Svelte)
*****************

The calendar page is built with `Svelte <https://svelte.dev/>`_ and the calendar
`vkurko/calendar <https://github.com/vkurko/calendar>`_. The code lives in
``resources/private/assets/js`` (``main.js``, ``components/``, ``lib/``) and is built with
`Vite <https://vite.dev/>`_ into ``resources/public/assets/dist/app``.

Run the following command to rebuild it::

   $ npm run build:app

To rebuild on every change, run::

   $ npm run dev:app

``npm run build:assets`` builds everything.

Tests for the shared modules (``*.test.js`` next to the module) run with Node's built-in
test runner::

   $ npm run test:app

Shared modules in ``js/lib`` for all components:

- ``config.js`` - ``loadConfig()`` returns settings, preferences and CSRF token from
  ``GET /config``, loaded once on first use
- ``api.js`` - ``get()`` for read endpoints, ``post()`` for write endpoints (JSON body with
  CSRF token, returns ``data`` of the envelope). Errors throw an ``ApiError`` with the
  message from the server and ``result`` (``EXCEPTION`` or ``ERROR``). An expired session
  is handled by ``session.js``
- ``i18n.js`` - ``loadTranslations()`` once before rendering, then ``t('labels.username')``
  or ``t('messages.info_sharedby', { user: 'Jane' })`` for ``%user`` placeholders
- ``datetime.js`` - dates and times in the user's time zone (which can differ from the
  browser's), converted to and from the UTC strings the server expects. Dates and times
  inside the forms are ISO strings (``2026-11-27``, ``14:05``)
- ``rrule.js`` - repeat rules (iCalendar RRULE) for the event dialog: form state to rule and
  back, and the text for the user
- ``eventForm.js`` - defaults of the event dialog (next quarter hour, default calendar and
  reminder, …) and the data sent to ``POST /events/save``
- ``messages.svelte.js`` - ``showMessage()`` and ``showApiError()`` for the message box in
  the top right corner (``Messages.svelte``)
- ``session.js`` - expired session: closes the dialogs, shows a message and goes to the
  login page
- ``calendars.svelte.js`` - the calendar list of the sidebar, which calendars are shown,
  ``loadCalendars()`` and ``reloadEvents(urls)`` for dialogs that changed something
- ``calendarText.js`` - dates of events as text (event popup, tooltip), time formats and
  text colors
- ``loading.js`` - loading indicator in the navbar
- ``popup.js`` - position of the small popups at a click point in the calendar (event
  popup, quick create)
- ``sidebarToggle.js`` - folds the sidebar to its button on wide screens (button in
  ``Sidebar.svelte``), remembered in the browser
- ``dateFields.js`` - date and time fields of the event dialog in the format of the user's
  preferences (``date_format``, ``time_format``); ``DateTimeField.svelte`` uses it
- ``icons.js`` - ``iconSvg()``: an icon as SVG markup for HTML strings; components use
  ``Icon.svelte``. Icons come from Font Awesome 7 Free (``@fortawesome/free-*-svg-icons``),
  only the imported ones end up in the bundle

Components live in ``js/components`` and are mounted in ``main.js``: the
calendar (``Calendar.svelte``), the calendar list (``Sidebar.svelte``), the event popup, the
quick create popup (``QuickCreate.svelte``) and the dialogs. Dialogs use ``Dialog.svelte`` (native ``<dialog>``). Their styles are in the
components; Blades comes with ``agendav.css``.

HTTP API
--------

The frontend uses a JSON API, see :doc:`api`.

.. toctree::
   :hidden:

   api
