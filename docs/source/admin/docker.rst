Docker
======

.. warning::

   The Docker image is experimental. It is built automatically for each
   release, but it is not a supported way to run AgenDAV yet, and it may
   change or be removed in a future release. Pin a version and read the
   :doc:`upgrading` notes before you upgrade.

AgenDAV is available as a Docker image on the GitHub Container Registry::

   ghcr.io/agendav/agendav

The image contains AgenDAV only (PHP and Apache). The database and the
CalDAV server run in their own containers or on other servers.

.. note::

   This page is about the production image. The ``docker-compose.yml`` in
   the repository is the development stack (source code mounted, debug
   output, scripts that reset the test data), see :doc:`/development/index`.
   Don't use it on a server.

Every release is published with these tags:

============== ============================================================
Tag            Content
============== ============================================================
``4.0.1``      Exactly this release
``4.0``        The latest patch release of 4.0
``4``          The latest release of 4.x
``latest``     The latest release
============== ============================================================

Use ``4`` or ``4.0`` to get bugfixes with ``docker compose pull``, and a
full version to control every upgrade yourself.

Docker Compose
--------------

The repository contains an example Docker Compose file for production,
``docker-compose.production.yml``. It runs AgenDAV with MariaDB, and
optionally Baikal as CalDAV server. Download it into an empty directory
together with ``.env.template``::

   curl -O https://raw.githubusercontent.com/agendav/agendav/main/docker-compose.production.yml
   curl -o .env https://raw.githubusercontent.com/agendav/agendav/main/.env.template

Set at least these values in ``.env``:

* ``AGENDAV_DB_PASSWORD``: password of the AgenDAV database user, the
  database container is created with it
* ``AGENDAV_CSRF_SECRET``: random string, generate one with
  ``php -r 'echo bin2hex(random_bytes(32));'`` or ``openssl rand -hex 32``
* ``AGENDAV_CALDAV_BASEURL``: URL of your CalDAV server, as seen from the
  container

``AGENDAV_DB_HOST`` is set to the database container by the compose file.
Then start the stack::

   docker compose -f docker-compose.production.yml up -d

AgenDAV listens on ``127.0.0.1:8080``.

HTTPS
~~~~~

Put a reverse proxy with TLS in front of AgenDAV (Caddy, Traefik, nginx,
Apache). The session cookie is sent over HTTPS only, so the login does not
work over plain HTTP.

Example for nginx::

   server {
       listen 443 ssl;
       server_name calendar.example.com;

       ssl_certificate     /etc/letsencrypt/live/calendar.example.com/fullchain.pem;
       ssl_certificate_key /etc/letsencrypt/live/calendar.example.com/privkey.pem;

       location / {
           proxy_pass http://127.0.0.1:8080;
           proxy_set_header Host $host;
           proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
           proxy_set_header X-Forwarded-Proto $scheme;
       }
   }

To serve AgenDAV from a subdirectory, for example
``https://example.com/agendav``, set ``AGENDAV_BASE_PATH=/agendav`` and
pass the path on to the container unchanged. In nginx, use
``location /agendav/`` with the same ``proxy_pass`` line (no path after
the port, so nginx keeps ``/agendav`` in the request).

Baikal as optional CalDAV server
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

If you don't have a CalDAV server yet, then the compose file
provides an example with `Baikal <https://sabre.io/baikal/>`_ as CalDAV server.
Set ``AGENDAV_CALDAV_BASEURL=http://baikal/dav.php`` in ``.env`` and start the
stack with the ``baikal`` profile::

   docker compose -f docker-compose.production.yml --profile baikal up -d

Baikal listens on ``127.0.0.1:8081``. Open it, finish the setup wizard and
create the users as described in the :doc:`quickstart`. To show your users
the CalDAV URL for their calendar apps, set ``AGENDAV_CALDAV_BASEURL_PUBLIC``
to the public URL of Baikal.

Configuration
-------------

Secrets and per-server values are environment variables, see
``.env.template`` for all of them and :doc:`configuration` for details.

All other settings (languages, calendar features, colors…) go into a
``settings.php``. Copy ``config/settings.template.php`` from the repository,
keep only the settings you change, and mount the file into the container.
In the compose file, uncomment this line::

   - ./settings.php:/app/config/settings.php:ro

The image sets these values different from a regular installation:

* ``AGENDAV_LOG_FILE=php://stdout``: logs go to ``docker logs``. Set a
  file path to write log files instead, or leave it empty to write no logs
* ``AGENDAV_ENVIRONMENT=prod``

Database migrations
~~~~~~~~~~~~~~~~~~~

The container updates the database on every start, so upgrades need no
extra step. It waits up to 30 seconds for the database. To run the
migrations yourself, set ``AGENDAV_RUN_MIGRATIONS=0`` and run::

   docker compose -f docker-compose.production.yml exec agendav php bin/agendavcli migrations:migrate

Data
~~~~

The volume ``/app/var`` holds the sessions, the cache and the key that
encrypts the CalDAV passwords in the sessions. Keep it across upgrades,
otherwise users have to log in again. When several containers share the
sessions, set the same ``AGENDAV_SESSION_ENCRYPTION_KEY`` for all of them.

Calendar data is stored on the CalDAV server, the database holds the
preferences and shares. Back up the database and the CalDAV server.

Upgrading
---------

Read the :doc:`upgrading` notes of the new release, then::

   docker compose -f docker-compose.production.yml pull
   docker compose -f docker-compose.production.yml up -d

Without Docker Compose
----------------------

The image works with every container platform. Example with ``docker run``
and an existing database and CalDAV server::

   docker run -d --name agendav -p 127.0.0.1:8080:80 \
     -v agendav-var:/app/var \
     -e AGENDAV_DB_HOST=db.example.com \
     -e AGENDAV_DB_USER=agendav \
     -e AGENDAV_DB_PASSWORD=secret \
     -e AGENDAV_CSRF_SECRET=random-string \
     -e AGENDAV_CALDAV_BASEURL=https://caldav.example.com/dav.php \
     ghcr.io/agendav/agendav:4

The container reports its state with a healthcheck (``docker ps`` shows
``healthy``).
