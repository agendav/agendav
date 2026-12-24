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

use Sabre\VObject\Component\VCalendar;
use Sabre\VObject\Component\VEvent;
use Sabre\VObject\Property\ICalendar\DateTime;
use Sabre\VObject\Recur\RRuleIterator;
use AgenDAV\Event\RecurrenceId;

/**
 * This class provides several helper methods to deal with VObject structures
 */
class VObjectHelper
{
    /**
    * Sets the base VEVENT on a VCALENDAR. A base VEVENT is understood as:
    *
    * - The only VEVENT in a non recurring event
    * - The VEVENT which has the RRULE set and no RECURRENCE-IDs assigned on a
    *   recurring event
    *
    * @param \Sabre\VObject\Component\VCalendar $vcalendar
    * @param \Sabre\VObject\Component\VEvent $base
    *
    * @return void
    */
    public static function setBaseVEvent(VCalendar $vcalendar, VEvent $base)
    {
        foreach ($vcalendar->select('VEVENT') as $i => $vevent) {
            if (!isset($vevent->{'RECURRENCE-ID'})) {
                $vcalendar->remove($vevent);
                break;
            }
        }

        $vcalendar->add($base);
    }

    /**
    * Sets an exception VEVENT on a VCALENDAR. Replaces the existing exception
    * if found, adds it otherwise.
    *
    * @param \Sabre\VObject\Component\VCalendar $vcalendar
    * @param \Sabre\VObject\Component\VEvent $vevent
    *
    * @return void
    */
    public static function setExceptionVEvent(VCalendar $vcalendar, VEvent $vevent)
    {
        $recurrence_id_datetime = $vevent->{'RECURRENCE-ID'}->getDateTime();
        $recurrence_id = new RecurrenceId($recurrence_id_datetime);
        $existing = self::findExceptionVEvent($vcalendar, $recurrence_id);

        if ($existing !== null) {
            $vcalendar->remove($existing);
        }

        $vcalendar->add($vevent);
    }

    /**
    * Finds an existing recurrence exception by RECURRENCE-ID
    *
    * @param \Sabre\VObject\Component\VCalendar $vcalendar
    * @param \AgenDAV\Event\RecurrenceId $recurrence_id
    *
    * @return \Sabre\VObject\Component\VEvent|null
    */
    public static function findExceptionVEvent(VCalendar $vcalendar, RecurrenceId $recurrence_id)
    {
        foreach ($vcalendar->select('VEVENT') as $vevent) {
            $current_recurrence_id = $vevent->{'RECURRENCE-ID'};
            if ($current_recurrence_id === null) {
                continue;
            }

            if ($recurrence_id->matchesDateTime($current_recurrence_id->getDateTime())) {
                return $vevent;
            }
        }

        return null;
    }

    /**
    * Removes all recurrence exceptions from a VCALENDAR
    *
    * @param \Sabre\VObject\Component\VCalendar $vcalendar
    *
    * @return void
    */
    public static function removeAllExceptions(VCalendar $vcalendar)
    {
        foreach ($vcalendar->select('VEVENT') as $vevent) {
            $current_recurrence_id = $vevent->{'RECURRENCE-ID'};
            if ($current_recurrence_id === null) {
                continue;
            }

            $vcalendar->remove($vevent);
        }
    }

    /**
    * Adds a new value to the EXDATE property of a VEVENT
    *
    * @param VEvent $vevent
    * @param \DateTimeImmutable $datetime
    *
    * @return \DateTimeImmutable[] List of new EXDATE values
    */
    public static function addExdateToVEvent(VEvent $vevent, \DateTimeImmutable $datetime)
    {
        $exdates = [];

        if (isset($vevent->EXDATE)) {
            $exdates = $vevent->EXDATE->getDateTimes();
        }

        $exdates[] = $datetime;

        if (!isset($vevent->EXDATE)) {
            $vevent->add('EXDATE', []);
        }

        $vevent->EXDATE->setDateTimes($exdates);

        return $exdates;
    }

    /**
    * Ends the repeat rule (RRULE) of a VEVENT before the given repetition
    *
    * UNTIL is inclusive and has to match the type of DTSTART (RFC 5545):
    * a date for all-day events, local time for floating events, UTC otherwise
    *
    * @param VEvent $vevent
    * @param \DateTimeImmutable $from Repetition, in UTC
    *
    * @return void
    */
    public static function endRepeatRuleBefore(VEvent $vevent, \DateTimeImmutable $from)
    {
        if (!$vevent->DTSTART->hasTime()) {
            $until = $from->modify('-1 day')->format('Ymd');
        } elseif ($vevent->DTSTART->isFloating()) {
            $until = $from->modify('-1 second')->format('Ymd\THis');
        } else {
            $until = $from->modify('-1 second')->format('Ymd\THis\Z');
        }

        $rule = $vevent->RRULE->getParts();
        unset($rule['COUNT']); // Not allowed together with UNTIL
        $rule['UNTIL'] = $until;
        $vevent->RRULE->setParts($rule);
    }

    /**
    * Reduces COUNT of the repeat rule (RRULE) of a VEVENT to the repetitions
    * that are left from the given one on
    *
    * @param VEvent $vevent
    * @param \DateTimeImmutable $from Repetition, in UTC
    *
    * @return void
    */
    public static function reduceCount(VEvent $vevent, \DateTimeImmutable $from)
    {
        $rule = $vevent->RRULE->getParts();
        if (!isset($rule['COUNT'])) {
            return;
        }

        $earlier = 0;
        foreach (new RRuleIterator($rule, $vevent->DTSTART->getDateTime()) as $date) {
            if ($date >= $from) {
                break;
            }
            $earlier++;
        }

        $rule['COUNT'] = max(1, (int) $rule['COUNT'] - $earlier);
        $vevent->RRULE->setParts($rule);
    }

    /**
    * Moves the start of a VEVENT to the given repetition. Duration, time zone
    * and type (all-day, floating) stay the same
    *
    * @param VEvent $vevent
    * @param \DateTimeImmutable $from Repetition, in UTC
    *
    * @return void
    */
    public static function moveStart(VEvent $vevent, \DateTimeImmutable $from)
    {
        $start = $vevent->DTSTART->getDateTime();

        if (isset($vevent->DTEND)) {
            $end = $vevent->DTEND->getDateTime();
            $duration = $end->getTimestamp() - $start->getTimestamp();
            $new_end = $from->modify('+' . $duration . ' seconds')->setTimezone($end->getTimezone());
            $vevent->DTEND->setDateTime($new_end, $vevent->DTEND->isFloating());
        }

        $new_start = $from->setTimezone($start->getTimezone());
        $vevent->DTSTART->setDateTime($new_start, $vevent->DTSTART->isFloating());
    }

    /**
    * Filters the additional (RDATE) and removed (EXDATE) dates of a VEVENT
    *
    * @param VEvent $vevent
    * @param callable $keep Gets a \DateTimeImmutable, returns false to remove it
    *
    * @return void
    */
    public static function filterDates(VEvent $vevent, callable $keep)
    {
        foreach (['RDATE', 'EXDATE'] as $name) {
            foreach ($vevent->select($name) as $property) {
                if (!$property instanceof DateTime) {
                    continue; // RDATE may contain periods
                }

                $dates = $property->getDateTimes();
                $remaining = array_values(array_filter($dates, $keep));

                if ($remaining === []) {
                    $vevent->remove($property);
                } elseif (count($remaining) < count($dates)) {
                    $property->setDateTimes($remaining);
                }
            }
        }
    }

    /**
    * Removes the recurrence exceptions of the given repetition and all
    * following ones from a VCALENDAR
    *
    * @param \Sabre\VObject\Component\VCalendar $vcalendar
    * @param \DateTimeImmutable $from
    *
    * @return void
    */
    public static function removeExceptionsFrom(VCalendar $vcalendar, \DateTimeImmutable $from)
    {
        foreach ($vcalendar->select('VEVENT') as $vevent) {
            $recurrence_id = $vevent->{'RECURRENCE-ID'};

            if ($recurrence_id !== null && $recurrence_id->getDateTime() >= $from) {
                $vcalendar->remove($vevent);
            }
        }
    }
}
