<?php

namespace AgenDAV\Controller\Calendars;

/*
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

use AgenDAV\CalDAV\Resource\Calendar;
use AgenDAV\CalDAV\Resource\CalendarObject;
use AgenDAV\Controller\JSONController;
use AgenDAV\Event\VObjectEvent;
use AgenDAV\Exception\ElementModified;
use AgenDAV\Uuid;
use AgenDAV\Version;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Sabre\VObject\Component\VCalendar;
use Sabre\VObject\Component\VEvent;
use Sabre\VObject\ParseException;
use Sabre\VObject\Reader;
use Symfony\Component\HttpFoundation\ParameterBag;

/**
 * Imports the events of an .ics file into a calendar
 *
 * The browser sends the file content as text, it is only parsed in memory and
 * never stored. Each event is saved as a new calendar object:
 *
 * - Attendees, organizer and METHOD are removed, the CalDAV server would
 *   send invitations to the attendees otherwise
 * - Only reminders that show a message are kept, no email or program alarms
 * - The object name is derived from the UID, the UID comes from the file
 *   and may contain characters like "/". Importing the same file twice
 *   skips the events that exist already.
 *
 * Admins can disable it with the setting calendar.import and limit it with
 * calendar.import.max_size and calendar.import.max_events.
 */
class Import extends JSONController
{
    protected function validateInput(ParameterBag $input)
    {
        return $this->hasStrings($input, ['calendar', 'ics'])
            && $this->isServerPath($input->get('calendar'));
    }

    protected function execute(
        ParameterBag $input,
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        $translator = $this->container->get('translator');

        if ($this->container->get('calendar.import') !== true) {
            return $this->generateException($response, $translator->trans('messages.error_denied'), 403);
        }

        $ics = $input->get('ics');
        $max_size = (int) $this->container->get('calendar.import.max_size');
        if (strlen($ics) > $max_size) {
            return $this->generateException(
                $response,
                $translator->trans('messages.error_import_too_large', ['%size' => $this->megabytes($max_size)])
            );
        }

        $calendar = $this->client->getCalendarByUrl($input->get('calendar'));
        if (!$calendar->isWritable()) {
            return $this->generateException($response, $translator->trans('messages.error_calendar_readonly'), 403);
        }

        try {
            $source = Reader::read($ics, Reader::OPTION_FORGIVING | Reader::OPTION_IGNORE_INVALID_LINES);
        } catch (ParseException $exception) {
            return $this->generateException($response, $translator->trans('messages.error_import_invalid'));
        }
        if (!$source instanceof VCalendar) {
            return $this->generateException($response, $translator->trans('messages.error_import_invalid'));
        }

        $events = $this->groupEventsByUid($source);

        // Tasks and journal entries are not imported
        $skipped = count($source->getComponents())
            - count($source->select('VTIMEZONE'))
            - count($source->select('VEVENT'));

        $max_events = (int) $this->container->get('calendar.import.max_events');
        if (count($events) > $max_events) {
            return $this->generateException(
                $response,
                $translator->trans('messages.error_import_too_many', ['%count' => $max_events])
            );
        }

        // Many events take a while. Save and close the session first, its
        // lock would block the other requests of the user meanwhile.
        $this->container->get('session')->save();

        $imported = 0;
        $failed = 0;
        $attendees_removed = 0;
        $timezones = $source->select('VTIMEZONE');

        foreach ($events as $uid => $vevents) {
            $vcalendar = new VCalendar();
            $vcalendar->PRODID = '-//AgenDAV//AgenDAV ' . Version::V . '//EN';
            foreach ($timezones as $vtimezone) {
                $vcalendar->add(clone $vtimezone);
            }

            $had_attendees = false;
            foreach ($vevents as $vevent) {
                $had_attendees = $this->removePrivateData($vevent) || $had_attendees;
                $vcalendar->add($vevent);
            }

            $object = CalendarObject::generateOnCalendar($calendar, sha1($uid));
            $object->setEvent(new VObjectEvent($vcalendar));

            try {
                $this->client->uploadCalendarObject($object);
                $imported++;
                if ($had_attendees) {
                    $attendees_removed++;
                }
            } catch (ElementModified $exception) {
                // An event with this UID exists already, for example from an earlier import
                $skipped++;
            } catch (\AgenDAV\Exception $exception) {
                $this->container->get('monolog')->warning(
                    'Import of event ' . $uid . ' into ' . $calendar->getUrl() . ' failed: '
                    . $exception->getMessage()
                );
                $failed++;
            }
        }

        return $this->generateSuccess($response, [
            'imported' => $imported,
            'skipped' => $skipped,
            'failed' => $failed,
            'attendees_removed' => $attendees_removed,
        ]);
    }

    /**
    * Events of the file by UID: a recurring event with its changed
    * repetitions shares one UID and is saved as one calendar object.
    *
    * @return array<string, VEvent[]>
    */
    protected function groupEventsByUid(VCalendar $source): array
    {
        $events = [];

        foreach ($source->select('VEVENT') as $component) {
            $vevent = clone $component;
            if (!isset($vevent->UID) || (string) $vevent->UID === '') {
                $vevent->UID = Uuid::generate();
            }

            $events[(string) $vevent->UID][] = $vevent;
        }

        return $events;
    }

    /**
    * Removes attendees, organizer and reminders other than a message
    *
    * @return bool true if the event had attendees or an organizer
    */
    protected function removePrivateData(VEvent $vevent): bool
    {
        $had_attendees = isset($vevent->ATTENDEE) || isset($vevent->ORGANIZER);
        $vevent->remove('ATTENDEE');
        $vevent->remove('ORGANIZER');

        foreach ($vevent->select('VALARM') as $valarm) {
            if (strtoupper((string) $valarm->ACTION) !== 'DISPLAY') {
                $vevent->remove($valarm);
            }
        }

        return $had_attendees;
    }

    protected function megabytes(int $bytes): string
    {
        return (string) round($bytes / 1024 / 1024, 1);
    }
}
