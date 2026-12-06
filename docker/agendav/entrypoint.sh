#!/bin/sh
# Entrypoint of the production Docker image.
#
# Runs the database migrations (disable with AGENDAV_RUN_MIGRATIONS=0),
# then starts the command, Apache by default.
set -e

if [ "${AGENDAV_RUN_MIGRATIONS:-1}" != "0" ]; then
  attempt=1
  until php /app/bin/agendavcli migrations:migrate --no-interaction --allow-no-migration; do
    if [ "$attempt" -ge 10 ]; then
      echo "AgenDAV: database migrations failed, giving up" >&2
      exit 1
    fi
    echo "AgenDAV: database not ready, retrying in 3 seconds ($attempt/10)" >&2
    attempt=$((attempt + 1))
    sleep 3
  done
fi

# Serve AgenDAV under its base path (e.g. /agendav), static files included:
# the base path is a link back to the document root
if [ -n "$AGENDAV_BASE_PATH" ]; then
  link="/app/public/${AGENDAV_BASE_PATH#/}"
  mkdir -p "$(dirname "$link")"
  ln -sfn /app/public "${link%/}"
fi

# The volume may be new, or migrations may have written cache files as root
chown -R www-data:www-data /app/var

exec "$@"
