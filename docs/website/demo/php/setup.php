<?php

/**
 * Creates the databases and the example events around today. Runs once when
 * the demo starts.
 */
require '/app/vendor/autoload.php';

$demoConfig = json_decode(file_get_contents('/app/demo/demo.json'), true);
$timezone = new DateTimeZone($demoConfig['timezone']);

// CalDAV server: database with one user
$pdo = new PDO('sqlite:/app/var/caldav.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec(file_get_contents('/app/demo/caldav.sql'));
$pdo->exec("INSERT INTO principals (uri, email, displayname) VALUES ('principals/demo', 'demo@example.org', 'Demo')");

$backend = new Sabre\CalDAV\Backend\PDO($pdo);

$createCalendar = fn (string $uri, string $name, string $color) => $backend->createCalendar('principals/demo', $uri, [
    '{DAV:}displayname' => $name,
    '{http://apple.com/ns/ical/}calendar-color' => $color,
]);

// $start and $end: relative date formats of PHP, without a time for all-day events
$createEvent = function (array $calendar, string $summary, string $start, string $end, array $properties = []) use ($backend, $timezone) {
    $vcalendar = new Sabre\VObject\Component\VCalendar();
    $event = $vcalendar->add('VEVENT', ['SUMMARY' => $summary] + $properties);
    $dateType = str_contains($start, ':') ? [] : ['VALUE' => 'DATE'];
    $event->add('DTSTART', new DateTimeImmutable($start, $timezone), $dateType);
    $event->add('DTEND', new DateTimeImmutable($end, $timezone), $dateType);
    $backend->createCalendarObject($calendar, $event->UID . '.ics', $vcalendar->serialize());
};

// Example calendars and events
$private = $createCalendar('private', 'Private', '#2A75BD');
$work = $createCalendar('work', 'Work', '#EB7C74');
$birthdays = $createCalendar('birthdays', 'Birthdays', '#84D67D');

$createEvent($work, 'Team standup', 'monday this week -14 days 09:00', 'monday this week -14 days 09:30', [
    'RRULE' => 'FREQ=WEEKLY;BYDAY=MO,WE,FR',
]);
$createEvent($work, 'Client call', 'today 11:00', 'today 12:00');
$createEvent($work, 'Workshop', 'today 14:00', 'today 17:00', ['LOCATION' => 'Conference room A']);
$createEvent($work, 'Sprint review', 'tomorrow 10:00', 'tomorrow 11:00');
$createEvent($work, 'Conference', 'tuesday next week', 'friday next week', ['COLOR' => '#C5CAE9']);
$createEvent($work, 'Budget meeting', 'thursday last week 13:00', 'thursday last week 14:30');

$createEvent($private, 'Gym', 'tuesday this week -14 days 18:00', 'tuesday this week -14 days 19:00', [
    'RRULE' => 'FREQ=WEEKLY;BYDAY=TU,TH',
]);
$createEvent($private, 'Grocery shopping', 'saturday this week -14 days 10:00', 'saturday this week -14 days 11:00', [
    'RRULE' => 'FREQ=WEEKLY;BYDAY=SA',
]);
$createEvent($private, 'Dinner with friends', 'today +5 days 19:00', 'today +5 days 22:00', ['LOCATION' => 'Trattoria']);
$createEvent($private, 'Haircut', 'today -8 days 15:00', 'today -8 days 16:00');

$createEvent($birthdays, 'Birthday: Anna', 'tomorrow', 'tomorrow +1 day', ['RRULE' => 'FREQ=YEARLY']);
$createEvent($birthdays, 'Birthday: Ben', 'today +11 days', 'today +12 days', ['RRULE' => 'FREQ=YEARLY']);

// AgenDAV: create the database with the command line tool
$_SERVER['argv'] = ['agendavcli', 'migrations:migrate', '--no-interaction', '--quiet'];
$_SERVER['argc'] = count($_SERVER['argv']);
require '/app/bin/agendavcli';
