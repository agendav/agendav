# AgenDAV - CalDAV web client

[![Maintenance mode](https://img.shields.io/badge/maintenance_mode-%F0%9F%9A%A7-grey.svg?labelColor=orange)](https://github.com/agendav/agendav/#maintenance-mode)
[![Build Status](https://img.shields.io/github/actions/workflow/status/agendav/agendav/ci.yml?branch=main)](https://github.com/agendav/agendav/actions)
[![Docs](https://readthedocs.org/projects/agendav/badge/?version=latest)](https://agendav.readthedocs.io/)
[![Made With](https://img.shields.io/badge/made_with-php-blue)](https://github.com/agendav/agendav#requirements)
[![License](https://img.shields.io/badge/license-gpl--3.0--or--later-blue.svg)](https://spdx.org/licenses/GPL-3.0-or-later.html)
[![Contribution](https://img.shields.io/badge/contributions_welcome-%F0%9F%94%B0-brightgreen.svg?labelColor=brightgreen)](https://github.com/agendav/agendav/blob/development/CONTRIBUTING.md)

AgenDAV is a self-hosted, open-source web client to manage your own
and shared calendars.

It speaks the open CalDAV standard, so you can point it at any
compliant server - Baïkal, Nextcloud, DAViCal, Radicale, and others -
and keep using the same calendars from other apps like Thunderbird,
Apple Calendar, and DAVx5. AgenDAV itself just displays the events and
sends your changes back to the CalDAV server.

![Screenshot](./docs/screenshot.png)

## Features

- Calendar views - Month, Week, Day, and List
- Event management - create, edit, duplicate, and delete events
- Drag and drop - move events to a new time slot or day, resize to adjust duration
- Recurring events - create and edit repeating events with recurrence rules
- Reminders - per-event reminders with a configurable default for new events
- Event status - cancelled, confirmed and tentative events marked differently
- Event colors - per-event colors on top of calendar colors
- Calendar delegations - access calendars delegated by other users (read or read/write)
- iCal subscriptions - subscribe to external iCal feeds
- Calendar export - download a calendar or a single event as .ics file
- Calendar import - add one or many events of an .ics file to a calendar
- User preferences - each user may set language, timezone, week start, hide weekends and working hours
- Dark mode - light, dark or automatic following system preference
- Kiosk mode - read-only calendar view for unattended wall screens
- Installable web app - add AgenDAV to the home screen of a phone
- Multi-language - localized UI with fallback to English
- Multiple CalDAV backends - works with Baikal, DAViCal, Radicale, Nextcloud, and others
- Interoperable - the same calendars stay usable from other CalDAV apps
  like Thunderbird or DAVx5
- Multiple database backends - MySQL, PostgreSQL, SQLite

## Requirements

AgenDAV requires:

- A web server
- PHP >= 8.5.0
- PHP mbstring extension
- PHP openssl extension
- PHP cURL extension
- A database supported by Doctrine-DBAL like MySQL, PostgreSQL, SQLite
- A CalDAV server like [Baïkal](https://github.com/sabre-io/Baikal),
  [DAViCal](https://www.davical.org/),
  or [Radicale](https://radicale.org/)
- Optional: nodejs & npm to build assets (releases include a build)

## Documentation

https://agendav.readthedocs.io/

## Installation

See [installation guide](https://agendav.readthedocs.io/en/latest/admin/index.html)

- Just want to try out AgenDAV? Run the Docker based demo locally, see the
  [development guide](https://agendav.readthedocs.io/en/latest/development/index.html)
- Want to quickly set up a complete, self-hosted calendar stack? See the
  [quickstart guide](https://agendav.readthedocs.io/en/latest/admin/quickstart.html)
- Prefer containers? See the
  [Docker image](https://agendav.readthedocs.io/en/latest/admin/docker.html)
  (experimental: it may change or be removed again)

## Source

https://github.com/agendav/agendav

## License

GNU General Public License v3.0 or later
https://spdx.org/licenses/GPL-3.0-or-later.html

## Changelog

See [CHANGELOG.md](./CHANGELOG.md)

## Maintenance Mode

AgenDAV is in maintenance mode currently. This means that the maintainers
choose to prioritize stability and compatibility over new features for now.

- There is no active development & new major features are not planned
- New features may be added by PRs however
  - New features may be proposed in issues tickets, send as Pull Requests,
    and the maintainers will review and presumably merge them
- *PRs for bugfixes are welcome* and will be reviewed & merged
- PRs to keep the software compatible with new PHP versions or the like
  are welcome and will be reviewed & merged
- Critical security concerns will be addressed

**TL;DR** AgenDAV is safe to use and will most likely stay compatible
with new PHP versions. Critical security issues get fixed. Bugfixes and
new features mostly come from contributions, not from a roadmap.

## Contribution

[Contributions](./CONTRIBUTING.md) are welcome!
