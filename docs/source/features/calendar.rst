.. _calendar:

Calendar interface
==================

Views
-----

AgenDAV offers four calendar views, switchable from the buttons in the top
right corner:

- **Month** - full month overview, events shown as short bars
- **Week** - seven-day agenda with hourly time slots
- **Day** - single-day agenda with hourly time slots
- **List** - plain list of upcoming events over a configurable number of days

Navigate between periods with the **prev/next** arrows or click **Today** to
jump to the current date. You can also click directly on a date number in the
month view to jump to the day view for that date.

Creating events
---------------

**Click on a time slot** - click any empty slot in the week or day view to
open the event editor pre-filled with that time. In month view, click on any
day to open the editor for that day.

**Drag across time slots** - in the week or day view, click and drag downward
across multiple time slots to create an event that spans exactly the time you
selected. The editor opens with the start and end times pre-filled.

**Drag across days** - in the month view, click and drag across multiple days
to create a multi-day all-day event.

Editing events
--------------

**Click an event** to open a details popover with a quick summary. From there
you can open the full editor (**Modify**), copy the event (**Duplicate**) or
delete the event.

Links in the location and description are clickable, e.g. to join an
online meeting. Descriptions with HTML formatting (e.g. from Outlook)
are shown as plain text and stored as such again.

In the full editor you can change the title, calendar, time, description,
reminders, and recurrence settings.

Duplicating events
------------------

**Duplicate** in the details popover opens the editor with a copy of the
event: same title, calendar, time, description and reminders. Change what
differs, e.g. the date, and save. The original event stays unchanged.

The copy is a single event: duplicating a repetition does not copy the
repeat rule.

Recurring events
----------------

Open the **Repeat** tab in the editor to repeat an event:

- **Daily**, **Weekly**, **Monthly** or **Yearly**, every one or more days,
  weeks, months or years
- Weekly: pick the weekdays (**Repeat on**)
- Monthly: pick the day of the month (**Day of month**)
- **Ends**: never, after a number of occurrences, or on a date

**Editing** a repetition asks whether to change only this one, this and all
following ones, or all repetitions.

- Only this one: the change becomes an exception of the series.
- This and following: the series is split. The existing series ends before
  this repetition, a new series starts with it. Later exceptions are removed.
  Both series are independent afterwards: editing or deleting all repetitions
  only affects the series of the repetition you clicked.
- All repetitions: the whole series is changed, exceptions are removed.

**Deleting** a repetition asks whether to remove only this one, this and all
following ones, or the whole series. Earlier repetitions and their exceptions
are kept when you delete this and the following ones.

Some repeat rules created by other calendar apps cannot be edited in AgenDAV.
The editor then shows the rule as text and keeps it unchanged
(**Keep original repeat rule**).

Moving events
-------------

**Drag and drop** an event to a new time slot or day to move it. The change is
saved immediately without opening the editor.

- In the week or day view, drag to any time slot.
- In the month view, drag to any day.
- Dragging between a timed slot and the all-day row (or vice versa) converts
  the event between timed and all-day.

To undo a move, press **Ctrl+Z** in the browser immediately after - the page
must not have been reloaded.

Resizing events
---------------

In the week or day view, drag the **bottom edge** of an event up or down to
shorten or extend it. The new end time is saved immediately.

Calendars sidebar
-----------------

The left sidebar lists all your calendars and any delegated or subscribed
calendars. Click the coloured dot next to a calendar to show or hide its
events. Click the calendar name to open its settings (colour, display name,
sharing options).

The **+** button at the top of the sidebar creates a new calendar or adds an
iCal feed subscription (if enabled by the administrator).
