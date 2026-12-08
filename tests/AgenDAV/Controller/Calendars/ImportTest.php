<?php

namespace AgenDAV\Controller\Calendars;

use AgenDAV\CalDAV\Resource\Calendar;
use AgenDAV\CalDAV\Resource\CalendarObject;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Sabre\VObject\Reader;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

class ImportTest extends TestCase
{
    /** @var CalendarObject[] Uploaded objects */
    private array $uploaded = [];

    private \Psr\Log\LoggerInterface&\PHPUnit\Framework\MockObject\MockObject $logger;

    protected function setUp(): void
    {
        $this->logger = $this->createMock(\Psr\Log\LoggerInterface::class);
    }

    private function makeIcs(string ...$components): string
    {
        return 'BEGIN:VCALENDAR' . PHP_EOL
            . 'VERSION:2.0' . PHP_EOL
            . 'PRODID:-//Test//EN' . PHP_EOL
            . 'METHOD:REQUEST' . PHP_EOL
            . implode('', $components)
            . 'END:VCALENDAR' . PHP_EOL;
    }

    private function makeEvent(string $uid, string $extra = ''): string
    {
        return 'BEGIN:VEVENT' . PHP_EOL
            . ($uid === '' ? '' : 'UID:' . $uid . PHP_EOL)
            . 'DTSTAMP:20260101T000000Z' . PHP_EOL
            . 'DTSTART:20260601T100000Z' . PHP_EOL
            . 'SUMMARY:Event ' . $uid . PHP_EOL
            . $extra
            . 'END:VEVENT' . PHP_EOL;
    }

    private function invoke(
        array $body,
        bool $writable = true,
        array $settings = [],
        ?\Throwable $upload_exception = null,
        string $controller_class = Import::class
    ) {
        $calendar = new Calendar('/cal/');
        $calendar->setWritable($writable);

        $client = $this->createMock(\AgenDAV\CalDAV\Client::class);
        $client->method('getCalendarByUrl')->willReturn($calendar);
        $client->method('uploadCalendarObject')->willReturnCallback(
            function (CalendarObject $object) use ($upload_exception) {
                if ($upload_exception !== null) {
                    throw $upload_exception;
                }
                $this->uploaded[] = $object;
                return null;
            }
        );

        $translator = $this->createMock(\Symfony\Component\Translation\Translator::class);
        $translator->method('trans')->willReturnArgument(0);

        $settings += [
            'calendar.import' => true,
            'calendar.import.max_size' => 2097152,
            'calendar.import.max_events' => 1000,
        ];

        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')->willReturnMap([
            ['caldav.client', $client],
            ['translator', $translator],
            ['session', $this->createMock(\Symfony\Component\HttpFoundation\Session\SessionInterface::class)],
            ['monolog', $this->logger],
            ['calendar.read_only', false],
            ['calendar.import', $settings['calendar.import']],
            ['calendar.import.max_size', $settings['calendar.import.max_size']],
            ['calendar.import.max_events', $settings['calendar.import.max_events']],
        ]);

        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/calendars/import')
            ->withParsedBody($body);

        $response = (new $controller_class($container))->__invoke($request, (new ResponseFactory())->createResponse());
        return [$response, json_decode((string) $response->getBody(), true)];
    }

    public function testImportSavesEachEventWithItsRepetitions()
    {
        $ics = $this->makeIcs(
            $this->makeEvent('uid1', 'RRULE:FREQ=WEEKLY' . PHP_EOL),
            $this->makeEvent('uid1', 'RECURRENCE-ID:20260608T100000Z' . PHP_EOL),
            $this->makeEvent('uid2'),
            'BEGIN:VTODO' . PHP_EOL . 'UID:task1' . PHP_EOL . 'END:VTODO' . PHP_EOL
        );

        [$response, $body] = $this->invoke(['calendar' => '/cal/', 'ics' => $ics]);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(
            ['imported' => 2, 'skipped' => 1, 'failed' => 0, 'attendees_removed' => 0],
            $body['data']
        );
        $this->assertCount(2, $this->uploaded);
        $this->assertSame('/cal/' . sha1('uid1') . '.ics', $this->uploaded[0]->getUrl());
        $this->assertNull($this->uploaded[0]->getEtag());

        $series = Reader::read($this->uploaded[0]->getRenderedEvent());
        $this->assertCount(2, $series->select('VEVENT'));
        $this->assertNull($series->METHOD);
    }

    public function testImportSavesRepetitionWithoutSeriesAsSingleEvent()
    {
        $ics = $this->makeIcs($this->makeEvent('uid1', 'RECURRENCE-ID:20260608T100000Z' . PHP_EOL));

        $this->logger->expects($this->once())->method('info')->with(
            $this->stringContains('repetition without its recurring event'),
            $this->callback(fn ($context) => $context['uid'] === 'uid1'
                && $context['recurrence_id'] === '20260608T100000Z')
        );

        [, $body] = $this->invoke(['calendar' => '/cal/', 'ics' => $ics]);

        $this->assertSame(1, $body['data']['imported']);
        $this->assertSame('/cal/' . sha1('uid1-20260608T100000Z') . '.ics', $this->uploaded[0]->getUrl());

        $vevent = Reader::read($this->uploaded[0]->getRenderedEvent())->VEVENT;
        $this->assertNull($vevent->{'RECURRENCE-ID'});
        $this->assertSame('uid1-20260608T100000Z', (string) $vevent->UID);
    }

    public function testImportSavesRepetitionsWithoutSeriesSeparately()
    {
        $ics = $this->makeIcs(
            $this->makeEvent('uid1', 'RECURRENCE-ID:20260608T100000Z' . PHP_EOL),
            $this->makeEvent('uid1', 'RECURRENCE-ID:20260615T100000Z' . PHP_EOL)
        );

        $this->logger->expects($this->exactly(2))->method('info');

        [, $body] = $this->invoke(['calendar' => '/cal/', 'ics' => $ics]);

        $this->assertSame(2, $body['data']['imported']);
        $this->assertNotSame($this->uploaded[0]->getUrl(), $this->uploaded[1]->getUrl());
    }

    public function testImportKeepsRepetitionWithoutSeriesWhenConversionIsOff()
    {
        $ics = $this->makeIcs($this->makeEvent('uid1', 'RECURRENCE-ID:20260608T100000Z' . PHP_EOL));

        $this->logger->expects($this->never())->method('info');

        $this->invoke(['calendar' => '/cal/', 'ics' => $ics], true, [], null, ImportWithoutConversion::class);

        $vevent = Reader::read($this->uploaded[0]->getRenderedEvent())->VEVENT;
        $this->assertSame('20260608T100000Z', (string) $vevent->{'RECURRENCE-ID'});
        $this->assertSame('uid1', (string) $vevent->UID);
    }

    public function testImportRemovesAttendeesAndUnsafeReminders()
    {
        $extra = 'ORGANIZER:mailto:boss@example.com' . PHP_EOL
            . 'ATTENDEE:mailto:alice@example.com' . PHP_EOL
            . 'BEGIN:VALARM' . PHP_EOL . 'ACTION:EMAIL' . PHP_EOL . 'TRIGGER:-PT15M' . PHP_EOL . 'END:VALARM' . PHP_EOL
            . 'BEGIN:VALARM' . PHP_EOL . 'ACTION:DISPLAY' . PHP_EOL . 'TRIGGER:-PT5M' . PHP_EOL . 'END:VALARM' . PHP_EOL;
        $ics = $this->makeIcs($this->makeEvent('uid1', $extra));

        [, $body] = $this->invoke(['calendar' => '/cal/', 'ics' => $ics]);

        $this->assertSame(1, $body['data']['attendees_removed']);
        $vevent = Reader::read($this->uploaded[0]->getRenderedEvent())->VEVENT;
        $this->assertNull($vevent->ATTENDEE);
        $this->assertNull($vevent->ORGANIZER);
        $this->assertCount(1, $vevent->select('VALARM'));
        $this->assertSame('DISPLAY', (string) $vevent->VALARM->ACTION);
    }

    public function testImportNamesObjectsByUidHash()
    {
        $ics = $this->makeIcs($this->makeEvent('../../other/evil'));

        $this->invoke(['calendar' => '/cal/', 'ics' => $ics]);

        $this->assertSame('/cal/' . sha1('../../other/evil') . '.ics', $this->uploaded[0]->getUrl());
    }

    public function testImportAddsMissingUid()
    {
        $ics = $this->makeIcs($this->makeEvent(''), $this->makeEvent(''));

        [, $body] = $this->invoke(['calendar' => '/cal/', 'ics' => $ics]);

        // Two events without UID stay two events
        $this->assertSame(2, $body['data']['imported']);
        $this->assertNotSame($this->uploaded[0]->getUrl(), $this->uploaded[1]->getUrl());
    }

    public function testImportCountsExistingEventsAsSkipped()
    {
        $ics = $this->makeIcs($this->makeEvent('uid1'));

        [, $body] = $this->invoke(
            ['calendar' => '/cal/', 'ics' => $ics],
            true,
            [],
            new \AgenDAV\Exception\ElementModified('exists')
        );

        $this->assertSame(['imported' => 0, 'skipped' => 1, 'failed' => 0, 'attendees_removed' => 0], $body['data']);
    }

    public function testImportCountsOtherErrorsAsFailed()
    {
        $ics = $this->makeIcs($this->makeEvent('uid1'));

        [, $body] = $this->invoke(
            ['calendar' => '/cal/', 'ics' => $ics],
            true,
            [],
            new \AgenDAV\Exception\PermissionDenied('denied')
        );

        $this->assertSame(1, $body['data']['failed']);
    }

    public function testImportRejectsTooLargeFile()
    {
        $ics = $this->makeIcs($this->makeEvent('uid1'));

        [$response, $body] = $this->invoke(
            ['calendar' => '/cal/', 'ics' => $ics],
            true,
            ['calendar.import.max_size' => 10]
        );

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame('messages.error_import_too_large', $body['message']);
        $this->assertSame([], $this->uploaded);
    }

    public function testImportRejectsTooManyEvents()
    {
        $ics = $this->makeIcs($this->makeEvent('uid1'), $this->makeEvent('uid2'));

        [$response, $body] = $this->invoke(
            ['calendar' => '/cal/', 'ics' => $ics],
            true,
            ['calendar.import.max_events' => 1]
        );

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame('messages.error_import_too_many', $body['message']);
        $this->assertSame([], $this->uploaded);
    }

    public function testImportRejectsInvalidFile()
    {
        [$response, $body] = $this->invoke(['calendar' => '/cal/', 'ics' => 'not an ics file']);

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame('messages.error_import_invalid', $body['message']);
    }

    public function testImportRejectsReadOnlyCalendar()
    {
        [$response] = $this->invoke(['calendar' => '/cal/', 'ics' => $this->makeIcs($this->makeEvent('uid1'))], false);

        $this->assertSame(403, $response->getStatusCode());
        $this->assertSame([], $this->uploaded);
    }

    public function testImportIsDeniedWhenDisabled()
    {
        [$response] = $this->invoke(
            ['calendar' => '/cal/', 'ics' => $this->makeIcs($this->makeEvent('uid1'))],
            true,
            ['calendar.import' => false]
        );

        $this->assertSame(403, $response->getStatusCode());
    }

    public function testImportRejectsFullUrl()
    {
        foreach (['https://evil.example/cal/', '//evil.example/cal/'] as $url) {
            [$response] = $this->invoke(['calendar' => $url, 'ics' => $this->makeIcs($this->makeEvent('uid1'))]);

            $this->assertSame(400, $response->getStatusCode(), $url);
        }
    }
}

class ImportWithoutConversion extends Import
{
    protected const CONVERT_REPETITIONS_WITHOUT_SERIES = false;
}
