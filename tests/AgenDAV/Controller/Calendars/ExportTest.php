<?php

namespace AgenDAV\Controller\Calendars;

use AgenDAV\CalDAV\Resource\Calendar;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Sabre\VObject\Reader;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

class ExportTest extends TestCase
{
    private function makeCalendarData(string $uid): string
    {
        return 'BEGIN:VCALENDAR' . PHP_EOL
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
    }

    private function invoke(
        array $query,
        ?Calendar $calendar = null,
        array $calendar_data = [],
        bool $enabled = true
    ) {
        $client = $this->createMock(\AgenDAV\CalDAV\Client::class);
        $client->method('getCalendarByUrl')->willReturn($calendar);
        $client->method('fetchAllCalendarData')->willReturn($calendar_data);

        $translator = $this->createMock(\Symfony\Component\Translation\Translator::class);
        $translator->method('trans')->willReturn('Translated');

        $session = $this->createMock(\Symfony\Component\HttpFoundation\Session\SessionInterface::class);
        $monolog = $this->createMock(\Psr\Log\LoggerInterface::class);

        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')->willReturnMap([
            ['caldav.client', $client],
            ['translator', $translator],
            ['session', $session],
            ['monolog', $monolog],
            ['calendar.read_only', false],
            ['calendar.export', $enabled],
        ]);

        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/calendars/export')
            ->withQueryParams($query);

        return (new Export($container))->__invoke($request, (new ResponseFactory())->createResponse());
    }

    public function testExportMergesEventsAndTimezones()
    {
        $calendar = new Calendar('/cal/', [Calendar::DISPLAYNAME => 'Work "Team" / 2026']);
        $calendar_data = [$this->makeCalendarData('uid1'), $this->makeCalendarData('uid2')];

        $response = $this->invoke(['calendar' => '/cal/'], $calendar, $calendar_data);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringStartsWith('text/calendar', $response->getHeaderLine('Content-Type'));
        $this->assertSame(
            'attachment; filename="Work-Team-2026.ics"',
            $response->getHeaderLine('Content-Disposition')
        );

        $vcalendar = Reader::read((string) $response->getBody());
        $this->assertCount(2, $vcalendar->select('VEVENT'));
        $this->assertCount(1, $vcalendar->select('VTIMEZONE'));
        $this->assertSame('Work "Team" / 2026', (string) $vcalendar->{'X-WR-CALNAME'});
    }

    public function testExportSkipsUnreadableObjects()
    {
        $calendar_data = ['not an iCalendar object', $this->makeCalendarData('uid1')];

        $response = $this->invoke(['calendar' => '/cal/'], new Calendar('/cal/'), $calendar_data);

        $this->assertSame(200, $response->getStatusCode());
        $vcalendar = Reader::read((string) $response->getBody());
        $this->assertCount(1, $vcalendar->select('VEVENT'));
    }

    public function testExportFallsBackToDefaultFilename()
    {
        $response = $this->invoke(['calendar' => '/cal/'], new Calendar('/cal/'));

        $this->assertSame(
            'attachment; filename="calendar.ics"',
            $response->getHeaderLine('Content-Disposition')
        );
        $vcalendar = Reader::read((string) $response->getBody());
        $this->assertNull($vcalendar->{'X-WR-CALNAME'});
    }

    public function testExportIsDeniedWhenDisabled()
    {
        $response = $this->invoke(['calendar' => '/cal/'], new Calendar('/cal/'), [], false);

        $this->assertSame(403, $response->getStatusCode());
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
