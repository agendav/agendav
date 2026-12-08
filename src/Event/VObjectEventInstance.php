<?php

namespace AgenDAV\Event;

/*
 * Copyright (C) Jorge López Pérez <jorge@adobo.org>
 *
 *  This file is part of AgenDAV.
 *
 *  AgenDAV is free software: you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation, either version 3 of the License, or
 *  any later version.
 *
 *  AgenDAV is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *  GNU General Public License for more details.
 *
 *  You should have received a copy of the GNU General Public License
 *  along with AgenDAV.  If not, see <http://www.gnu.org/licenses/>.
 */

use AgenDAV\Event;
use AgenDAV\EventInstance;
use AgenDAV\Event\RecurrenceId;
use AgenDAV\Data\Reminder;
use Sabre\VObject\DateTimeParser;
use Sabre\VObject\Component\VCalendar;
use Sabre\VObject\Component\VEvent;
use Sabre\VObject\Property\ICalendar\DateTime;

/**
 * VObject implementation of expanded events (event instances)
 */

class VObjectEventInstance implements EventInstance
{

    /** @var \Sabre\VObject\Component\VEvent */
    protected $vevent;

    /** @var \AgenDAV\Data\Reminder[] */
    protected $reminders;

    /** @var bool */
    protected $is_exception;

    /** @var bool */
    protected $parent_has_exceptions;

    /**
    * Builds a new VObjectEventInstance
    *
    * @param \Sabre\VObject\Component\VEvent $vevent
    */
    public function __construct(VEvent $vevent)
    {
        $this->vevent = $vevent;
        $this->reminders = $this->findReminders();
        $this->is_exception = false;
        $this->parent_has_exceptions = false;
    }

    /**
    * Returns the UID for this VEVENT
    *
    * @return string
    */
    public function getUid()
    {
        return (string) $this->vevent->UID;
    }

    /**
    * Get the SUMMARY property of this event
    *
    * @return string
    */
    public function getSummary()
    {
        return (string) $this->vevent->SUMMARY;
    }

    public function getColor()
    {
        return (string) $this->vevent->COLOR;
    }

    /**
    * Get the LOCATION property of this event
    *
    * @return string
    */
    public function getLocation()
    {
        return (string) $this->vevent->LOCATION;
    }

    /**
    * Get the DESCRIPTION property of this event
    *
    * @return string
    */
    public function getDescription()
    {
        return (string) $this->vevent->DESCRIPTION;
    }

    /**
    * Get the CLASS property of this event
    *
    * @return string
    */
    public function getClass()
    {
        return (string) $this->vevent->CLASS;
    }

    /**
    * Get the TRANSP property of this event
    *
    * @return string
    */
    public function getTransp()
    {
        return (string) $this->vevent->TRANSP;
    }

    /**
    * Get the STATUS property of this event, uppercased because
    * enumerated values are case-insensitive (RFC 5545)
    *
    * @return string
    */
    public function getStatus()
    {
        return strtoupper((string) $this->vevent->STATUS);
    }

    /**
    * Get the start of this event
    *
    * @return \DateTimeImmutable
    */
    public function getStart()
    {
        return $this->vevent->DTSTART->getDateTime();
    }

    /**
    * Get the effective end of this event
    *
    * @return \DateTimeImmutable
    */
    public function getEnd()
    {
        if (isset($this->vevent->DTEND)) {
            return $this->vevent->DTEND->getDateTime();
        }
        // This is the starting point for every other case
        $end = $this->getStart();

        if (isset($this->vevent->DURATION)) {
            $end = $end->add(DateTimeParser::parseDuration($this->vevent->DURATION));
            return $end;
        }

        // DTEND is non-inclusive for VALUE=DATE
        // (RFC 5545 - 3.6.1)
        if ($this->isAllDay()) {
            $end = $end->modify('+1 day');
            return $end;
        }

        return $end;
    }

    /**
    * Check if this event is an all day event or not
    *
    * @return bool
    */
    public function isAllDay()
    {
        if (!$this->vevent->DTSTART->hasTime()) {
            return true;
        }

        return false;
    }

    /**
    * Check if this event repeats
    *
    * @return bool
    */
    public function isRecurrent()
    {
        return isset($this->vevent->RRULE);
    }

    /**
    * Get the repeat rule of this event (RRULE)
    *
    * @return string
    */
    public function getRepeatRule()
    {
        return (string) $this->vevent->RRULE;
    }

    /**
    * Gets the RECURRENCE-ID property of this instance
    *
    * @return \AgenDAV\Event\RecurrenceId|null
    */
    public function getRecurrenceId()
    {
        $vobject_recurrence_id = $this->vevent->{'RECURRENCE-ID'};
        if ($vobject_recurrence_id === null) {
            return null;
        }

        $datetime = $vobject_recurrence_id->getDateTime();

        return new RecurrenceId($datetime);
    }

    /**
    * Returns all recognized reminders for this instance
    *
    * @return \AgenDAV\Data\Reminder[]
    */
    public function getReminders()
    {
        return $this->reminders;
    }


    /**
    * Adds a new reminder
    *
    * @param \AgenDAV\Data\Reminder $reminder
    */
    public function addReminder(\AgenDAV\Data\Reminder $reminder)
    {
        $this->reminders[] = $reminder;
        $this->addVAlarm($reminder);
    }

    /**
    * Removes all recognized reminders from this instance
    *
    * @return void
    */
    public function clearReminders()
    {
        $reminder_positions = $this->getReminderPositions();
        $position = 0;
        $valarms = $this->vevent->select('VALARM');
        foreach ($valarms as $valarm) {
            $position++;
            if (!in_array($position, $reminder_positions)) {
                continue;
            }

            $this->vevent->remove($valarm);
        }

        // This should be empty, but let's check it again
        $this->reminders = $this->findReminders();
    }

    /**
    * Set the SUMMARY property for this event
    *
    * @param string $summary
    */
    public function setSummary($summary)
    {
        $this->setProperty('SUMMARY', $summary);
    }

    public function setColor($color)
    {
        $this->setProperty('COLOR', $color);
    }

    /**
    * Set the LOCATION property for this event
    *
    * @param string $location
    */
    public function setLocation($location)
    {
        $this->setProperty('LOCATION', $location);
    }

    /**
    * Set the DESCRIPTION property for this event
    *
    * @param string $description
    */
    public function setDescription($description)
    {
        // Outlook carries plain text in DESCRIPTION and HTML
        // in X-ALT-DESC - when a user edits the description in AgenDAV then the copy
        // in the HTML field is outdated and we remove it instead
        if ((string) $description !== $this->getDescription()) {
            $this->vevent->remove('X-ALT-DESC');
        }

        $this->setProperty('DESCRIPTION', $description);
    }

    /**
    * Set the CLASS property for this event
    *
    * @param string $class
    */
    public function setClass($class)
    {
        $this->setProperty('CLASS', $class);
    }

    /**
    * Set the TRANSP property for this event
    *
    * @param string $transp
    */
    public function setTransp($transp)
    {
        $this->setProperty('TRANSP', $transp);
    }

    /**
    * Set the start moment for this instance
    *
    * @param \DateTimeImmutable $start
    * @param bool $all_day
    */
    public function setStart(\DateTimeImmutable $start, $all_day = false)
    {
        // Shift EXDATE entries by the same delta when the time component changes,
        // so previously removed instances stay removed after editing all repetitions.
        if ($all_day === false && isset($this->vevent->EXDATE)) {
            $old_start = $this->vevent->DTSTART->getDateTime();
            $delta = $old_start->diff($start);
            $shifted = array_map(
                fn (\DateTimeImmutable $exdate) => $exdate->add($delta),
                $this->vevent->EXDATE->getDateTimes()
            );
            $this->vevent->EXDATE->setDateTimes($shifted);
        }

        $this->vevent->DTSTART = $start;
        if ($all_day === true) {
            $this->vevent->DTSTART['VALUE'] = 'DATE';
        }
    }

    /**
    * Set the end moment for this instance
    *
    * @param \DateTimeImmutable $end
    * @param bool $all_day
    */
    public function setEnd(\DateTimeImmutable $end, $all_day = false)
    {
        // We prefer DTEND to DURATION
        if (isset($this->vevent->DURATION)) {
            $this->vevent->remove('DURATION');
        }

        $this->vevent->DTEND = $end;
        if ($all_day === true) {
            $this->vevent->DTEND['VALUE'] = 'DATE';
        }
    }

    /**
    * Set the repeat rule for this event
    *
    * @param string $rrule
    */
    public function setRepeatRule($rrule)
    {
        if (strncasecmp($rrule, 'RRULE:', 6) === 0) {
            $rrule = substr($rrule, 6);
        }
        $this->setProperty('RRULE', $rrule);
    }

    /**
    * Set the RECURRENCE-ID property for this event
    *
    * @param \AgenDAV\Event\RecurrenceId|null $recurrence_id
    */
    public function setRecurrenceId(?RecurrenceId $recurrence_id = null)
    {
        if ($recurrence_id === null) {
            $this->setProperty('RECURRENCE-ID', null);
            return;
        }

        $this->setProperty('RECURRENCE-ID', $recurrence_id->getString());
        $recurrence_id = $this->vevent->{'RECURRENCE-ID'};

        // Set VALUE parameter according to the type of event (all-day or not)
        unset($recurrence_id['VALUE']);
        if ($this->isAllDay()) {
            $recurrence_id['VALUE'] = 'DATE';
        }
    }

    /**
    * Sets the exception status for this instance. This is useful on
    * recurrent events which have exceptions (with their own RECURRENCE-ID)
    *
    * @param bool $is_exception
    */
    public function markAsException($is_exception = true)
    {
        $this->is_exception = $is_exception;
    }

    /**
    * Gets the exception status for this instance
    *
    * @return bool
    */
    public function isException()
    {
        return $this->is_exception;
    }

    /**
    * Sets the 'hasExceptions' flag on this event instance. This means
    * that this instance comes from an event that has one or more
    * recurrence exceptions
    *
    * @param bool $new_value defaults to true
    */
    public function setHasExceptions($new_value = true)
    {
        $this->parent_has_exceptions = $new_value;
    }

    /**
    * Checks if parent event has any recurrence exceptions or removed instances
    *
    * @return boolean
    */
    public function hasExceptions()
    {
        return $this->parent_has_exceptions;
    }

    /**
    * Adds (or updates) CREATED, LAST-MODIFIED, DTSTAMP and SEQUENCE
    *
    * @return void
    */
    public function touch()
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        if (!isset($this->vevent->CREATED) || !isset($this->vevent->DTSTAMP)) {
            $this->vevent->CREATED = $now;
            $this->vevent->DTSTAMP = $now;
        }

        $this->vevent->{'LAST-MODIFIED'} = $now;
        $sequence = 0;
        if (isset($this->vevent->SEQUENCE)) {
            $sequence = $this->vevent->SEQUENCE->getValue() + 1;
        }
        $this->vevent->SEQUENCE = $sequence;
    }

    /**
    * Copies basic properties from another EventInstance to this instance
    *
    * @param \AgenDAV\EventInstance $source
    */
    public function copyPropertiesFrom(EventInstance $source)
    {
        $this->setSummary($source->getSummary());
        $this->setColor($source->getColor());
        $this->setLocation($source->getLocation());
        $this->setDescription($source->getDescription());
        $this->setClass($source->getClass());
        $this->setTransp($source->getTransp());
        $all_day = $source->isAllDay();
        $this->setStart($source->getStart(), $all_day);
        $this->setEnd($source->getEnd(), $all_day);

        if (!$this->isException()) {
            $this->setRepeatRule($source->getRepeatRule());
        }

        $this->clearReminders();
        $reminders = $source->getReminders();
        foreach ($reminders as $reminder) {
            $this->addReminder($reminder);
        }
    }

    /**
    * Return a copy the internal VEvent object
    *
    * @return \Sabre\VObject\Component\VEvent
    */
    public function getInternalVEvent()
    {
        $vevent = clone $this->vevent;

        return $vevent;
    }

    /**
    * Updates start and end based on the passed RECURRENCE-ID.
    *
    * It is useful to generate a new recurrence exception
    *
    * @param \AgenDAV\Event\RecurrenceId $recurrence_id
    *
    * @return void
    */
    public function updateForRecurrenceId(RecurrenceId $recurrence_id)
    {
        $recurrence_moment = $recurrence_id->getDateTime();

        $new_start = $this->getStart();
        $new_end = $this->getEnd();

        $diff = $new_start->diff($recurrence_moment);

        $new_start = $new_start->add($diff);
        $new_end = $new_end->add($diff);

        $this->setStart($new_start);
        $this->setEnd($new_end);
    }


    /**
    * Set a property on the internal VEVENT. If a null
    * value is provided, the property gets removed from the resource
    *
    * @param string $property_name
    * @param mixed $value
    */
    protected function setProperty($property_name, $value)
    {
        if (empty($value)) {
            unset($this->vevent->{$property_name});
            return;
        }
        $this->vevent->{$property_name} = $value;
    }

    /**
    * Finds all VALARMs on this instance
    *
    * @return \AgenDAV\Data\Reminder[]
    */
    protected function findReminders()
    {
        $result = [];

        $valarms = $this->vevent->select('VALARM');
        $position = 1;

        foreach ($valarms as $valarm) {
            $reminder = Reminder::createFromVObject($valarm, $position);
            if ($reminder !== null) {
                $result[] = $reminder;
            }
            $position++;
        }

        return $result;
    }

    /**
    * Loops on current recognized reminders and returns all their original
    * positions on the internal VEVENT, if any
    *
    * @return void|array
    */
    protected function getReminderPositions()
    {
        $result = [];

        foreach ($this->getReminders() as $reminder) {
            $position = $reminder->getPosition();
            if ($position === null) {
                continue;
            }

            $result[] = $position;
        }

        return $result;
    }

    /**
    * Adds a VALARM on the internal VEVENT, based on a passed reminder
    *
    * @param \AgenDAV\Data\Reminder $reminder
    * @return \AgenDAV\Data\Reminder $reminder With updated position
    */
    protected function addVAlarm(Reminder $reminder)
    {
        $valarm = $this->vevent->add('VALARM', [
            'ACTION' => 'DISPLAY',
            'DESCRIPTION' => 'Reminder set on AgenDAV',
            'TRIGGER' => $reminder->getISO8601String(),
        ]);

        $reminder->setPosition(count($this->vevent->VALARM));

        return $reminder;

    }
}
