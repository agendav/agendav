<?php

namespace AgenDAV\Controller\Event;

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
use AgenDAV\Controller\JSONController;
use AgenDAV\Version;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Sabre\VObject\Component\VCalendar;
use Sabre\VObject\Reader;
use Symfony\Component\HttpFoundation\ParameterBag;

/**
 * Downloads one event as .ics file, to share it with someone else
 *
 * Exactly one event: the event with this UID, with all repetitions and
 * their exceptions. Private data is removed: reminders, attendees and
 * the organizer.
 */
class Export extends JSONController
{
    protected $method = 'GET';

    protected function validateInput(ParameterBag $input)
    {
        return $this->hasStrings($input, ['calendar', 'uid'])
            && $this->isServerPath($input->get('calendar'));
    }

    protected function execute(
        ParameterBag $input,
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        $uid = $input->get('uid');
        $object = $this->client->fetchObjectByUid(new Calendar($input->get('calendar')), $uid);
        $source = Reader::read($object->getRenderedEvent());

        $export = new VCalendar();
        $export->PRODID = '-//AgenDAV//AgenDAV ' . Version::V . '//EN';

        foreach ($source->select('VTIMEZONE') as $vtimezone) {
            $export->add(clone $vtimezone);
        }

        $summary = '';
        foreach ($source->select('VEVENT') as $vevent) {
            // Only this event, even if the object contains others
            if ((string) $vevent->UID !== $uid) {
                continue;
            }

            $vevent = clone $vevent;
            $vevent->remove('VALARM');
            $vevent->remove('ATTENDEE');
            $vevent->remove('ORGANIZER');
            $export->add($vevent);

            // File name from the series, not from a changed repetition
            if (!isset($vevent->{'RECURRENCE-ID'})) {
                $summary = (string) $vevent->SUMMARY;
            }
        }

        return $this->icsDownload($response, $export, $summary, 'event');
    }
}
