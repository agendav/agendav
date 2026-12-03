<?php

namespace AgenDAV\Controller\Event;

use AgenDAV\CalDAV\Resource\CalendarObject;
use AgenDAV\Event\Parser\VObjectParser;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Sabre\VObject\Reader;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

class ExportTest extends TestCase
{
    // A weekly series with one changed repetition, attendees and reminders
    private function makeObject(): CalendarObject
    {
        $ics = 'BEGIN:VCALENDAR' . PHP_EOL
            . 'VERSION:2.0' . PHP_EOL
            . 'PRODID:-//Test//EN' . PHP_EOL
            . 'METHOD:REQUEST' . PHP_EOL
            . 'BEGIN:VEVENT' . PHP_EOL
            . 'UID:uid1' . PHP_EOL
            . 'DTSTAMP:20260101T000000Z' . PHP_EOL
            . 'DTSTART:20260601T100000Z' . PHP_EOL
            . 'RRULE:FREQ=WEEKLY' . PHP_EOL
            . 'SUMMARY:Team meeting' . PHP_EOL
            . 'LOCATION:Room 3' . PHP_EOL
            . 'ORGANIZER:mailto:boss@example.com' . PHP_EOL
            . 'ATTENDEE:mailto:alice@example.com' . PHP_EOL
            . 'BEGIN:VALARM' . PHP_EOL
            . 'ACTION:DISPLAY' . PHP_EOL
            . 'TRIGGER:-PT15M' . PHP_EOL
            . 'END:VALARM' . PHP_EOL
            . 'END:VEVENT' . PHP_EOL
            . 'BEGIN:VEVENT' . PHP_EOL
            . 'UID:uid1' . PHP_EOL
            . 'DTSTAMP:20260101T000000Z' . PHP_EOL
            . 'RECURRENCE-ID:20260608T100000Z' . PHP_EOL
            . 'DTSTART:20260608T120000Z' . PHP_EOL
            . 'SUMMARY:Team meeting (moved)' . PHP_EOL
            . 'ATTENDEE:mailto:alice@example.com' . PHP_EOL
            . 'END:VEVENT' . PHP_EOL
            . 'END:VCALENDAR' . PHP_EOL;

        return new CalendarObject('/cal/uid1.ics', (new VObjectParser())->parse($ics));
    }

    private function invoke(array $query, ?CalendarObject $object = null)
    {
        $client = $this->createMock(\AgenDAV\CalDAV\Client::class);
        $client->method('fetchObjectByUid')->willReturn($object);

        $translator = $this->createMock(\Symfony\Component\Translation\Translator::class);
        $translator->method('trans')->willReturn('Translated');

        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')->willReturnMap([
            ['caldav.client', $client],
            ['translator', $translator],
            ['calendar.read_only', false],
        ]);

        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/events/export')
            ->withQueryParams($query);

        return (new Export($container))->__invoke($request, (new ResponseFactory())->createResponse());
    }

    public function testExportContainsTheSeriesWithoutPrivateData()
    {
        $response = $this->invoke(['calendar' => '/cal/', 'uid' => 'uid1'], $this->makeObject());

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringStartsWith('text/calendar', $response->getHeaderLine('Content-Type'));
        $this->assertSame(
            'attachment; filename="Team-meeting.ics"',
            $response->getHeaderLine('Content-Disposition')
        );

        $vcalendar = Reader::read((string) $response->getBody());
        $this->assertNull($vcalendar->METHOD);
        $this->assertCount(2, $vcalendar->select('VEVENT'));
        foreach ($vcalendar->select('VEVENT') as $vevent) {
            $this->assertSame('uid1', (string) $vevent->UID);
            $this->assertNull($vevent->ATTENDEE);
            $this->assertNull($vevent->ORGANIZER);
            $this->assertNull($vevent->VALARM);
        }
        $this->assertSame('Room 3', (string) $vcalendar->VEVENT->LOCATION);
        $this->assertSame('FREQ=WEEKLY', (string) $vcalendar->VEVENT->RRULE);
    }

    public function testExportRequiresUid()
    {
        $response = $this->invoke(['calendar' => '/cal/']);

        $this->assertSame(400, $response->getStatusCode());
    }

    public function testExportRejectsFullUrl()
    {
        foreach (['https://evil.example/cal/', '//evil.example/cal/'] as $url) {
            $response = $this->invoke(['calendar' => $url, 'uid' => 'uid1']);

            $this->assertSame(400, $response->getStatusCode(), $url);
        }
    }
}
