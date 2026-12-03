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
use AgenDAV\Controller\JSONController;
use AgenDAV\Version;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Sabre\VObject\Component\VCalendar;
use Sabre\VObject\ParseException;
use Sabre\VObject\Reader;
use Symfony\Component\HttpFoundation\ParameterBag;

/**
 * Downloads all events of a calendar as one .ics file
 *
 * Admins can disable it with the setting calendar.export.
 */
class Export extends JSONController
{
    protected $method = 'GET';

    protected function validateInput(ParameterBag $input)
    {
        return $this->isServerPath($input->get('calendar'));
    }

    protected function execute(
        ParameterBag $input,
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        if ($this->container->get('calendar.export') !== true) {
            return $this->generateException(
                $response,
                $this->container->get('translator')->trans('messages.error_denied'),
                403
            );
        }

        $calendar = $this->client->getCalendarByUrl($input->get('calendar'));

        // A large calendar takes a while. Save and close the session first,
        // its lock would block the other requests of the user meanwhile.
        $this->container->get('session')->save();

        $export = new VCalendar();
        $export->PRODID = '-//AgenDAV//AgenDAV ' . Version::V . '//EN';

        // Calendar name, used by Apple Calendar, Google and Thunderbird on import
        $displayname = (string) $calendar->getProperty(Calendar::DISPLAYNAME);
        if ($displayname !== '') {
            $export->{'X-WR-CALNAME'} = $displayname;
        }

        $timezone_ids = [];
        foreach ($this->client->fetchAllCalendarData($calendar) as $calendar_data) {
            // Each object is parsed once, as forgiving as the event parser
            try {
                $vcalendar = Reader::read(
                    $calendar_data,
                    Reader::OPTION_FORGIVING | Reader::OPTION_IGNORE_INVALID_LINES
                );
            } catch (ParseException $exception) {
                $this->container->get('monolog')->warning(
                    'Export skipped an unreadable object on ' . $calendar->getUrl()
                    . ': ' . $exception->getMessage()
                );
                continue;
            }

            foreach ($vcalendar->select('VTIMEZONE') as $vtimezone) {
                $tzid = (string) $vtimezone->TZID;
                if (isset($timezone_ids[$tzid])) {
                    continue;
                }
                $timezone_ids[$tzid] = true;
                $export->add(clone $vtimezone);
            }
            foreach ($vcalendar->select('VEVENT') as $vevent) {
                $export->add(clone $vevent);
            }
        }

        $response->getBody()->write($export->serialize());

        return $response
            ->withHeader('Content-Type', 'text/calendar; charset=utf-8')
            ->withHeader(
                'Content-Disposition',
                'attachment; filename="' . $this->buildFilename($calendar) . '"'
            );
    }

    /**
    * Calendar name for the download, only safe characters
    */
    protected function buildFilename(Calendar $calendar): string
    {
        $name = (string) $calendar->getProperty(Calendar::DISPLAYNAME);
        $name = preg_replace('/[^A-Za-z0-9_-]+/', '-', $name);
        $name = trim($name, '-');

        if ($name === '') {
            $name = 'calendar';
        }

        return $name . '.ics';
    }
}
