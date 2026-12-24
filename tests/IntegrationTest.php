<?php

namespace Spatie\IcalendarGenerator\Tests;

use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use function PHPUnit\Framework\assertStringContainsString;
use Spatie\IcalendarGenerator\Components\Alert;
use Spatie\IcalendarGenerator\Components\Calendar;
use Spatie\IcalendarGenerator\Components\Event;
use Spatie\IcalendarGenerator\Components\TimezoneEntry;
use Spatie\IcalendarGenerator\Components\Todo;
use Spatie\IcalendarGenerator\Enums\Classification;
use Spatie\IcalendarGenerator\Enums\EventStatus;
use Spatie\IcalendarGenerator\Enums\ParticipationStatus;
use Spatie\IcalendarGenerator\Enums\RecurrenceFrequency;
use Spatie\IcalendarGenerator\Enums\TimezoneEntryType;
use Spatie\IcalendarGenerator\Properties\RRuleProperty;
use Spatie\IcalendarGenerator\ValueObjects\RRule;

use function Spatie\Snapshots\assertMatchesSnapshot;

test('it can create a calendar', function () {
    $calendar = Calendar::create('Laracon online')
        ->refreshInterval(5)
        ->event(
            Event::create()
                ->startsAt(new DateTime('6 March 2019 15:00:00'))
                ->endsAt(new DateTime('6 March 2019 16:00:00'))
                ->createdAt(new DateTime('6 March 2019 16:00:00'))
                ->description('This description is way too long and should be put onto two different lines in the vcalendar')
                ->uniqueIdentifier('uuid_1')
                ->address('Samberstraat 69D, 2060 Antwerp, Belgium')
                ->addressName('Spatie HQ')
                ->coordinates(51.2343, 4.4287)
                ->url('http://example.com/pub/calendars/jsmith/mytime.ics')
                ->alertMinutesBefore(5, 'Laracon online is going to start in five mintutes')
                ->alertMinutesAfter(5, 'Laracon online has ended, see you next year!')
                ->organizer('ruben@spatie.be', 'Ruben')
                ->attendee('brent@spatie.be', 'Brent', ParticipationStatus::Accepted)
                ->attendee('alex@spatie.be', 'Alex', ParticipationStatus::Declined)
                ->attendee('freek@spatie.be', 'Freek', ParticipationStatus::Tentative)
                ->transparent()
                ->classification(Classification::Public)
                ->status(EventStatus::Tentative)
                ->alert(
                    Alert::date(
                        new DateTime('05/16/2020 12:00:00'),
                        'Laracon online has ended, see you next year!'
                    )
                )
        )
        ->event([
            Event::create('Laracon Online')
                ->uniqueIdentifier('uuid_2')
                ->createdAt(new DateTime('6 March 2019 15:00:00'))
                ->period(new DateTime('6 march 2019 15:00'), new DateTime('7 march 2019 15:00')),
        ])
        ->event(function (Event $event) {
            $event->name('In a timezone')
                ->uniqueIdentifier('uuid_3')
                ->createdAt(new DateTime('6 March 2019 16:00:00'))
                ->startsAt(new DateTime('6 march 2019', new DateTimeZone('Europe/Brussels')))
                ->url('wrong.uri/is?set=true');
        })
        ->get();

    assertMatchesSnapshot($calendar);
});

test('it can create a full day event', function () {
    $calendar = Calendar::create('Laracon online')
        ->withoutTimezone()
        ->event(
            Event::create('Laracon online')
                ->fullDay()
                ->uniqueIdentifier('uuid_2')
                ->createdAt(new DateTime('6 March 2019 15:00:00'))
                ->startsAt(new DateTime('6 March 2019'))
                ->endsAt(new DateTime('7 March 2019'))
        )
        ->get();

    assertMatchesSnapshot($calendar);
});

test('it encodes organizer and attendee name newlines', function (string $newline) {
    $calendar = Calendar::create()
        ->event(
            Event::create('Meeting')
                ->startsAt(new DateTime('2026-09-23 10:00:00', new DateTimeZone('UTC')))
                ->organizer('organizer@example.com', "Organizing{$newline}team")
                ->attendee('attendee@example.com', "Attending{$newline}team")
        )
        ->get();

    assertStringContainsString('ORGANIZER;CN=Organizing^nteam:MAILTO:organizer@example.com', $calendar);
    assertStringContainsString('ATTENDEE;CN=Attending^nteam:MAILTO:attendee@example.com', $calendar);
})->with([
    'LF' => ["\n"],
    'CRLF' => ["\r\n"],
    'CR' => ["\r"],
]);

test('it can create a full day event irrespective of param ordering', function () {
    $calendar = Calendar::create('Laracon online')
        ->withoutTimezone()
        ->event(
            Event::create('Laracon online')
                ->uniqueIdentifier('uuid_2')
                ->createdAt(new DateTime('6 March 2019 15:00:00'))
                ->startsAt(new DateTime('6 March 2019'))
                ->endsAt(new DateTime('7 March 2019'))
                ->fullDay()
        )
        ->get();

    assertMatchesSnapshot($calendar);
});

test('it can create a todo', function () {
    $calendar = Calendar::create('Task Calendar')
        ->todo(
            Todo::create('Finish documentation')
                ->uniqueIdentifier('todo_1')
                ->createdAt(new DateTime('6 March 2023 10:00:00'))
                ->startsAt(new DateTime('6 March 2023 12:00:00'))
                ->dueAt(new DateTime('6 March 2023 18:00:00'))
                ->description('Complete the documentation for the new feature')
                ->priority(1)
                ->percentCompleted(50)
        )
        ->get();

    assertMatchesSnapshot($calendar);
});

test('it can reuse a recurrence rule in zoned and floating components without changing its date', function (string $componentClass) {
    $until = new DateTime('2024-03-11 09:00 America/New_York');
    $originalUntil = clone $until;
    $rule = RRule::frequency(RecurrenceFrequency::Daily)->until($until);
    $component = $componentClass::create('Standup')
        ->startsAt(new DateTime('2024-03-08 09:00 America/New_York'))
        ->rrule($rule);
    $floating = (clone $component)->withoutTimezone();

    $output = $component->toString();

    expect($output)->toContain('DTSTART;TZID=America/New_York:20240308T090000')
        ->toContain('RRULE:FREQ=DAILY;UNTIL=20240311T130000Z');
    expect($component->toString())->toBe($output);
    expect($floating->toString())->toContain('DTSTART:20240308T090000')
        ->toContain("RRULE:FREQ=DAILY;UNTIL=20240311T090000\r\n");
    expect(RRuleProperty::create('RRULE', $rule)->getValue())->toBe('FREQ=DAILY;UNTIL=20240311T090000');
    expect($rule->compose()['UNTIL'])->toBe('20240311T090000');
    expect($until)->toEqual($originalUntil);
})->with([Event::class, Todo::class]);

test('it matches recurrence until to a date-only start without changing a shared rule', function (string $componentClass, string $dateClass, bool $withoutTimezone) {
    $until = new $dateClass('2024-06-07 00:15 Asia/Kathmandu');
    $originalUntil = clone $until;
    $rule = RRule::frequency(RecurrenceFrequency::Daily)->until($until);
    $component = $componentClass::create('Daily task')
        ->startsAt(new DateTime('2024-06-03 00:15 Asia/Kathmandu'), false)
        ->rrule($rule);

    if ($component instanceof Event) {
        $component->fullDay();
    }

    if ($withoutTimezone) {
        $component->withoutTimezone();
    }

    $output = $component->toString();

    expect($output)->toContain("VALUE=DATE:20240603\r\n")
        ->toContain("RRULE:FREQ=DAILY;UNTIL=20240607\r\n");
    expect($component->toString())->toBe($output);
    expect(Event::create('Timed task')
        ->startsAt(new DateTime('2024-06-03 00:15 Asia/Kathmandu'))
        ->rrule($rule)->toString())->toContain("RRULE:FREQ=DAILY;UNTIL=20240606T183000Z\r\n");
    expect($rule->compose()['UNTIL'])->toBe('20240607T001500');
    expect($until)->toEqual($originalUntil);
})->with([Event::class, Todo::class])->with([DateTime::class, DateTimeImmutable::class])->with([false, true]);

test('it writes timezone observance recurrence until in utc without changing a shared rule', function (TimezoneEntryType $type, string $dateClass) {
    $until = new $dateClass('2024-03-11 00:15 Asia/Kathmandu');
    $originalUntil = clone $until;
    $rule = RRule::frequency(RecurrenceFrequency::Yearly)->until($until);
    $entry = TimezoneEntry::create(
        $type,
        new DateTime('2024-03-10 03:00 America/New_York'),
        '-0500',
        '-0400'
    )->rrule($rule);

    $output = $entry->toString();

    expect($output)->toContain("DTSTART:20240310T030000\r\n")
        ->toContain("RRULE:FREQ=YEARLY;UNTIL=20240310T183000Z\r\n");
    expect($entry->toString())->toBe($output);
    expect($rule->compose()['UNTIL'])->toBe('20240311T001500');
    expect($until)->toEqual($originalUntil);
})->with([TimezoneEntryType::Standard, TimezoneEntryType::Daylight])->with([DateTime::class, DateTimeImmutable::class]);

test('recurrence dates of a component without a start time are written as dates', function (Event|Todo $component) {
    $date = new DateTimeImmutable('2026-05-23 00:15:00', new DateTimeZone('Asia/Kathmandu'));

    $component->repeatOn($date)->doNotRepeatOn($date->modify('+1 week'));

    expect($component->toString())
        ->toContain("DTSTART;VALUE=DATE:20260516\r\n")
        ->toContain("RDATE;VALUE=DATE:20260523\r\n")
        ->toContain("EXDATE;VALUE=DATE:20260530\r\n")
        ->not->toContain('TZID=');
    expect($component->toString())->toBe($component->withoutTimezone()->toString());
})->with([
    'full day event' => fn () => Event::create()->fullDay()->startsAt(new DateTime('2026-05-16 Europe/Brussels')),
    'todo' => fn () => Todo::create()->startsAt(new DateTime('2026-05-16 Europe/Brussels'), withTime: false),
]);

test('recurrence dates follow the timezone setting of the component', function (string $componentClass) {
    $date = new DateTimeImmutable('2026-05-16 14:30:00', new DateTimeZone('Europe/Brussels'));
    $component = $componentClass::create()
        ->startsAt($date)
        ->repeatOn($date->modify('+1 week'))
        ->doNotRepeatOn($date->modify('+2 weeks'));

    $floating = (clone $component)->withoutTimezone()->toString();

    expect($floating)->toContain("RDATE;VALUE=DATE-TIME:20260523T143000\r\n")
        ->toContain("EXDATE;VALUE=DATE-TIME:20260530T143000\r\n");
    expect($component->toString())->toContain("RDATE;TZID=Europe/Brussels;VALUE=DATE-TIME:20260523T143000\r\n")
        ->toContain("EXDATE;TZID=Europe/Brussels;VALUE=DATE-TIME:20260530T143000\r\n");
})->with([Event::class, Todo::class]);

test('it describes the start timezone through recurrence until in any timezone', function (string $componentClass, RRule|string $rrule, ?DateTime $until = null) {
    $component = $componentClass::create()
        ->startsAt(new DateTimeImmutable('2040-01-15 10:00', new DateTimeZone('Europe/Brussels')));

    is_string($rrule)
        ? $component->rruleAsString($rrule, until: $until)
        : $component->rrule($rrule);

    $output = $component instanceof Event
        ? Calendar::create()->event($component)->toString()
        : Calendar::create()->todo($component)->toString();

    expect($output)
        ->toContain("DTSTART:20391030T030000\r\nTZOFFSETFROM:+0200\r\nTZOFFSETTO:+0100\r\n")
        ->toContain("DTSTART:20590330T020000\r\nTZOFFSETFROM:+0100\r\nTZOFFSETTO:+0200\r\n")
        ->toContain("DTSTART:20591026T030000\r\nTZOFFSETFROM:+0200\r\nTZOFFSETTO:+0100\r\n");
})->with([Event::class, Todo::class])->with([
    'until in the start timezone' => [RRule::frequency(RecurrenceFrequency::Weekly)->until(new DateTime('2060-01-01 Europe/Brussels'))],
    'until in UTC' => [RRule::frequency(RecurrenceFrequency::Weekly)->until(new DateTime('2060-01-01 UTC'))],
    'until in another timezone' => [RRule::frequency(RecurrenceFrequency::Weekly)->until(new DateTime('2060-01-01 Asia/Tokyo'))],
    'a string with until' => ['FREQ=WEEKLY;UNTIL=20600101T000000Z', new DateTime('2060-01-01 UTC')],
]);

test('it does not extend timezone coverage for a recurring full day event', function () {
    $output = Calendar::create()->event(
        Event::create()
            ->fullDay()
            ->startsAt(new DateTime('2050-01-15', new DateTimeZone('Europe/Brussels')))
            ->rrule(RRule::frequency(RecurrenceFrequency::Weekly)->until(new DateTime('2060-01-01 UTC')))
    )->toString();

    expect($output)->not->toContain('DTSTART:2051');
});
