.. _importexport:

Import and export
=================

Export a calendar
-----------------

Users can download all events of a calendar into one ``.ics`` file.
This may be useful as a backup, to move over to another calendar software.

1. Click the gear icon next to the calendar in the sidebar
2. Open the **Import/Export** tab
3. Click **Download .ics**

Be aware that the ICS file contains _all_ events of the calendar,
including private events, addresses, reminders etc.. Hence it is not
recommended to share the ICS file with others.

The calendar export feature may be disabled by the administrator.

Export an event
---------------

Users may download a single event as an ``.ics`` file, to share it with
somebody else.

1. Click the event in the calendar
2. Click **Modify**
3. Click **Download .ics** in the lower left corner of the dialog

The file contains the last saved version of the event. A recurring event
is exported with all its repetitions.
Reminders, attendees and the organizer are removed by default,
to avoid leaking private data to others.

Import events
-------------

Users may also import one or many events to one of their calendars
using an ``.ics`` file. This may be useful to import single events
from an email invitation, or to migrate from another calendar software.

1. Click the gear icon next to the calendar in the sidebar
2. Open the **Import/Export** tab
3. Choose the ``.ics`` file and click **Import**

AgenDAV shows how many events were imported, skipped and failed.

Attendees and organizers are removed from all events, in order
to avoid sending invitations to them after the import.
Same for reminders which would sent an email, only plain reminders
are kept.

Events that already exist in the calendar (same UID) are skipped.

Some calendar softwares (Outlook) export a single repetition of a
recurring event without the recurring event itself. Strictly speaking,
such incorrect events should not be displayed. However, since users
expect an import, AgenDAV converts these events into as a single event
instead and writes a note to the log.

Note: The target calendar must be writable. The filesize and the number of
events are limited. And the import feature may be disabled by the administrator.
