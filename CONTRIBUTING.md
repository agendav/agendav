# Contributing guidelines for AgenDAV

Great to have you here. Here are a few ways you can help make this project better!

**Please note that this project was put into [maintenance mode](./README.md#maintenance-mode)**

## Issues

### Security Issues

Do not report vulnerabilities in public issues,
see the [security policy](./SECURITY.md) how to submit a finding.

### Bugs

When reporting a bug make sure you specify the following data:

* Your AgenDAV version
* What CalDAV server you are using
* A brief description of the issue
* Step by step guide of what you did, screenshots are welcome
* *What you were expecting to happen and what actualy happened*
* Any logs that could help to identify the cause

**You are encouraged to send fixes for bug reports as Pull Request**

### Features

Please explain how this feature could help the project and what is required to
implement it.

## Translation

Translation files are PHP files in `resources/private/lang/`. The English file
`en.php` is the source of truth - compare against it when adding or updating a
translation. To add a new language, copy `en.php` to `<locale>.php` and translate
the string values, keeping the PHP array key names unchanged.

## Documentation

Documentation is automatically generated and placed on https://agendav.readthedocs.io/.

All documentation is written in reStructuredText format and stored in the `docs/source/` directory.

## Contributing code

There are some facts that will help you when contributing code to AgenDAV:

- A docker development instance is provided with AgenDAV
  and Baikal as CalDAV server. Run `docker compose up`
  from the repository root to start it up.
  - A `web-builder` service fetches alls packages and runs
    the asset build on first start, then exits.
  - AgenDAV is then served at <http://localhost:8080> and Baikal at
    <http://localhost:8081>.
  - The example calendar is named `default`, and the calendar URL is
    `http://localhost:8081/cal.php/calendars/admin/default/`
  - The user for AgendDav is `test` and the password is `test`.
  - The credentials for the Baikal server are `admin` / `admin`.
- Run `bash docker/reset-events.sh` to populate the calendar with example
  events (1-hour, 4-hour, concurrent, all-day, overnight, multi-day,…).
  This removes any existing events in the container!
- `bash docker/smoke-test.sh` brings the stack up and runs an
  end-to-end regression check covering login, calendar/event CRUD against
  Baikal, preferences persistence, CSRF, 404 handling, and HTTP Basic auth.
  Run it before submitting a PR.
- If you develop locally make sure to use the same PHP and Node.js versions
  as the Docker image - eg. run `php-version-pickup use` for the pinned
  [.php-version](https://packagist.org/packages/webit-de/php-version-pickup) and `nvm use` for the pinned [.nvmrc](.nvmrc) Node.js version.
- To rebuild assets after changes run `docker compose run --rm -e FORCE=1 web-builder`,
  or build locally with `npm ci & npm run build`.
- AgenDAV includes unit tests as well, run via `./vendor/bin/phpunit tests`
- AgenDAV repository uses [nvie's git flow](http://nvie.com/posts/a-successful-git-branching-model/)

### Pull requests

* Please open an issue on GitHub first and describe your desired change before
  starting to work on a PR
* The target branch for Pull Requests is the `development` branch
* Make your pull requests as small as possible, one topic per branch
* Make sure to add tests for your feature, and update the documentation if
  needed
* Please explain your changes in a short, readable commit message

## Coding Guidelines

This project has adopted the
[PSR-2 Coding Style Guide](https://www.php-fig.org/psr/psr-2/) for PHP Code.

## Release cycle

This project has adopted [SemVer 2 Versioning](https://semver.org/).

New commits are composed in branch `development` until a new version is
released.

The `main` branch always refers to the latest version available.

All notable changes made between each release are documented in the
[Changelog](./CHANGELOG.md).

### New Releases

Manual release steps done by project maintainers. The base PHP version and
docker/smoke-test prerequisites are the same as described in
[Contributing code](#contributing-code) above.

- Checkout latest »development« branch and rebase against »main«
- Compare the »development« branch to »main«
  - Add a list of noteworthy features and bugfixes to CHANGELOG.md
  - Describe breaking changes in CHANGELOG.md
  - Describe changes in `docs/source/releasenotes.rst` as well
- Change the version, using semantic versioning, in these files:
  - `docs/source/conf.py`
  - `package.json`
  - `src/Version.php`
- Run `composer lint` (eclint + php-cs-fixer) to check code style
- Run `bash docker/smoke-test.sh` to verify the stack; this already builds
  the frontend assets as part of bringing the stack up
- Create a release commit
  ([example commit](https://github.com/agendav/agendav/commit/7d2f1bba00deb090943f14bf9c47c4a6ac4d1387))
- Merge »development« branch to »main«
- Tag the »main« branch with the new version
- Push branch and tag
- Update the documentation
  - Run a new release in [ReadTheDocs](https://readthedocs.org/projects/agendav/builds/)
- Update the ([Packagist](https://packagist.org/packages/agendav/agendav)) release
- Build and upload the release download file
  - Clone the git repository using
    `git clone -b <version> https://github.com/agendav/agendav.git agendav-<version>`
  - Prepare the build version scripts `nvm use && php-version-pickup use`
  - Run `npm ci && npm run dist`
    - Creates build files in `public/dist/css/`, `public/dist/js/`
      and `vendor/`
    - Removes `.git`, `node_modules`
  - Zip directory `tar -czf ../agendav-<version>.tar.gz ../agendav-<version>`
  - Upload release file ([example file](https://github.com/agendav/agendav/releases/tag/3.2.0))
- Sip a tea
