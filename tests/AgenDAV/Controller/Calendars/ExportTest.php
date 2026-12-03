<?php

namespace AgenDAV\Controller\Calendars;

use AgenDAV\CalDAV\Resource\Calendar;
use AgenDAV\CalDAV\Resource\CalendarObject;
use AgenDAV\Event\Parser\VObjectParser;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Sabre\VObject\Reader;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

class ExportTest extends TestCase
{
    private function makeObject(string $uid): CalendarObject
    {
        $ics = 'BEGIN:VCALENDAR' . PHP_EOL
            . 'VERSION:2.0' . PHP_EOL
            . 'PRODID:-//Test//EN' . PHP_EOL
            . 'BEGIN:VTIMEZONE' . PHP_EOL
            . 'TZID:Europe/Berlin' . PHP_EOL
            . 'BEGIN:STANDARD' . PHP_EOL
            . 'DTSTART:19701025T030000' . PHP_EOL
            . 'TZOFFSETFROM:+0200' . PHP_EOL
            . 'TZOFFSETTO:+0100' . PHP_EOL
            . 'END:STANDARD' . PHP_EOL
            . 'END:VTIMEZONE' . PHP_EOL
            . 'BEGIN:VEVENT' . PHP_EOL
            . 'UID:' . $uid . PHP_EOL
            . 'DTSTAMP:20260101T000000Z' . PHP_EOL
            . 'DTSTART;TZID=Europe/Berlin:20260601T100000' . PHP_EOL
            . 'SUMMARY:Event ' . $uid . PHP_EOL
            . 'END:VEVENT' . PHP_EOL
            . 'END:VCALENDAR' . PHP_EOL;

        $event = (new VObjectParser())->parse($ics);
        return new CalendarObject('/cal/' . $uid . '.ics', $event);
    }

    private function invoke(array $query, ?Calendar $calendar = null, array $objects = [])
    {
        $client = $this->createMock(\AgenDAV\CalDAV\Client::class);
        $client->method('getCalendarByUrl')->willReturn($calendar);
        $client->method('fetchAllObjectsOnCalendar')->willReturn($objects);

        $translator = $this->createMock(\Symfony\Component\Translation\Translator::class);
        $translator->method('trans')->willReturn('Invalid input');

        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')->willReturnMap([
            ['caldav.client', $client],
            ['translator', $translator],
            ['calendar.read_only', false],
        ]);

        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/calendars/export')
            ->withQueryParams($query);

        return (new Export($container))->__invoke($request, (new ResponseFactory())->createResponse());
    }

    public function testExportMergesEventsAndTimezones()
    {
        $calendar = new Calendar('/cal/', [Calendar::DISPLAYNAME => 'Work "Team" / 2026']);
        $objects = [$this->makeObject('uid1'), $this->makeObject('uid2')];

        $response = $this->invoke(['calendar' => '/cal/'], $calendar, $objects);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringStartsWith('text/calendar', $response->getHeaderLine('Content-Type'));
        $this->assertSame(
            'attachment; filename="Work-Team-2026.ics"',
            $response->getHeaderLine('Content-Disposition')
        );

        $vcalendar = Reader::read((string) $response->getBody());
        $this->assertCount(2, $vcalendar->select('VEVENT'));
        $this->assertCount(1, $vcalendar->select('VTIMEZONE'));
    }

    public function testExportFallsBackToDefaultFilename()
    {
        $response = $this->invoke(['calendar' => '/cal/'], new Calendar('/cal/'));

        $this->assertSame(
            'attachment; filename="calendar.ics"',
            $response->getHeaderLine('Content-Disposition')
        );
    }

    public function testExportRejectsFullUrl()
    {
        $response = $this->invoke(['calendar' => 'https://attacker.example/cal/']);

        $this->assertSame(400, $response->getStatusCode());
    }

    public function testExportRejectsProtocolRelativeUrl()
    {
        $response = $this->invoke(['calendar' => '//attacker.example/cal/']);

        $this->assertSame(400, $response->getStatusCode());
    }
}
