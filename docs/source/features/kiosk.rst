.. _kiosk:

Read-only and kiosk mode
========================

Read-only mode
--------------

The administrator can make a whole AgenDAV instance read-only with
:confval:`calendar.read_only`. Users can see their calendars, but not change
them:

- no creating, editing, moving or deleting of events
- no creating, editing or deleting of calendars
- no preferences page

This applies to every session, regardless of the login method. Useful for
a team calendar that is maintained elsewhere.

Kiosk mode
----------

Kiosk mode shows a calendar on an unattended wall screen, e.g. in an office
or a meeting room. Enable it with :confval:`calendar.kiosk_mode`.

- Only the calendar is shown: no navbar, no sidebar, no calendar controls
- Clicks on events do nothing
- The page reloads every night shortly after midnight, so it shows the
  current day without any interaction
- Read-only mode is enabled automatically, so no changes can be made from the kiosk

Recommended setup:

1. Run a dedicated AgenDAV instance for the screen
2. Create a CalDAV account with read access only to the calendars to
   show - all calendars of this account are shown!
3. Log in this account automatically with :confval:`autologin.username`
   and :confval:`autologin.password`
4. Open AgenDAV and set the view and other preferences on the preferences
   page. They are saved for this account in the AgenDAV database. Alternatively,
   set them for all accounts with the ``defaults.*`` settings, e.g.
   e.g. :confval:`defaults.default_view`
5. Enable kiosk mode with :confval:`calendar.kiosk_mode` - this hides the
   preferences page and turns the AgenDAV into read-only mode
6. Start the browser in fullscreen, e.g. ``chromium --kiosk <AgenDAV URL>``
