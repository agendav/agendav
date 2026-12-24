<?php

namespace AgenDAV\Controller;

use AgenDAV\CalDAV\Resource\Calendar;
use AgenDAV\Controller\Calendars;
use AgenDAV\Controller\Event;
use AgenDAV\Data\Principal;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

/**
 * Checks status codes and response formats of the JSON API
 * (see docs/source/development/api.rst).
 */
class ApiTest extends TestCase
{
    /**
    * Input as sent by the preferences form (all values are strings)
    */
    private const PREFERENCES_FORM_INPUT = [
        'language' => 'de_DE',
        'timezone' => 'Europe/Berlin',
        'default_calendar' => '/cal/',
        'date_format' => 'dmy_dot',
        'time_format' => '24',
        'weekstart' => '1',
        'show_week_nb' => 'true',
        'show_now_indicator' => 'false',
        'hide_weekends' => 'false',
        'list_days' => '14',
        'default_view' => 'week',
        'color_scheme' => 'dark',
        'working_hours_start' => '08:00',
        'working_hours_end' => '24:00',
        'default_reminder_count' => '15',
        'default_reminder_unit' => 'minutes',
    ];

    private ?array $savedPreferences = null;

    public static function controllersWithRequiredInput(): array
    {
        return [
            'calendar create' => [Calendars\Create::class, 'POST'],
            'calendar save' => [Calendars\Save::class, 'POST'],
            'calendar delete' => [Calendars\Delete::class, 'POST'],
            'event listing' => [Event\Listing::class, 'GET'],
            'event definition' => [Event\Definition::class, 'GET'],
            'event save' => [Event\Save::class, 'POST'],
            'event delete' => [Event\Delete::class, 'POST'],
            'event drop' => [Event\Drop::class, 'POST'],
            'event resize' => [Event\Resize::class, 'POST'],
        ];
    }

    /**
    * @dataProvider controllersWithRequiredInput
    */
    public function testMissingInputReturnsExceptionEnvelope(string $controllerClass, string $method)
    {
        $container = $this->makeContainer($this->createMock(\AgenDAV\CalDAV\Client::class));
        $controller = new $controllerClass($container);

        $response = $controller->__invoke($this->makeRequest($method, []), $this->makeResponse());

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame('application/json', $response->getHeaderLine('Content-Type'));
        $this->assertSame(['result' => 'EXCEPTION', 'message' => 'Translated'], $this->decode($response));
    }

    /**
    * Minimal valid input per endpoint
    */
    private static function validInputs(): array
    {
        return [
            'calendar create' => [Calendars\Create::class, 'POST', [
                'displayname' => 'Work',
                'calendar_color' => '#3a89c9',
            ]],
            'calendar save' => [Calendars\Save::class, 'POST', [
                'calendar' => '/cal/',
                'displayname' => 'Work',
                'calendar_color' => '#3a89c9',
            ]],
            'calendar delete' => [Calendars\Delete::class, 'POST', [
                'calendar' => '/cal/',
            ]],
            'event listing' => [Event\Listing::class, 'GET', [
                'calendar' => '/cal/',
                'timezone' => 'UTC',
                'start' => '2026-11-01',
                'end' => '2026-12-01',
            ]],
            'event definition' => [Event\Definition::class, 'GET', [
                'calendar' => '/cal/',
                'uid' => 'uid1',
                'timezone' => 'UTC',
            ]],
            'event create' => [Event\Save::class, 'POST', [
                'calendar' => '/cal/',
                'summary' => 'Meeting',
                'timezone' => 'UTC',
                'start' => '2026-11-23T10:00:00.000Z',
                'end' => '2026-11-23T11:00:00.000Z',
            ]],
            'event modify' => [Event\Save::class, 'POST', [
                'uid' => 'uid1',
                'calendar' => '/cal/',
                'summary' => 'Meeting',
                'timezone' => 'UTC',
                'start' => '2026-11-23T10:00:00.000Z',
                'end' => '2026-11-23T11:00:00.000Z',
                'etag' => '"e1"',
                'original_calendar' => '/cal/',
            ]],
            'event delete' => [Event\Delete::class, 'POST', [
                'calendar' => '/cal/',
                'uid' => 'uid1',
                'href' => '/cal/uid1.ics',
                'etag' => '"e1"',
            ]],
            'event drop' => [Event\Drop::class, 'POST', [
                'calendar' => '/cal/',
                'timezone' => 'UTC',
                'uid' => 'uid1',
                'delta' => '30',
                'was_allday' => 'false',
                'allday' => 'false',
            ]],
            'event resize' => [Event\Resize::class, 'POST', [
                'calendar' => '/cal/',
                'timezone' => 'UTC',
                'uid' => 'uid1',
                'delta' => '30',
            ]],
        ];
    }

    public static function requiredFields(): array
    {
        $cases = [];
        foreach (self::validInputs() as $name => [$controllerClass, $method, $input]) {
            foreach (array_keys($input) as $field) {
                if ($name === 'event modify' && $field === 'uid') {
                    continue; // without uid it is a valid create request
                }
                $cases[$name . ' without ' . $field] = [$controllerClass, $method, $input, $field];
            }
        }

        return $cases;
    }

    /**
    * @dataProvider requiredFields
    */
    public function testEachRequiredFieldIsValidated(string $controllerClass, string $method, array $input, string $field)
    {
        $client = $this->createMock(\AgenDAV\CalDAV\Client::class);
        $client->expects($this->never())->method($this->anything());
        $controller = new $controllerClass($this->makeContainer($client));

        unset($input[$field]);
        $response = $controller->__invoke($this->makeRequest($method, $input), $this->makeResponse());

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame('EXCEPTION', $this->decode($response)['result']);
    }

    public static function invalidValues(): array
    {
        $cases = [
            'calendar create' => [
                'name not a string' => ['displayname' => ['Work']],
                'color name' => ['calendar_color' => 'blue'],
                'color too short' => ['calendar_color' => '#12345'],
                'subscribed not boolean' => ['is_subscribed' => 'maybe'],
                'subscription without http' => ['is_subscribed' => 'true', 'url' => 'ftp://example.com/cal.ics'],
                'subscription to a local file' => ['is_subscribed' => 'true', 'url' => 'file:///etc/passwd'],
                'subscription without host' => ['is_subscribed' => 'true', 'url' => 'http:cal.ics'],
                'subscription without url' => ['is_subscribed' => 'true'],
            ],
            'calendar save' => [
                'color not hex' => ['calendar_color' => '#3a89zz'],
                'owned not boolean' => ['is_owned' => 'maybe'],
                'shares not a list' => ['shares' => 'all'],
                'shares of different length' => ['shares' => ['with' => ['/principals/a/', '/principals/b/'], 'rw' => ['1']]],
                'share permission not boolean' => ['shares' => ['with' => ['/principals/a/'], 'rw' => ['maybe']]],
                'share without principal' => ['shares' => ['with' => [''], 'rw' => ['1']]],
            ],
            'calendar delete' => [
                'calendar not a string' => ['calendar' => ['/cal/']],
            ],
            'event listing' => [
                'unknown timezone' => ['timezone' => 'Mars/Olympus'],
                'start not a date' => ['start' => 'yesterday'],
                'end not a date' => ['end' => '2026-13-01'],
            ],
            'event definition' => [
                'unknown timezone' => ['timezone' => 'Mars/Olympus'],
            ],
            'event create' => [
                'summary not a string' => ['summary' => ['Meeting']],
                'unknown timezone' => ['timezone' => 'Mars/Olympus'],
                'start not a date' => ['start' => '2026-11-23 10:00'],
                'all day not boolean' => ['allday' => 'maybe'],
                'unknown class' => ['class' => 'SECRET'],
                'unknown transp' => ['transp' => 'BUSY'],
                'color name' => ['color' => 'red'],
                'invalid repeat rule' => ['rrule' => 'FREQ=SOMETIMES'],
                'invalid recurrence id' => ['recurrence_id' => 'yesterday'],
                'reminders not a list' => ['reminders' => '15 minutes'],
                'reminder count not a number' => ['reminders' => ['count' => ['ten'], 'unit' => ['minutes']]],
                'reminder count negative' => ['reminders' => ['count' => [-5], 'unit' => ['minutes']]],
                'unknown reminder unit' => ['reminders' => ['count' => ['1'], 'unit' => ['years']]],
                'reminders of different length' => ['reminders' => ['count' => ['1', '2'], 'unit' => ['days']]],
            ],
            'event delete' => [
                'invalid recurrence id' => ['recurrence_id' => 'yesterday'],
            ],
            'event drop' => [
                'unknown timezone' => ['timezone' => 'Mars/Olympus'],
                'all day not boolean' => ['allday' => 'maybe'],
                'delta not an integer' => ['delta' => '1.5'],
            ],
            'event resize' => [
                'delta not a number' => ['delta' => 'ten'],
                'invalid recurrence id' => ['recurrence_id' => 'yesterday'],
            ],
        ];

        $inputs = self::validInputs();
        $result = [];
        foreach ($cases as $name => $changes) {
            [$controllerClass, $method, $input] = $inputs[$name];
            foreach ($changes as $description => $values) {
                $result[$name . ': ' . $description] = [$controllerClass, $method, $values + $input];
            }
        }
        return $result;
    }

    /**
    * @dataProvider invalidValues
    */
    public function testInvalidValuesAreRejected(string $controllerClass, string $method, array $input)
    {
        $client = $this->createMock(\AgenDAV\CalDAV\Client::class);
        $client->expects($this->never())->method($this->anything());
        $controller = new $controllerClass($this->makeContainer($client));

        $response = $controller->__invoke($this->makeRequest($method, $input), $this->makeResponse());

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame('EXCEPTION', $this->decode($response)['result']);
    }

    public function testEventCreateAcceptsAllOptionalValues()
    {
        $uploaded = null;
        $client = $this->makeEventClient(['/cal/' => $this->makeWritableCalendar('/cal/')], $uploaded);

        $response = (new Event\Save($this->makeContainer($client)))->__invoke(
            $this->makeRequest('POST', [
                'calendar' => '/cal/',
                'summary' => 'Meeting',
                'timezone' => 'Europe/Berlin',
                'start' => '2026-11-23T10:00:00.000Z',
                'end' => '2026-11-23T11:00:00.000Z',
                'allday' => false,
                'location' => 'Room 1',
                'description' => 'Agenda',
                'class' => 'PRIVATE',
                'transp' => 'TRANSPARENT',
                'color' => '#3a89c9',
                'rrule' => 'RRULE:FREQ=WEEKLY;BYDAY=MO',
                'reminders' => ['count' => ['15', 1], 'unit' => ['minutes', 'days']],
            ]),
            $this->makeResponse()
        );

        $this->assertSame(200, $response->getStatusCode());
        $instance = $uploaded->getEvent()->getEventInstance();
        $this->assertSame('PRIVATE', $instance->getClass());
        $this->assertSame('FREQ=WEEKLY;BYDAY=MO', $instance->getRepeatRule());
        $this->assertCount(2, $instance->getReminders());
    }

    public function testEventSaveRejectsEndBeforeStart()
    {
        $client = $this->createMock(\AgenDAV\CalDAV\Client::class);
        $client->expects($this->never())->method($this->anything());

        $response = (new Event\Save($this->makeContainer($client)))->__invoke(
            $this->makeRequest('POST', [
                'calendar' => '/cal/',
                'summary' => 'Meeting',
                'timezone' => 'UTC',
                'start' => '2026-11-23T11:00:00.000Z',
                'end' => '2026-11-23T10:00:00.000Z',
            ]),
            $this->makeResponse()
        );

        $this->assertSame(400, $response->getStatusCode());
    }

    public function testEventCreateReturnsChangedCalendar()
    {
        $client = $this->makeEventClient(['/cal/' => $this->makeWritableCalendar('/cal/')]);
        $client->expects($this->once())->method('uploadCalendarObject');

        $response = (new Event\Save($this->makeContainer($client)))->__invoke(
            $this->makeRequest('POST', [
                'calendar' => '/cal/',
                'summary' => 'Meeting',
                'timezone' => 'UTC',
                'start' => '2026-11-23T10:00:00.000Z',
                'end' => '2026-11-23T11:00:00.000Z',
                'allday' => 'false',
            ]),
            $this->makeResponse()
        );

        $this->assertSame(['result' => 'SUCCESS', 'message' => '', 'data' => ['calendars' => ['/cal/']]], $this->decode($response));
    }

    public static function allDayValues(): array
    {
        return [
            'string true' => ['true', true],
            'string false' => ['false', false],
            'JSON true' => [true, true],
            'JSON false' => [false, false],
            'missing' => [null, false],
        ];
    }

    /**
    * @dataProvider allDayValues
    */
    public function testEventCreateAcceptsAllDayValues(string|bool|null $allDay, bool $expected)
    {
        $uploaded = null;
        $client = $this->makeEventClient(['/cal/' => $this->makeWritableCalendar('/cal/')], $uploaded);

        $input = [
            'calendar' => '/cal/',
            'summary' => 'Meeting',
            'timezone' => 'UTC',
            'start' => '2026-11-23T10:00:00.000Z',
            'end' => '2026-11-23T11:00:00.000Z',
        ];
        if ($allDay !== null) {
            $input['allday'] = $allDay;
        }
        (new Event\Save($this->makeContainer($client)))->__invoke(
            $this->makeRequest('POST', $input),
            $this->makeResponse()
        );

        $this->assertSame($expected, $uploaded->getEvent()->getEventInstance()->isAllDay());
    }

    public function testEventModifyReturnsChangedCalendar()
    {
        $client = $this->makeEventClient(['/cal/' => $this->makeWritableCalendar('/cal/')]);
        $client->method('fetchObjectByUid')->willReturn($this->makeEventObject('/cal/'));
        $client->expects($this->never())->method('deleteCalendarObject');

        $response = (new Event\Save($this->makeContainer($client)))->__invoke(
            $this->makeRequest('POST', $this->modifyInput('/cal/', '/cal/')),
            $this->makeResponse()
        );

        $this->assertSame(['result' => 'SUCCESS', 'message' => '', 'data' => ['calendars' => ['/cal/']]], $this->decode($response));
    }

    public function testEventMoveReturnsBothCalendars()
    {
        $client = $this->makeEventClient([
            '/old/' => $this->makeWritableCalendar('/old/'),
            '/new/' => $this->makeWritableCalendar('/new/'),
        ]);
        $client->method('fetchObjectByUid')->willReturn($this->makeEventObject('/old/'));
        $client->expects($this->once())->method('deleteCalendarObject');

        $response = (new Event\Save($this->makeContainer($client)))->__invoke(
            $this->makeRequest('POST', $this->modifyInput('/old/', '/new/')),
            $this->makeResponse()
        );

        $this->assertSame(['result' => 'SUCCESS', 'message' => '', 'data' => ['calendars' => ['/old/', '/new/']]], $this->decode($response));
    }

    public static function dropMovements(): array
    {
        return [
            'timed to timed' => ['false', 'false', 30, '2026-11-23 10:30', '2026-11-23 11:30', false],
            'timed to all day' => ['false', 'true', 0, '2026-11-23 00:00', '2026-11-24 00:00', true],
            'JSON booleans' => [false, true, 0, '2026-11-23 00:00', '2026-11-24 00:00', true],
        ];
    }

    /**
    * Booleans are accepted as strings ("true"/"false") and as JSON booleans.
    *
    * @dataProvider dropMovements
    */
    public function testEventDropMovesEventAndReturnsEtag(
        string|bool $wasAllDay,
        string|bool $allDay,
        int $delta,
        string $expectedStart,
        string $expectedEnd,
        bool $expectedAllDay
    ) {
        $uploaded = null;
        $client = $this->makeEventClient(['/cal/' => $this->makeWritableCalendar('/cal/')], $uploaded);
        $client->method('fetchObjectByUid')->willReturn($this->makeEventObject('/cal/'));

        $response = (new Event\Drop($this->makeContainer($client)))->__invoke(
            $this->makeRequest('POST', [
                'calendar' => '/cal/',
                'timezone' => 'UTC',
                'uid' => 'uid1',
                'delta' => $delta,
                'was_allday' => $wasAllDay,
                'allday' => $allDay,
            ]),
            $this->makeResponse()
        );

        $this->assertSame(['result' => 'SUCCESS', 'message' => '', 'data' => ['etag' => '"e2"']], $this->decode($response));
        $instance = $uploaded->getEvent()->getEventInstance();
        $this->assertSame($expectedStart, $instance->getStart()->format('Y-m-d H:i'));
        $this->assertSame($expectedEnd, $instance->getEnd()->format('Y-m-d H:i'));
        $this->assertSame($expectedAllDay, $instance->isAllDay());
    }

    public function testEventResizeChangesEndAndReturnsEtag()
    {
        $uploaded = null;
        $client = $this->makeEventClient(['/cal/' => $this->makeWritableCalendar('/cal/')], $uploaded);
        $client->method('fetchObjectByUid')->willReturn($this->makeEventObject('/cal/'));

        $response = (new Event\Resize($this->makeContainer($client)))->__invoke(
            $this->makeRequest('POST', [
                'calendar' => '/cal/',
                'timezone' => 'UTC',
                'uid' => 'uid1',
                'delta' => 30,
            ]),
            $this->makeResponse()
        );

        $this->assertSame(['result' => 'SUCCESS', 'message' => '', 'data' => ['etag' => '"e2"']], $this->decode($response));
        $instance = $uploaded->getEvent()->getEventInstance();
        $this->assertSame('2026-11-23 10:00', $instance->getStart()->format('Y-m-d H:i'));
        $this->assertSame('2026-11-23 11:30', $instance->getEnd()->format('Y-m-d H:i'));
    }

    public function testEventDeleteReturnsEmptyMessage()
    {
        $client = $this->makeEventClient(['/cal/' => $this->makeWritableCalendar('/cal/')]);
        $client->method('fetchObjectByUid')->willReturn($this->makeEventObject('/cal/'));
        $client->expects($this->once())->method('deleteCalendarObject');

        $response = (new Event\Delete($this->makeContainer($client)))->__invoke(
            $this->makeRequest('POST', [
                'calendar' => '/cal/',
                'uid' => 'uid1',
                'href' => '/cal/uid1.ics',
                'etag' => '"e1"',
            ]),
            $this->makeResponse()
        );

        $this->assertSame(['result' => 'SUCCESS', 'message' => '', 'data' => []], $this->decode($response));
        $this->assertStringContainsString('"data":{}', (string) $response->getBody());
    }

    public function testEventDeleteInstanceReturnsEtag()
    {
        $client = $this->makeEventClient(['/cal/' => $this->makeWritableCalendar('/cal/')]);
        $client->method('fetchObjectByUid')->willReturn($this->makeEventObject('/cal/', 'FREQ=DAILY'));
        $client->expects($this->never())->method('deleteCalendarObject');
        $client->expects($this->once())->method('uploadCalendarObject');

        $response = (new Event\Delete($this->makeContainer($client)))->__invoke(
            $this->makeRequest('POST', [
                'calendar' => '/cal/',
                'uid' => 'uid1',
                'href' => '/cal/uid1.ics',
                'etag' => '"e1"',
                'recurrence_id' => '20261124T100000Z',
            ]),
            $this->makeResponse()
        );

        $this->assertSame(['result' => 'SUCCESS', 'message' => '', 'data' => ['etag' => '"e2"']], $this->decode($response));
    }

    public function testEventDeleteFollowingEndsSeries()
    {
        $uploaded = null;
        $client = $this->createMock(\AgenDAV\CalDAV\Client::class);
        $client->method('getCalendarByUrl')->willReturn($this->makeWritableCalendar('/cal/'));
        $client->method('fetchObjectByUid')->willReturn($this->makeEventObject('/cal/', 'FREQ=DAILY'));
        $client->expects($this->never())->method('deleteCalendarObject');
        $client->expects($this->once())->method('uploadCalendarObject')->willReturnCallback(
            function ($object) use (&$uploaded) {
                $uploaded = $object;
                return new \GuzzleHttp\Psr7\Response(204, ['ETag' => '"e2"']);
            }
        );

        $response = (new Event\Delete($this->makeContainer($client)))->__invoke(
            $this->makeRequest('POST', $this->deleteFollowingInput('20261125T100000Z')),
            $this->makeResponse()
        );

        $this->assertSame(['result' => 'SUCCESS', 'message' => '', 'data' => ['etag' => '"e2"']], $this->decode($response));
        $this->assertSame('FREQ=DAILY;UNTIL=20261125T095959Z', $uploaded->getEvent()->getRepeatRule());
    }

    public function testEventDeleteFollowingFromFirstInstanceDeletesObject()
    {
        $client = $this->makeEventClient(['/cal/' => $this->makeWritableCalendar('/cal/')]);
        $client->method('fetchObjectByUid')->willReturn($this->makeEventObject('/cal/', 'FREQ=DAILY'));
        $client->expects($this->once())->method('deleteCalendarObject');
        $client->expects($this->never())->method('uploadCalendarObject');

        $response = (new Event\Delete($this->makeContainer($client)))->__invoke(
            $this->makeRequest('POST', $this->deleteFollowingInput('20261123T100000Z')),
            $this->makeResponse()
        );

        $this->assertSame(['result' => 'SUCCESS', 'message' => '', 'data' => []], $this->decode($response));
    }

    public function testEventDeleteFollowingNeedsRecurrenceId()
    {
        $client = $this->makeEventClient(['/cal/' => $this->makeWritableCalendar('/cal/')]);
        $client->expects($this->never())->method('deleteCalendarObject');
        $client->expects($this->never())->method('uploadCalendarObject');

        $response = (new Event\Delete($this->makeContainer($client)))->__invoke(
            $this->makeRequest('POST', $this->deleteFollowingInput('')),
            $this->makeResponse()
        );

        $this->assertSame(400, $response->getStatusCode());
    }

    public function testEventDefinitionReturnsSingleEventObject()
    {
        $client = $this->createMock(\AgenDAV\CalDAV\Client::class);
        $client->method('fetchObjectByUid')->willReturn($this->makeEventObject('/cal/'));

        $response = (new Event\Definition($this->makeContainer($client)))->__invoke(
            $this->makeRequest('GET', ['calendar' => '/cal/', 'uid' => 'uid1', 'timezone' => 'Europe/Berlin']),
            $this->makeResponse()
        );

        $this->assertSame(200, $response->getStatusCode());
        $body = $this->decode($response);
        $this->assertSame('/cal/uid1', $body['id']);
        $this->assertSame('uid1', $body['uid']);
        $this->assertSame('Meeting', $body['title']);
        $this->assertSame('2026-11-23T11:00:00+01:00', $body['start']);
        $this->assertFalse($body['allDay']);
    }

    public function testEventDefinitionOfFollowingInstances()
    {
        $client = $this->createMock(\AgenDAV\CalDAV\Client::class);
        $client->method('fetchObjectByUid')->willReturn($this->makeEventObject('/cal/', 'FREQ=DAILY;COUNT=5'));

        $response = (new Event\Definition($this->makeContainer($client)))->__invoke(
            $this->makeRequest('GET', [
                'calendar' => '/cal/',
                'uid' => 'uid1',
                'timezone' => 'Europe/Berlin',
                'recurrence_id' => '20261125T100000Z',
            ]),
            $this->makeResponse()
        );

        $body = $this->decode($response);
        $this->assertSame('uid1', $body['uid']);
        $this->assertSame('"e1"', $body['etag']);
        $this->assertSame('2026-11-25T11:00:00+01:00', $body['start']);
        $this->assertSame('FREQ=DAILY;COUNT=3', $body['rrule']);
    }

    public function testEventModifyFollowingSplitsSeries()
    {
        $requests = [];
        $client = $this->makeSplitClient($requests);

        $response = (new Event\Save($this->makeContainer($client)))->__invoke(
            $this->makeRequest('POST', $this->modifyFollowingInput('20261125T100000Z')),
            $this->makeResponse()
        );

        $this->assertSame(['result' => 'SUCCESS', 'message' => '', 'data' => ['calendars' => ['/old/', '/new/']]], $this->decode($response));
        $this->assertSame(['PUT', 'PUT'], array_column($requests, 0));

        [, $created, $createdEtag] = $requests[0];
        $instance = $created->getEvent()->getEventInstance();
        $this->assertStringStartsWith('/new/', $created->getUrl());
        $this->assertNull($createdEtag);
        $this->assertNotSame('uid1', $created->getEvent()->getUid());
        $this->assertSame('Renamed', $instance->getSummary());
        $this->assertSame('2026-11-25 12:00', $instance->getStart()->format('Y-m-d H:i'));
        $this->assertSame('FREQ=DAILY;COUNT=3', $instance->getRepeatRule());
        $this->assertNull($instance->getRecurrenceId());

        [, $ended, $endedEtag] = $requests[1];
        $this->assertSame('/old/uid1.ics', $ended->getUrl());
        $this->assertSame('"e1"', $endedEtag);
        $this->assertSame('Meeting', $ended->getEvent()->getEventInstance()->getSummary());
        $this->assertSame('FREQ=DAILY;UNTIL=20261125T095959Z', $ended->getEvent()->getRepeatRule());
    }

    public function testEventModifyFollowingFromFirstInstanceReplacesSeries()
    {
        $requests = [];
        $client = $this->makeSplitClient($requests);

        (new Event\Save($this->makeContainer($client)))->__invoke(
            $this->makeRequest('POST', $this->modifyFollowingInput('20261123T100000Z')),
            $this->makeResponse()
        );

        $this->assertSame(['PUT', 'DELETE'], array_column($requests, 0));
        $this->assertSame('/old/uid1.ics', $requests[1][1]->getUrl());
    }

    public static function splitErrors(): array
    {
        return [
            'series changed meanwhile: new event is removed' => [
                new \AgenDAV\Exception\ElementModified('changed'), 412, ['PUT', 'PUT', 'DELETE'],
            ],
            'unclear state: new event is kept' => [
                new \AgenDAV\Exception\ConnectionProblem('down'), 503, ['PUT', 'PUT'],
            ],
        ];
    }

    /**
    * @dataProvider splitErrors
    */
    public function testEventModifyFollowingErrors(\Exception $exception, int $status, array $expected)
    {
        $requests = [];
        $client = $this->makeSplitClient($requests, $exception);

        $response = (new Event\Save($this->makeContainer($client)))->__invoke(
            $this->makeRequest('POST', $this->modifyFollowingInput('20261125T100000Z')),
            $this->makeResponse()
        );

        $this->assertSame($status, $response->getStatusCode());
        $this->assertSame($expected, array_column($requests, 0));
        if (isset($requests[2])) {
            $this->assertSame($requests[0][1], $requests[2][1]);
        }
    }

    public function testEventModifyFollowingNeedsRecurrenceId()
    {
        $requests = [];
        $response = (new Event\Save($this->makeContainer($this->makeSplitClient($requests))))->__invoke(
            $this->makeRequest('POST', $this->modifyFollowingInput('')),
            $this->makeResponse()
        );

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame([], $requests);
    }

    public function testEventDefinitionRejectsFullUrl()
    {
        $client = $this->createMock(\AgenDAV\CalDAV\Client::class);
        $client->expects($this->never())->method('fetchObjectByUid');

        foreach (['https://evil.example/cal/', '//evil.example/cal/'] as $url) {
            $response = (new Event\Definition($this->makeContainer($client)))->__invoke(
                $this->makeRequest('GET', ['calendar' => $url, 'uid' => 'uid1', 'timezone' => 'Europe/Berlin']),
                $this->makeResponse()
            );

            $this->assertSame(400, $response->getStatusCode(), $url);
        }
    }

    public static function exceptionMapping(): array
    {
        return [
            'permission denied' => [new \AgenDAV\Exception\PermissionDenied('denied'), 403, 'EXCEPTION'],
            'not found' => [new \AgenDAV\Exception\NotFound('missing'), 404, 'EXCEPTION'],
            'element modified' => [new \AgenDAV\Exception\ElementModified('changed'), 412, 'EXCEPTION'],
            'connection problem' => [new \AgenDAV\Exception\ConnectionProblem('down'), 503, 'ERROR'],
            'unexpected CalDAV status' => [new \AgenDAV\Exception('teapot'), 500, 'ERROR'],
            'internal error' => [new \RuntimeException('boom'), 500, 'ERROR'],
        ];
    }

    /**
    * @dataProvider exceptionMapping
    */
    public function testExceptionsAreMappedToEnvelope(\Exception $exception, int $status, string $result)
    {
        $client = $this->createMock(\AgenDAV\CalDAV\Client::class);
        $client->method('deleteCalendar')->willThrowException($exception);

        $controller = new Calendars\Delete($this->makeContainer($client));
        $response = $controller->__invoke(
            $this->makeRequest('POST', ['calendar' => '/cal/']),
            $this->makeResponse()
        );

        $this->assertSame($status, $response->getStatusCode());
        $this->assertSame(['result' => $result, 'message' => 'Translated'], $this->decode($response));
    }

    public function testRejectedCredentialsEndTheSession()
    {
        $client = $this->createMock(\AgenDAV\CalDAV\Client::class);
        $client->method('deleteCalendar')
            ->willThrowException(new \AgenDAV\Exception\NotAuthenticated('rejected'));
        $session = $this->createMock(\Symfony\Component\HttpFoundation\Session\SessionInterface::class);
        $session->expects($this->once())->method('invalidate');

        $controller = new Calendars\Delete($this->makeContainer($client, ['session' => $session]));
        $response = $controller->__invoke(
            $this->makeRequest('POST', ['calendar' => '/cal/']),
            $this->makeResponse()
        );

        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame(['result' => 'EXCEPTION', 'message' => 'Translated'], $this->decode($response));
    }

    public function testSuccessReturnsSuccessEnvelope()
    {
        $client = $this->createMock(\AgenDAV\CalDAV\Client::class);
        $client->expects($this->once())->method('deleteCalendar');

        $controller = new Calendars\Delete($this->makeContainer($client));
        $response = $controller->__invoke(
            $this->makeRequest('POST', ['calendar' => '/cal/']),
            $this->makeResponse()
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(['result' => 'SUCCESS', 'message' => '', 'data' => ['calendar' => '/cal/']], $this->decode($response));
    }

    public function testCalendarListingReturnsPlainArray()
    {
        $calendar = new Calendar('/cal/', [Calendar::DISPLAYNAME => 'Default']);
        $calendar->setOwner(new Principal('/principals/test/'));
        $calendar->setWritable(true);

        $finder = $this->createMock(\AgenDAV\CalendarFinder::class);
        $finder->method('getCalendars')->willReturn([$calendar]);

        $container = $this->makeContainer(
            $this->createMock(\AgenDAV\CalDAV\Client::class),
            ['calendar.finder' => $finder]
        );
        $response = (new Calendars\Listing($container))->__invoke(
            $this->makeRequest('GET', []),
            $this->makeResponse()
        );

        $this->assertSame(200, $response->getStatusCode());
        $body = $this->decode($response);
        $this->assertSame([0], array_keys($body));
        $this->assertSame(
            [
                'url', 'calendar', 'displayname', 'color', 'order', 'ctag', 'is_owned',
                'is_shared', 'is_subscribed', 'owner', 'writable', 'shares',
            ],
            array_keys($body[0])
        );
        $this->assertSame('/cal/', $body[0]['url']);
        $this->assertTrue($body[0]['is_owned']);
        $this->assertTrue($body[0]['writable']);
    }

    public function testEventListingReturnsPlainArray()
    {
        $client = $this->createMock(\AgenDAV\CalDAV\Client::class);
        $client->method('fetchObjectsOnCalendar')->willReturn([]);

        $response = (new Event\Listing($this->makeContainer($client)))->__invoke(
            $this->makeRequest('GET', [
                'calendar' => '/cal/',
                'timezone' => 'Europe/Berlin',
                'start' => '2026-11-01',
                'end' => '2026-12-01',
            ]),
            $this->makeResponse()
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame([], $this->decode($response));
        $this->assertNotSame('', $response->getHeaderLine('X-Fetch-Time'));
        $this->assertNotSame('', $response->getHeaderLine('X-Parse-Time'));
    }

    public function testEventListingRejectsFullUrl()
    {
        $client = $this->createMock(\AgenDAV\CalDAV\Client::class);
        $client->expects($this->never())->method('fetchObjectsOnCalendar');

        foreach (['https://evil.example/cal/', '//evil.example/cal/'] as $url) {
            $response = (new Event\Listing($this->makeContainer($client)))->__invoke(
                $this->makeRequest('GET', [
                    'calendar' => $url,
                    'timezone' => 'Europe/Berlin',
                    'start' => '2026-11-01',
                    'end' => '2026-12-01',
                ]),
                $this->makeResponse()
            );

            $this->assertSame(400, $response->getStatusCode(), $url);
        }
    }

    public function testEventListingAcceptsFullUrlForSubscription()
    {
        $client = $this->createMock(\AgenDAV\CalDAV\Client::class);
        $client->expects($this->once())->method('fetchObjectsOnSubscribedCalendar')->willReturn([]);

        $response = (new Event\Listing($this->makeContainer($client)))->__invoke(
            $this->makeRequest('GET', [
                'calendar' => 'https://example.com/feed.ics',
                'is_subscribed' => 'true',
                'timezone' => 'Europe/Berlin',
                'start' => '2026-11-01',
                'end' => '2026-12-01',
            ]),
            $this->makeResponse()
        );

        $this->assertSame(200, $response->getStatusCode());
    }

    public function testEventListingSavesSessionBeforeFetching()
    {
        $calls = [];
        $session = $this->createMock(\Symfony\Component\HttpFoundation\Session\SessionInterface::class);
        $session->method('save')->willReturnCallback(function () use (&$calls) {
            $calls[] = 'save';
        });
        $client = $this->createMock(\AgenDAV\CalDAV\Client::class);
        $client->method('fetchObjectsOnCalendar')->willReturnCallback(function () use (&$calls) {
            $calls[] = 'fetch';
            return [];
        });

        (new Event\Listing($this->makeContainer($client, ['session' => $session])))->__invoke(
            $this->makeRequest('GET', [
                'calendar' => '/cal/',
                'timezone' => 'Europe/Berlin',
                'start' => '2026-11-01',
                'end' => '2026-12-01',
            ]),
            $this->makeResponse()
        );

        $this->assertSame(['save', 'fetch'], $calls);
    }

    public function testEventListingDeniedReturnsExceptionEnvelope()
    {
        $client = $this->createMock(\AgenDAV\CalDAV\Client::class);
        $client->method('fetchObjectsOnCalendar')
            ->willThrowException(new \AgenDAV\Exception\PermissionDenied('denied'));

        $response = (new Event\Listing($this->makeContainer($client)))->__invoke(
            $this->makeRequest('GET', [
                'calendar' => '/cal/',
                'timezone' => 'Europe/Berlin',
                'start' => '2026-11-01',
                'end' => '2026-12-01',
            ]),
            $this->makeResponse()
        );

        $this->assertSame(403, $response->getStatusCode());
        $this->assertSame(['result' => 'EXCEPTION', 'message' => 'Translated'], $this->decode($response));
    }

    public function testPrincipalSearchWithoutTermReturnsEmptyArray()
    {
        $container = $this->createMock(ContainerInterface::class);
        $response = (new Principals($container))->search(
            $this->makeRequest('GET', []),
            $this->makeResponse()
        );

        $this->assertSame('application/json', $response->getHeaderLine('Content-Type'));
        $this->assertSame([], $this->decode($response));
    }

    public function testPrincipalSearchReturnsPlainArray()
    {
        $principal = new Principal('/principals/demo/');
        $principal->setDisplayName('Demo');
        $principal->setEmail('demo@example.com');

        $repository = $this->createMock(\AgenDAV\Repositories\PrincipalsRepository::class);
        $repository->method('search')->with('dem')->willReturn([$principal]);

        $container = $this->makeContainer(
            $this->createMock(\AgenDAV\CalDAV\Client::class),
            ['principals.repository' => $repository]
        );
        $response = (new Principals($container))->search(
            $this->makeRequest('GET', ['term' => 'dem']),
            $this->makeResponse()
        );

        $this->assertSame(
            [['url' => '/principals/demo/', 'displayname' => 'Demo', 'email' => 'demo@example.com']],
            $this->decode($response)
        );
    }

    public function testPreferencesSaveStoresFormInput()
    {
        $response = $this->savePreferences(self::PREFERENCES_FORM_INPUT);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(
            [
                'language' => 'de_DE',
                'timezone' => 'Europe/Berlin',
                'date_format' => 'dmy_dot',
                'time_format' => '24',
                'weekstart' => 1,
                'default_calendar' => '/cal/',
                'show_week_nb' => true,
                'show_now_indicator' => false,
                'list_days' => 14,
                'default_view' => 'week',
                'default_reminder' => ['count' => 15, 'unit' => 'minutes'],
                'hide_weekends' => false,
                'working_hours_start' => '08:00',
                'working_hours_end' => '24:00',
                'color_scheme' => 'dark',
            ],
            $this->savedPreferences
        );
    }

    public function testPreferencesSaveAcceptsJsonValues()
    {
        $this->savePreferences(array_merge(self::PREFERENCES_FORM_INPUT, [
            'show_week_nb' => true,
            'show_now_indicator' => true,
            'hide_weekends' => true,
            'weekstart' => 0,
            'list_days' => 31,
            'default_reminder_count' => 2,
        ]));

        $this->assertSame(0, $this->savedPreferences['weekstart']);
        $this->assertSame(31, $this->savedPreferences['list_days']);
        $this->assertSame(['count' => 2, 'unit' => 'minutes'], $this->savedPreferences['default_reminder']);

        $this->assertTrue($this->savedPreferences['show_week_nb']);
        $this->assertTrue($this->savedPreferences['show_now_indicator']);
        $this->assertTrue($this->savedPreferences['hide_weekends']);
    }

    public function testPreferencesSaveAcceptsMissingOptionalValues()
    {
        $input = self::PREFERENCES_FORM_INPUT;
        unset(
            $input['show_now_indicator'],
            $input['hide_weekends'],
            $input['list_days'],
            $input['default_view'],
            $input['color_scheme'],
            $input['working_hours_start'],
            $input['working_hours_end'],
            $input['default_reminder_count']
        );

        $this->savePreferences($input);

        $this->assertFalse($this->savedPreferences['show_now_indicator']);
        $this->assertFalse($this->savedPreferences['hide_weekends']);
        $this->assertNull($this->savedPreferences['list_days']);
        $this->assertNull($this->savedPreferences['default_view']);
        $this->assertNull($this->savedPreferences['color_scheme']);
        $this->assertNull($this->savedPreferences['working_hours_start']);
        $this->assertNull($this->savedPreferences['working_hours_end']);
        $this->assertNull($this->savedPreferences['default_reminder']);
    }

    public static function preferencesRequiredFields(): array
    {
        return [
            ['language'], ['timezone'], ['default_calendar'], ['date_format'],
            ['time_format'], ['weekstart'], ['show_week_nb'],
        ];
    }

    /**
    * @dataProvider preferencesRequiredFields
    */
    public function testPreferencesSaveRejectsMissingRequiredField(string $field)
    {
        $input = self::PREFERENCES_FORM_INPUT;
        unset($input[$field]);

        $response = $this->savePreferences($input);

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame('EXCEPTION', $this->decode($response)['result']);
        $this->assertNull($this->savedPreferences);
    }

    public static function preferencesInvalidValues(): array
    {
        return [
            'unknown language' => ['language', 'xx'],
            'unknown timezone' => ['timezone', 'Mars/Olympus'],
            'default calendar not a string' => ['default_calendar', ['/cal/']],
            'unknown date format' => ['date_format', 'y-m-d'],
            'unknown time format' => ['time_format', '23'],
            'unknown weekstart' => ['weekstart', '3'],
            'week numbers not boolean' => ['show_week_nb', 'maybe'],
            'now indicator not boolean' => ['show_now_indicator', 'maybe'],
            'hide weekends not boolean' => ['hide_weekends', 'maybe'],
            'unknown list days' => ['list_days', '10'],
            'list days not a number' => ['list_days', 'many'],
            'unknown view' => ['default_view', 'year'],
            'unknown color scheme' => ['color_scheme', 'blue'],
            'working hours start 24:00' => ['working_hours_start', '24:00'],
            'working hours end 00:00' => ['working_hours_end', '00:00'],
            'working hours not full hour' => ['working_hours_start', '08:30'],
            'reminder count not a number' => ['default_reminder_count', 'ten'],
            'unknown reminder unit' => ['default_reminder_unit', 'years'],
        ];
    }

    /**
    * @dataProvider preferencesInvalidValues
    */
    public function testPreferencesSaveRejectsInvalidValue(string $field, mixed $value)
    {
        $input = self::PREFERENCES_FORM_INPUT;
        $input[$field] = $value;

        $response = $this->savePreferences($input);

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame('EXCEPTION', $this->decode($response)['result']);
        $this->assertNull($this->savedPreferences);
    }

    public function testPreferencesSaveReturnsPreferencesWithDefaults()
    {
        $input = self::PREFERENCES_FORM_INPUT;
        unset($input['color_scheme']);

        $response = $this->savePreferences($input);

        $body = $this->decode($response);
        $this->assertSame('SUCCESS', $body['result']);
        $this->assertSame('Europe/Berlin', $body['data']['preferences']['timezone']);
        $this->assertSame('light', $body['data']['preferences']['color_scheme']);
    }

    public function testConfigReturnsSettingsPreferencesAndToken()
    {
        $userContext = new \AgenDAV\UserContext();
        $userContext->setPreferences(new \AgenDAV\Data\Preferences(['timezone' => 'Europe/Berlin']));

        $csrfManager = $this->createMock(\Symfony\Component\Security\Csrf\CsrfTokenManagerInterface::class);
        $csrfManager->method('getToken')->with('secret')
            ->willReturn(new \Symfony\Component\Security\Csrf\CsrfToken('secret', 'token-value'));

        $routeParser = $this->createMock(\Slim\Interfaces\RouteParserInterface::class);
        $routeParser->method('urlFor')->with('calendar')->willReturn('/agendav/');

        $services = [
            \Slim\Interfaces\RouteParserInterface::class => $routeParser,
            \AgenDAV\UserContext::class => $userContext,
            'csrf.manager' => $csrfManager,
            'csrf.secret' => 'secret',
            'calendar.sharing' => true,
            'calendar.subscriptions' => false,
            'calendar.export' => true,
            'calendar.import' => true,
            'calendar.import.max_size' => 2097152,
            'calendar.colors' => ['3a89c9', '#ff0000'],
            'caldav.baseurl.public' => '',
            'calendar.read_only' => false,
            'calendar.kiosk_mode' => false,
            'calendar.start_hidden' => true,
        ];
        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')->willReturnCallback(fn (string $id) => $services[$id]);

        $response = (new Config($container))->__invoke($this->makeRequest('GET', []), $this->makeResponse());

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('application/json', $response->getHeaderLine('Content-Type'));
        $body = $this->decode($response);
        $this->assertSame(['config', 'preferences', 'csrf_token'], array_keys($body));
        // Fixed list, so new settings (and secrets) are not exposed by accident
        $this->assertSame(
            [
                'base_url', 'base_app_url', 'agendav_version',
				'enable_calendar_sharing_acl', 'enable_calendar_sharing_webdav', 'enable_calendar_sharing',
                'enable_calendar_subscriptions', 'enable_calendar_export',
                'enable_calendar_import', 'calendar_import_max_size',
                'calendar_colors', 'default_calendar_color',
                'caldav_public_base_url', 'calendar_read_only', 'calendar_kiosk_mode',
                'calendar_start_hidden',
            ],
            array_keys($body['config'])
        );
        $this->assertSame('/agendav/', $body['config']['base_app_url']);
        $this->assertSame('/agendav', $body['config']['base_url']);
        $this->assertSame(['#3a89c9', '#ff0000'], $body['config']['calendar_colors']);
        $this->assertSame('#3a89c9', $body['config']['default_calendar_color']);
        $this->assertTrue($body['config']['calendar_start_hidden']);
        $this->assertSame('', $body['config']['caldav_public_base_url']);
        $this->assertSame('Europe/Berlin', $body['preferences']['timezone']);
        $this->assertSame('token-value', $body['csrf_token']);
    }

    public static function translationLanguages(): array
    {
        return [
            'complete language' => [
                ['labels.today' => 'Heute', 'labels.save' => 'Speichern'],
                ['labels.today' => 'Heute', 'labels.save' => 'Speichern'],
            ],
            'missing message falls back to English' => [
                ['labels.today' => 'Heute'],
                ['labels.today' => 'Heute', 'labels.save' => 'Save'],
            ],
            'empty language falls back to English' => [
                [],
                ['labels.today' => 'Today', 'labels.save' => 'Save'],
            ],
        ];
    }

    /**
    * @dataProvider translationLanguages
    */
    public function testTranslationsReturnLanguageWithEnglishFallback(array $germanMessages, array $expected)
    {
        $response = $this->requestTranslations('de_DE', $germanMessages);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('application/json', $response->getHeaderLine('Content-Type'));
        $this->assertSame($expected, $this->decode($response));
    }

    public function testTranslationsForUnknownLanguageReturn404()
    {
        $response = $this->requestTranslations('doesnotexist', []);

        $this->assertSame(404, $response->getStatusCode());
        $this->assertSame('', (string) $response->getBody());
    }

    public function testTranslationsAreCached()
    {
        $response = $this->requestTranslations('de_DE', []);

        $this->assertSame('public, max-age=31536000, immutable', $response->getHeaderLine('Cache-Control'));
    }

    public function testNoStoreKeepsCacheControlSetByController()
    {
        $handler = $this->createMock(\Psr\Http\Server\RequestHandlerInterface::class);
        $handler->method('handle')->willReturn(
            $this->makeResponse()->withHeader('Cache-Control', 'public, max-age=60')
        );

        $response = (new \AgenDAV\Middleware\NoStoreMiddleware())->process($this->makeRequest('GET', []), $handler);

        $this->assertSame('public, max-age=60', $response->getHeaderLine('Cache-Control'));
    }

    public function testNoStoreIsDefault()
    {
        $handler = $this->createMock(\Psr\Http\Server\RequestHandlerInterface::class);
        $handler->method('handle')->willReturn($this->makeResponse());

        $response = (new \AgenDAV\Middleware\NoStoreMiddleware())->process($this->makeRequest('GET', []), $handler);

        $this->assertSame('no-store, max-age=0', $response->getHeaderLine('Cache-Control'));
    }

    private function requestTranslations(string $language, array $germanMessages): ResponseInterface
    {
        $translator = $this->createMock(\Symfony\Component\Translation\Translator::class);
        $translator->method('getCatalogue')->willReturnMap([
            ['de_DE', new \Symfony\Component\Translation\MessageCatalogue('de_DE', ['messages' => $germanMessages])],
            ['en', new \Symfony\Component\Translation\MessageCatalogue('en', ['messages' => [
                'labels.today' => 'Today',
                'labels.save' => 'Save',
            ]])],
        ]);

        $services = [
            'translator' => $translator,
            'languages' => ['en' => 'English', 'de_DE' => 'Deutsch'],
        ];
        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')->willReturnCallback(fn (string $id) => $services[$id]);

        return (new Translations($container))->__invoke(
            $this->makeRequest('GET', []),
            $this->makeResponse(),
            $language
        );
    }

    /**
    * Posts $input to Preferences\Save, the saved preferences end up in
    * $this->savedPreferences
    */
    private function savePreferences(array $input): ResponseInterface
    {
        $preferences = new \AgenDAV\Data\Preferences(['timezone' => 'UTC']);
        $userContext = new \AgenDAV\UserContext();
        $userContext->setPreferences($preferences);

        $repository = $this->createMock(\AgenDAV\Repositories\PreferencesRepository::class);
        $repository->method('save')->willReturnCallback(function ($username, $saved) {
            $this->savedPreferences = $saved->getAll();
        });
        $repository->method('userPreferences')->willReturnCallback(function () use ($preferences) {
            $preferences->addDefaults(['color_scheme' => 'light']);
            return $preferences;
        });

        $container = $this->makeContainer($this->createMock(\AgenDAV\CalDAV\Client::class), [
            \AgenDAV\UserContext::class => $userContext,
            'preferences.repository' => $repository,
            'languages' => ['en' => 'English', 'de_DE' => 'Deutsch'],
        ]);

        return (new Preferences\Save($container))->__invoke(
            $this->makeRequest('POST', $input),
            $this->makeResponse()
        );
    }

    private function makeWritableCalendar(string $url): Calendar
    {
        $calendar = new Calendar($url);
        $calendar->setWritable(true);
        return $calendar;
    }

    /**
    * CalDAV client mock for event writes. Uploads answer with ETag "e2",
    * the uploaded object is stored in $uploaded.
    */
    private function makeEventClient(array $calendarsByUrl, &$uploaded = null): \AgenDAV\CalDAV\Client
    {
        $client = $this->createMock(\AgenDAV\CalDAV\Client::class);
        $client->method('getCalendarByUrl')->willReturnCallback(fn ($url) => $calendarsByUrl[$url]);
        $client->method('uploadCalendarObject')->willReturnCallback(
            function ($object) use (&$uploaded) {
                $uploaded = $object;
                return new \GuzzleHttp\Psr7\Response(201, ['ETag' => '"e2"']);
            }
        );
        return $client;
    }

    /**
    * Event "Meeting" on 2026-11-23 10:00-11:00 UTC with UID uid1.
    */
    private function makeEventObject(string $calendarUrl, ?string $rrule = null): \AgenDAV\CalDAV\Resource\CalendarObject
    {
        $builder = new \AgenDAV\Event\Builder\VObjectBuilder(new \DateTimeZone('UTC'));
        $event = $builder->createEvent('uid1');
        $input = [
            'summary' => 'Meeting',
            'start' => '2026-11-23T10:00:00.000Z',
            'end' => '2026-11-23T11:00:00.000Z',
            'allday' => 'false',
        ];
        if ($rrule !== null) {
            $input['rrule'] = $rrule;
        }
        $event->storeInstance($builder->createEventInstanceWithInput($event, $input));

        $object = new \AgenDAV\CalDAV\Resource\CalendarObject($calendarUrl . 'uid1.ics', $event);
        $object->setEtag('"e1"');
        return $object;
    }

    private function deleteFollowingInput(string $recurrenceId): array
    {
        return [
            'calendar' => '/cal/',
            'uid' => 'uid1',
            'href' => '/cal/uid1.ics',
            'etag' => '"e1"',
            'recurrence_id' => $recurrenceId,
            'following' => true,
        ];
    }

    private function modifyFollowingInput(string $recurrenceId): array
    {
        return [
            'recurrence_id' => $recurrenceId,
            'following' => true,
            'rrule' => 'RRULE:FREQ=DAILY;COUNT=3',
            'start' => '2026-11-25T12:00:00.000Z',
            'end' => '2026-11-25T13:00:00.000Z',
        ] + $this->modifyInput('/old/', '/new/');
    }

    /**
    * Client with a daily series in /old/, collects all write requests as
    * [method, object, etag]
    *
    * @param \Exception|null $seriesError Thrown when the existing series is saved
    */
    private function makeSplitClient(array &$requests, ?\Exception $seriesError = null): \AgenDAV\CalDAV\Client
    {
        $client = $this->createMock(\AgenDAV\CalDAV\Client::class);
        $client->method('getCalendarByUrl')->willReturnCallback(fn ($url) => $this->makeWritableCalendar($url));
        $client->method('fetchObjectByUid')->willReturn($this->makeEventObject('/old/', 'FREQ=DAILY;COUNT=5'));
        $client->method('uploadCalendarObject')->willReturnCallback(
            function ($object) use (&$requests, $seriesError) {
                $requests[] = ['PUT', $object, $object->getEtag()];
                if ($seriesError !== null && $object->getUrl() === '/old/uid1.ics') {
                    throw $seriesError;
                }
                return new \GuzzleHttp\Psr7\Response(201);
            }
        );
        $client->method('deleteCalendarObject')->willReturnCallback(
            function ($object) use (&$requests) {
                $requests[] = ['DELETE', $object, $object->getEtag()];
                return new \GuzzleHttp\Psr7\Response(204);
            }
        );
        return $client;
    }

    private function modifyInput(string $originalCalendar, string $calendar): array
    {
        return [
            'uid' => 'uid1',
            'calendar' => $calendar,
            'original_calendar' => $originalCalendar,
            'summary' => 'Renamed',
            'timezone' => 'UTC',
            'start' => '2026-11-23T10:00:00.000Z',
            'end' => '2026-11-23T11:00:00.000Z',
            'allday' => 'false',
            'etag' => '"e1"',
        ];
    }

    private function makeContainer(\AgenDAV\CalDAV\Client $client, array $services = []): ContainerInterface
    {
        $translator = $this->createMock(\Symfony\Component\Translation\Translator::class);
        $translator->method('trans')->willReturn('Translated');

        $session = $this->createMock(\Symfony\Component\HttpFoundation\Session\SessionInterface::class);
        $session->method('get')->willReturn('/principals/test/');

        $fractal = new \League\Fractal\Manager();
        $fractal->setSerializer(new \League\Fractal\Serializer\DataArraySerializer());

        $services += [
            'caldav.client' => $client,
            'translator' => $translator,
            'calendar.read_only' => false,
            'session' => $session,
            'subscriptions.repository' => $this->createMock(\AgenDAV\Repositories\SubscriptionsRepository::class),
            'monolog' => $this->createMock(\Psr\Log\LoggerInterface::class),
            'fractal' => $fractal,
            'event.builder' => new \AgenDAV\Event\Builder\VObjectBuilder(new \DateTimeZone('UTC')),
        ];

        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')->willReturnCallback(fn (string $id) => $services[$id]);

        return $container;
    }

    private function makeRequest(string $method, array $params): ServerRequestInterface
    {
        $request = (new ServerRequestFactory())->createServerRequest($method, '/test');
        if ($method === 'GET') {
            return $request->withQueryParams($params);
        }
        return $request->withParsedBody($params);
    }

    private function makeResponse(): ResponseInterface
    {
        return (new ResponseFactory())->createResponse();
    }

    private function decode(ResponseInterface $response): array
    {
        return json_decode((string) $response->getBody(), true);
    }
}
