<?php

namespace AgenDAV\Event;

use Sabre\VObject\Component\VCalendar;
use Sabre\VObject\Component\VEvent;
use PHPUnit\Framework\TestCase;
use Mockery as m;

class VObjectEventTest extends TestCase
{
    use \Sabre\VObject\PHPUnitAssertions;

    protected $vcalendar;

    protected $vevent;

    public static $rrule = 'FREQ=DAILY;COUNT=4';

    public function setUp(): void
    {
        $this->vcalendar = new VCalendar;
        // MYPROPERTY is a sample property used to check if our code copies
        // all unhandled properties to new instances
        $this->vevent = $this->vcalendar->add('VEVENT', [
            'UID' => '123456',
            'SUMMARY' => 'Initial event instance',
            'COLOR' => 'peachpuff',
            'MYPROPERTY' => 'Check',
        ]);
    }

    public function testDefaultConstruct()
    {
        $event = new VObjectEvent($this->vcalendar);

        $this->assertFalse($event->isRecurrent());
        $this->assertEquals('123456', $event->getUid());
    }

    public function testSetUidWhenAlreadySet()
    {
        $this->expectException(\LogicException::class);
        $event = new VObjectEvent($this->vcalendar);
        $event->setUid('9876');
    }

    public function testSetUidOnEmptyVCalendar()
    {
        unset($this->vcalendar->VEVENT);
        $event = new VObjectEvent($this->vcalendar);
        $event->setUid('9876');
        $this->assertEquals('9876', $event->getUid());
    }

    public function testGetRepeatRule()
    {
        $this->vevent->RRULE = self::$rrule;
        $event = new VObjectEvent($this->vcalendar);

        $this->assertTrue($event->isRecurrent());
        $this->assertEquals(self::$rrule, $event->getRepeatRule());
    }

    public function testExpand()
    {
        $now = new \DateTimeImmutable('2016-12-06 20:32:00');
        $this->vevent->DTSTART = $now;
        $this->vevent->RRULE = self::$rrule;
        $event = new VObjectEvent($this->vcalendar);

        // Use a period that contains all instances
        $start = $now->modify('-1 day');
        $end = $now->modify('+10 days');

        $instances = $event->expand($start, $end);

        $this->assertContainsOnlyInstancesOf(
            '\AgenDAV\Event\VObjectEventInstance',
            $instances
        );
        // COUNT=4
        $this->assertCount(4, $instances);

        // Make sure all properties match
        foreach ($instances as $index => $instance) {
            $this->assertEquals($event->getUid(), $instance->getUid());
            $this->assertEquals(self::$rrule, $instance->getRepeatRule());

            $this->assertFalse(
                $instance->hasExceptions(),
                'Expand passes wrong hasExceptions status on events with no exceptions'
            );

            // First instances doesn't have a RECURRENCE-ID
            if ($index > 0) {
                $this->assertNotNull(
                    $instance->getRecurrenceId(),
                    'RECURRENCE-ID is not set for expanded instances'
                );
            }
        }
    }

    public function testExpandWithExceptions()
    {
        $datetime = new \DateTimeImmutable('2015-07-02 13:29:00', new \DateTimeZone('Europe/Madrid'));
        $exception = $this->generateRecurrentEventWithTimeZone($datetime);
        $datetime_exception = $datetime->modify('+1 day');

        $event = new VObjectEvent($this->vcalendar);

        // Use a period that contains all instances
        $start = $datetime->modify('-1 day');
        $end = $datetime->modify('+10 days');

        $instances = $event->expand($start, $end);

        // Make sure all properties match
        foreach ($instances as $instance) {
            $this->assertTrue(
                $instance->hasExceptions(),
                'Expand passes wrong hasExceptions status on events with exceptions'
            );
        }
    }

    public function testHasExceptionsOnNonRecurrentEvent()
    {
        $event = new VObjectEvent($this->vcalendar);

        $this->assertFalse(
            $event->hasExceptions(),
            'Non-recurrent events should return false for hasExceptions()'
        );
    }

    public function testHasExceptionsRecurrentEventNoExceptions()
    {
        $this->vevent->RRULE = self::$rrule;
        $event = new VObjectEvent($this->vcalendar);

        $this->assertFalse(
            $event->hasExceptions(),
            'Recurrent event with no exceptions is wrongly detected as "with exceptions"'
        );
    }

    public function testIsException()
    {
        $this->vevent->RRULE = self::$rrule;
        $this->vcalendar->add('VEVENT', [
            'RECURRENCE-ID' => '20150110T092100Z',
        ]);

        $event = new VObjectEvent($this->vcalendar);
        $recurrence_id = RecurrenceId::buildFromString('20150110T092100Z');
        $this->assertTrue($event->isException($recurrence_id));

        $this->assertTrue($event->hasExceptions(), 'Exceptions are not detected by hasExceptions');
    }

    public function testIsExceptionWithNullRecurrenceId()
    {
        $this->vevent->RRULE = self::$rrule;
        $vevent = $this->vcalendar->add('VEVENT', [
            'RECURRENCE-ID' => '20150413T143500',
        ]);

        $event = new VObjectEvent($this->vcalendar);
        $this->assertFalse($event->isException(null));
    }

    public function testIsExceptionWithTimeZone()
    {
        $this->vevent->RRULE = self::$rrule;
        $vevent = $this->vcalendar->add('VEVENT', [
            'RECURRENCE-ID' => '20150413T143500',
        ]);

        $vevent->{'RECURRENCE-ID'}['TZID'] = 'Europe/Madrid';

        $event = new VObjectEvent($this->vcalendar);
        $recurrence_id = RecurrenceId::buildFromString('20150413T123500Z');
        $this->assertTrue(
            $event->isException($recurrence_id),
            'Detection of non-UTC RECURRENCE-IDs is not working'
        );
    }

    public function testCreateEventInstanceWithNoUid()
    {
        $this->expectException(\LogicException::class);
        unset($this->vevent->UID);
        $event = new VObjectEvent($this->vcalendar);

        $instance = $event->createEventInstance();
    }

    public function testCreateEventInstanceFromEmptyEvent()
    {
        unset($this->vcalendar->VEVENT);
        $event = new VObjectEvent($this->vcalendar);
        $event->setUid('9876');

        $instance = $event->createEventInstance();
        $this->assertInstanceOf('\AgenDAV\Event\VObjectEventInstance', $instance);
        $this->assertEquals('9876', $instance->getUid());
    }

    public function testCreateEventInstance()
    {
        $this->vevent->RRULE = self::$rrule;
        $event = new VObjectEvent($this->vcalendar);

        $instance = $event->createEventInstance();
        $this->assertInstanceOf('\AgenDAV\Event\VObjectEventInstance', $instance);
        $this->assertEquals('123456', $instance->getUid());
        $this->assertTrue($instance->isRecurrent());
        $this->assertEquals(self::$rrule, $instance->getRepeatRule());
    }

    public function testSetBaseInstanceNoMatchingIds()
    {
        $this->expectException(\InvalidArgumentException::class);
        $event = new VObjectEvent($this->vcalendar);

        $another_vevent = $this->vcalendar->add('VEVENT', [
            'UID' => 'xxxx',
        ]);
        ;

        $instance = new VObjectEventInstance($another_vevent);
        $event->storeInstance($instance);
    }

    public function testSetBaseInstanceException()
    {
        $this->expectException(\Exception::class);
        $vevent_exception = $this->vcalendar->add('VEVENT', [
            'RECURRENCE-ID' => '20150110T092100Z',
        ]);
        $event = new VObjectEvent($this->vcalendar);

        $instance = new VObjectEventInstance($vevent_exception);
        $event->storeInstance($instance);
    }

    public function testSetBaseInstanceEmptyEvent()
    {
        unset($this->vcalendar->VEVENT);
        $event = new VObjectEvent($this->vcalendar);
        $event->setUid('9876');

        $instance = $event->createEventInstance();
        $instance->setStart(new \DateTimeImmutable());
        $recurrence_id = RecurrenceId::buildFromString('20150110T100500Z');
        $instance->setRecurrenceId($recurrence_id);

        $event->storeInstance($instance);

        $this->assertNull(
            $instance->getRecurrenceId(),
            'A base instance should not have a RECURRENCE-ID'
        );
    }

    public function testSetBaseInstanceWithBase()
    {
        $event = new VObjectEvent($this->vcalendar);

        $instance = $event->createEventInstance();
        $now = new \DateTimeImmutable('2016-12-06 20:32:00');
        $instance->setStart($now, true);
        $instance->setSummary('New test summary');
        $instance->setRecurrenceId(RecurrenceId::buildFromString('20150110T100500Z'));
        $instance->setColor('navajowhite');

        $event->storeInstance($instance);

        // Check directly on the VCALENDAR object
        $vevent = $this->vcalendar->getBaseComponent();
        $this->assertEmpty($vevent->{'RECURRENCE-ID'});
        $this->assertEquals('Check', $vevent->MYPROPERTY);
        $this->assertEquals('New test summary', $vevent->SUMMARY);
        $this->assertEquals('navajowhite', $vevent->COLOR);
    }


    public function testStoreInstanceModifyBaseWithExceptions()
    {
        $vevent_exception = $this->generateRecurrentEvent();
        $event = new VObjectEvent($this->vcalendar);

        // Get base instance
        $instance = $event->getEventInstance();
        $instance->setSummary('I am trying to modify the base instance');

        $event->storeInstance($instance);

        $this->assertFalse(
            $event->hasExceptions(),
            'storeInstance() does not remove all exceptions when updating the base event'
        );
    }

    public function testStoreInstanceNewException()
    {
        $this->generateRecurrentEvent();
        $event = new VObjectEvent($this->vcalendar);

        $recurrence_id = RecurrenceId::buildFromString('20150128T012345Z');

        $new_exception = $event->getEventInstance($recurrence_id);
        $new_exception->setSummary('I am a new exception');
        $new_exception->setStart(new \DateTimeImmutable);

        $event->storeInstance($new_exception);

        $this->assertTrue($event->isException($recurrence_id));

        $this->assertTrue(
            $event->hasExceptions(),
            'hasExceptions status is not updated'
        );

        // Check that base VEVENT is still there
        $base = $event->getEventInstance();
        $this->assertEquals(
            $this->vevent->SUMMARY,
            $base->getSummary()
        );

        // Some checks on new instance
        $this->assertTrue($event->isException($recurrence_id));
        $retrieved_exception = $event->getEventInstance($recurrence_id);
        $this->assertEquals(
            'Check',
            $retrieved_exception->getInternalVEvent()->{'MYPROPERTY'},
            'Additional properties are not copied to new exceptions'
        );
    }

    public function testStoreInstanceExistingRecurrenceId()
    {
        $vevent_exception = $this->generateRecurrentEvent();
        $event = new VObjectEvent($this->vcalendar);

        $recurrence_id_text = (string)$vevent_exception->{'RECURRENCE-ID'};
        $recurrence_id = RecurrenceId::buildFromString($recurrence_id_text);
        $instance = $event->getEventInstance($recurrence_id);
        $instance->setSummary('I am an existing exception');

        $event->storeInstance($instance);

        // Check that base VEVENT is still there
        $base = $event->getEventInstance();
        $this->assertEquals(
            $this->vevent->SUMMARY,
            $base->getSummary()
        );

        $this->assertTrue($event->isException($recurrence_id));
    }

    public function testStoreInstanceExceptionOnRemovedDate()
    {
        $this->expectException(\LogicException::class);
        $this->vevent->RRULE = 'FREQ=DAILY';
        $this->vevent->DTSTART = '20150713T012345Z';
        $this->vevent->EXDATE = '20150714T012345Z';
        $event = new VObjectEvent($this->vcalendar);

        $recurrence_id = RecurrenceId::buildFromString('20150714T012345Z');
        $instance = $event->getEventInstance();

        $instance->markAsException();
        $instance->setRecurrenceId($recurrence_id);
        $instance->setSummary('I am an existing exception');

        $event->storeInstance($instance);
    }

    public function testStoreInstanceChangeRecurrentStatus()
    {
        $event = new VObjectEvent($this->vcalendar);
        $instance = $event->getEventInstance();

        $instance->setStart(new \DateTimeImmutable());
        $instance->setRepeatRule('FREQ=DAILY');
        $event->storeInstance($instance);

        $this->assertTrue(
            $event->isRecurrent(),
            'storeInstance() does not update the event recurrent status when it changes'
            . ' from non recurrent to recurrent'
        );
    }

    public function testRemoveInstance()
    {
        $this->vevent->RRULE = 'FREQ=DAILY';
        $this->vevent->DTSTART = '20150713T012345Z';
        $this->vevent->EXDATE = '20150714T012345Z';
        $event = new VObjectEvent($this->vcalendar);

        $recurrence_id = RecurrenceId::buildFromString('20150717T012345Z');

        $event->removeInstance($recurrence_id);

        $this->assertTrue(
            $event->isRemovedInstance($recurrence_id),
            'removeInstance does not actually remove an instance, or is not detected by VObjectEvents'
        );
    }

    public function testRemoveInstanceForException()
    {
        $vevent_exception = $this->generateRecurrentEvent();
        $event = new VObjectEvent($this->vcalendar);

        $recurrence_id = RecurrenceId::buildFromString($vevent_exception->{'RECURRENCE-ID'});

        $event->removeInstance($recurrence_id);

        $this->assertTrue(
            $event->isRemovedInstance($recurrence_id),
            'removeInstance for existing exception does not work'
        );

        $this->assertFalse(
            $event->isException($recurrence_id),
            'A removed exception is still considered an exception!'
        );
    }

    public function testRemoveInstanceForAlreadyRemovedInstance()
    {
        $this->expectException(\AgenDAV\Exception\NotFound::class);
        $this->vevent->RRULE = 'FREQ=DAILY';
        $this->vevent->DTSTART = '20150713T012345Z';
        $this->vevent->EXDATE = '20150714T012345Z';
        $event = new VObjectEvent($this->vcalendar);

        $recurrence_id = RecurrenceId::buildFromString('20150714T012345Z');

        $event->removeInstance($recurrence_id);
    }

    /**
    * @dataProvider provideRemoveInstancesFrom
    */
    public function testRemoveInstancesFrom(string $dtstart, string $rrule, string $from, string $expected, int $count)
    {
        $event = $this->readSeries([$dtstart, 'RRULE:' . $rrule]);

        $this->assertTrue($event->removeInstancesFrom(RecurrenceId::buildFromString($from)));

        $this->assertSame($expected, $event->getRepeatRule());
        $this->assertCount($count, $this->expandAll($event));
    }

    public static function provideRemoveInstancesFrom(): array
    {
        return [
            'endless' => [
                'DTSTART:20261201T100000Z', 'FREQ=DAILY',
                '20261204T100000Z', 'FREQ=DAILY;UNTIL=20261204T095959Z', 3,
            ],
            'COUNT is replaced' => [
                'DTSTART:20261201T100000Z', 'FREQ=DAILY;COUNT=10',
                '20261204T100000Z', 'FREQ=DAILY;UNTIL=20261204T095959Z', 3,
            ],
            'UNTIL is replaced, other parts are kept' => [
                'DTSTART:20261201T100000Z', 'FREQ=WEEKLY;UNTIL=20270201T100000Z;BYDAY=TU,TH',
                '20261210T100000Z', 'FREQ=WEEKLY;UNTIL=20261210T095959Z;BYDAY=TU,TH', 3,
            ],
            'all-day' => [
                'DTSTART;VALUE=DATE:20261201', 'FREQ=DAILY',
                '20261204', 'FREQ=DAILY;UNTIL=20261203', 3,
            ],
            'time zone, after change to summer time' => [
                'DTSTART;TZID=Europe/Berlin:20270327T100000', 'FREQ=DAILY',
                '20270329T080000Z', 'FREQ=DAILY;UNTIL=20270329T075959Z', 2,
            ],
            'floating' => [
                'DTSTART:20261201T100000', 'FREQ=DAILY',
                '20261204T100000Z', 'FREQ=DAILY;UNTIL=20261204T095959', 3,
            ],
        ];
    }

    public function testRemoveInstancesFromKeepsEarlierExceptions()
    {
        $event = $this->readSeries(
            [
                'DTSTART:20261201T100000Z',
                'RRULE:FREQ=DAILY',
                'EXDATE:20261202T100000Z,20261206T100000Z',
                'EXDATE:20261207T100000Z',
            ],
            [
                ['RECURRENCE-ID:20261203T100000Z', 'DTSTART:20261203T150000Z'],
                // Moved before the split, but belongs to a later repetition
                ['RECURRENCE-ID:20261205T100000Z', 'DTSTART:20261202T150000Z'],
            ]
        );

        $this->assertTrue($event->removeInstancesFrom(RecurrenceId::buildFromString('20261205T100000Z')));

        $starts = array_map(
            fn ($instance) => $instance->getStart()->format('Y-m-d H:i'),
            $this->expandAll($event)
        );
        $this->assertSame(['2026-12-01 10:00', '2026-12-03 15:00', '2026-12-04 10:00'], $starts);

        $this->assertTrue($event->isException(RecurrenceId::buildFromString('20261203T100000Z')));
        $this->assertFalse($event->isException(RecurrenceId::buildFromString('20261205T100000Z')));
        $this->assertTrue($event->isRemovedInstance(RecurrenceId::buildFromString('20261202T100000Z')));
        $this->assertStringNotContainsString('20261206', $event->render());
        $this->assertStringNotContainsString('20261207', $event->render());
    }

    public function testRemoveInstancesFromFirstInstance()
    {
        $event = $this->readSeries(['DTSTART;TZID=Europe/Berlin:20261201T100000', 'RRULE:FREQ=DAILY']);

        $this->assertFalse($event->removeInstancesFrom(RecurrenceId::buildFromString('20261201T090000Z')));
    }

    public function testRemoveInstancesFromWhenEarlierInstancesAreRemoved()
    {
        $event = $this->readSeries([
            'DTSTART:20261201T100000Z',
            'RRULE:FREQ=DAILY',
            'EXDATE:20261201T100000Z,20261202T100000Z',
        ]);

        $this->assertFalse($event->removeInstancesFrom(RecurrenceId::buildFromString('20261203T100000Z')));
    }

    public function testRemoveInstancesFromNonRecurrentEvent()
    {
        $this->expectException(\LogicException::class);
        $event = new VObjectEvent($this->vcalendar);

        $event->removeInstancesFrom(RecurrenceId::buildFromString('20261203T100000Z'));
    }

    /**
    * @dataProvider provideCreateFollowingEvent
    */
    public function testCreateFollowingEvent(array $lines, string $from, string $rrule, array $expected)
    {
        $event = $this->readSeries($lines);
        $before = $event->render();

        $following = $event->createFollowingEvent(RecurrenceId::buildFromString($from), 'new-uid');

        $this->assertSame('new-uid', $following->getUid());
        $this->assertSame($rrule, $following->getRepeatRule());
        foreach ($expected as $line) {
            $this->assertStringContainsString($line . "\r\n", $following->render());
        }
        $this->assertSame($before, $event->render(), 'The original event is changed');
    }

    public static function provideCreateFollowingEvent(): array
    {
        return [
            'COUNT is reduced, also by removed repetitions' => [
                ['DTSTART:20261201T100000Z', 'DTEND:20261201T110000Z', 'RRULE:FREQ=DAILY;COUNT=10', 'EXDATE:20261202T100000Z', 'X-TEST:kept'],
                '20261204T100000Z', 'FREQ=DAILY;COUNT=7',
                ['DTSTART:20261204T100000Z', 'DTEND:20261204T110000Z', 'X-TEST:kept'],
            ],
            'UNTIL is kept' => [
                ['DTSTART:20261201T100000Z', 'DURATION:PT1H', 'RRULE:FREQ=DAILY;UNTIL=20261220T100000Z'],
                '20261204T100000Z', 'FREQ=DAILY;UNTIL=20261220T100000Z',
                ['DTSTART:20261204T100000Z', 'DURATION:PT1H'],
            ],
            'all-day' => [
                ['DTSTART;VALUE=DATE:20261201', 'DTEND;VALUE=DATE:20261203', 'RRULE:FREQ=WEEKLY;COUNT=3'],
                '20261208', 'FREQ=WEEKLY;COUNT=2',
                ['DTSTART;VALUE=DATE:20261208', 'DTEND;VALUE=DATE:20261210'],
            ],
            'time zone, after change to summer time' => [
                ['DTSTART;TZID=Europe/Berlin:20270327T100000', 'DTEND;TZID=Europe/Berlin:20270327T110000', 'RRULE:FREQ=DAILY;COUNT=5'],
                '20270329T080000Z', 'FREQ=DAILY;COUNT=3',
                ['DTSTART;TZID=Europe/Berlin:20270329T100000', 'DTEND;TZID=Europe/Berlin:20270329T110000'],
            ],
            'floating' => [
                ['DTSTART:20261201T100000', 'DTEND:20261201T110000', 'RRULE:FREQ=DAILY'],
                '20261204T100000Z', 'FREQ=DAILY',
                ['DTSTART:20261204T100000', 'DTEND:20261204T110000'],
            ],
        ];
    }

    public function testCreateFollowingEventKeepsOnlyLaterRemovedInstances()
    {
        $event = $this->readSeries(
            ['DTSTART:20261201T100000Z', 'RRULE:FREQ=DAILY;COUNT=7', 'EXDATE:20261202T100000Z,20261206T100000Z'],
            [['RECURRENCE-ID:20261205T100000Z', 'DTSTART:20261205T150000Z']]
        );

        $following = $event->createFollowingEvent(RecurrenceId::buildFromString('20261204T100000Z'), 'new-uid');

        $starts = array_map(
            fn ($instance) => $instance->getStart()->format('Y-m-d H:i'),
            $this->expandAll($following)
        );
        $this->assertSame(['2026-12-04 10:00', '2026-12-05 10:00', '2026-12-07 10:00'], $starts);
        $this->assertStringNotContainsString('20261202', $following->render());
    }

    public function testGetEventInstanceEmpty()
    {
        unset($this->vcalendar->VEVENT);

        $event = new VObjectEvent($this->vcalendar);
        $this->assertNull($event->getEventInstance());
    }

    public function testGetEventInstance()
    {
        $event = new VObjectEvent($this->vcalendar);

        $instance = $event->getEventInstance();
        $vevent = $instance->getInternalVEvent();
        $this->assertVObjectEqualsVObject($this->vevent, $vevent);
    }

    public function testGetEventInstanceBaseOnRecurrentEvent()
    {
        $this->generateRecurrentEvent();

        $event = new VObjectEvent($this->vcalendar);

        $instance = $event->getEventInstance();
        $vevent = $instance->getInternalVEvent();
        $this->assertVObjectEqualsVObject($this->vevent, $vevent);
    }


    public function testGetEventInstanceOnNonRecurrentEvent()
    {
        $this->expectException(\LogicException::class);
        $event = new VObjectEvent($this->vcalendar);
        $instance = $event->getEventInstance(RecurrenceId::buildFromString('20150601T012345Z'));
    }

    public function testGetEventInstanceForExistingExceptionOnRecurrentEvent()
    {
        $exception = $this->generateRecurrentEvent();

        $event = new VObjectEvent($this->vcalendar);

        $recurrence_id_text = (string)$exception->{'RECURRENCE-ID'};
        $recurrence_id = RecurrenceId::buildFromString($recurrence_id_text);

        $instance = $event->getEventInstance($recurrence_id);
        $vevent = $instance->getInternalVEvent();
        $this->assertVObjectEqualsVObject($exception, $vevent);

        // Check that DTSTART is not modified, as the exception
        // already existed
        $this->assertEquals($exception->DTSTART->getDateTime(), $instance->getStart());
    }

    /**
    * This test is used to check if searching for RECURRENCE-IDs works with
    * different timezones
    */
    public function testGetEventInstanceForExistingExceptionWithTimeZoneOnRecurrentEvent()
    {
        $datetime = new \DateTimeImmutable('2015-07-01 13:29:00', new \DateTimeZone('Europe/Madrid'));
        $exception = $this->generateRecurrentEventWithTimeZone($datetime);
        $datetime_exception = $datetime->modify('+1 day');

        $event = new VObjectEvent($this->vcalendar);

        // Using a \DateTime object with the same timezone
        $recurrence_id = new RecurrenceId($datetime_exception);
        $instance = $event->getEventInstance($recurrence_id);
        $vevent = $instance->getInternalVEvent();
        $this->assertVObjectEqualsVObject($exception, $vevent);

        // Using a DATE-TIME string
        $recurrence_id = RecurrenceId::buildFromString('20150702T112900Z');
        $instance = $event->getEventInstance($recurrence_id);
        $vevent = $instance->getInternalVEvent();
        $this->assertVObjectEqualsVObject($exception, $vevent);
    }

    public function testGetEventInstanceForNonExistingExceptionOnRecurrentEvent()
    {
        $exception = $this->generateRecurrentEvent();

        $event = new VObjectEvent($this->vcalendar);

        $recurrence_id = RecurrenceId::buildFromString('20150127T012345Z');

        $instance = $event->getEventInstance($recurrence_id);

        $this->assertTrue($instance->isException());
        $this->assertEquals($instance->getRecurrenceId(), $recurrence_id);

        // Check that start and end have been recalculated for this particular
        // recurrence instance
        $base_instance = $event->getEventInstance();
        $start = $base_instance->getStart();
        $start = $start->modify('+7 days'); // Match the RECURRENCE-ID date
        $end = $base_instance->getEnd();
        $end = $end->modify('+7 days'); // Match the RECURRENCE-ID date
        $this->assertEquals($start, $instance->getStart(), 'Start date is not updated');
        $this->assertEquals($end, $instance->getEnd(), 'End date is not updated');

        // Check that RRULE has been stripped on the new instance
        $exception_vevent = $instance->getInternalVEvent();
        $this->assertNull(
            $exception_vevent->RRULE,
            'RRULE is present on new exception instances, should be removed'
        );
    }

    public function testGetEventInstanceForRemovedInstance()
    {
        $this->expectException(\AgenDAV\Exception\NotFound::class);
        $this->vevent->RRULE = 'FREQ=DAILY';
        $this->vevent->DTSTART = '20150120T012345Z';
        $this->vevent->EXDATE = '20150716T012345Z';

        $event = new VObjectEvent($this->vcalendar);

        $recurrence_id = RecurrenceId::buildFromString('20150716T012345Z');

        $event->getEventInstance($recurrence_id);

    }

    public function testHasExceptionsWithExdates()
    {
        $this->vevent->RRULE = 'FREQ=DAILY';
        $this->vevent->DTSTART = '20150120T012345Z';
        $this->vevent->EXDATE = '20150713T012345Z';

        $event = new VObjectEvent($this->vcalendar);

        $this->assertTrue(
            $event->hasExceptions(),
            'hasExceptions() does not handle EXDATEs'
        );
    }

    public function testIsRemovedInstanceUTC()
    {
        $this->vevent->RRULE = 'FREQ=DAILY';
        $this->vevent->DTSTART = '20150120T012345Z';
        $this->vevent->EXDATE = ['20150713T012345Z', '20150714T012345Z'];

        $event = new VObjectEvent($this->vcalendar);
        $recurrence_id = RecurrenceId::buildFromString('20150713T012345Z');
        $this->assertTrue(
            $event->isRemovedInstance($recurrence_id),
            'Detection of removed instances is not working'
        );

        // +0200
        $recurrence_id = new RecurrenceId(
            new \DateTimeImmutable('2015-07-13 03:23:45', new \DateTimeZone('Europe/Madrid'))
        );

        $this->assertTrue(
            $event->isRemovedInstance($recurrence_id),
            'Detection of removed instances is not working when using timezones'
        );

    }


    /**
    * @param string[] $base Lines of the base VEVENT
    * @param string[][] $exceptions Lines of every exception VEVENT
    */
    protected function readSeries(array $base, array $exceptions = []): VObjectEvent
    {
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0'];
        foreach ([$base, ...$exceptions] as $vevent) {
            array_push($lines, 'BEGIN:VEVENT', 'UID:123456', ...$vevent);
            $lines[] = 'END:VEVENT';
        }
        $lines[] = 'END:VCALENDAR';

        return new VObjectEvent(\Sabre\VObject\Reader::read(implode(PHP_EOL, $lines)));
    }

    protected function expandAll(VObjectEvent $event): array
    {
        return $event->expand(new \DateTimeImmutable('2026-11-01'), new \DateTimeImmutable('2027-12-31'));
    }

    protected function generateRecurrentEvent()
    {
        $this->vevent->RRULE = 'FREQ=DAILY';
        $this->vevent->DTSTART = '20150120T012345Z';

        // Event instance with RECURRENCE-ID, should not be returned as base
        // instance
        $vevent_exception = $this->vcalendar->add('VEVENT', [
            'UID' => $this->vevent->UID,
            'RECURRENCE-ID' => '20150121T012345Z',
            'DTSTART' => '20150121T100000Z',
            'ANOTHER-PROPERTY' => 'Check 2',
        ]);

        return $vevent_exception;
    }

    protected function generateRecurrentEventWithTimeZone(\DateTimeImmutable $original_start)
    {
        $this->vevent->RRULE = 'FREQ=DAILY';
        $this->vevent->DTSTART = $original_start;

        $tomorrow = $original_start->modify('+1 day');
        $new_tomorrow_dtstart = $tomorrow->modify('+10 minutes');

        // Event instance with RECURRENCE-ID, should not be returned as base
        // instance
        $vevent_exception = $this->vcalendar->add('VEVENT', [
            'UID' => $this->vevent->UID,
            'DTSTART' => $new_tomorrow_dtstart,
            'ANOTHER-PROPERTY' => 'Check 2',
        ]);
        $vevent_exception->{'RECURRENCE-ID'} = $tomorrow;

        return $vevent_exception;
    }
}
