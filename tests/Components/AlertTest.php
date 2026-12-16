<?php

use Spatie\IcalendarGenerator\Components\Alert;
use Spatie\IcalendarGenerator\Tests\PayloadExpectation;
use Spatie\IcalendarGenerator\Tests\PropertyExpectation;

test('it can create an alert at a date', function () {
    $trigger = new DateTime('16 may 2019');

    $payload = (new Alert('It is time'))->triggerDate($trigger)->resolvePayload();

    PayloadExpectation::create($payload)
        ->expectType('VALARM')
        ->expectPropertyCount(3)
        ->expectPropertyValue('ACTION', 'DISPLAY')
        ->expectPropertyValue('DESCRIPTION', 'It is time')
        ->expectProperty('TRIGGER', function (PropertyExpectation  $expectation) use ($trigger) {
            $expectation
                ->expectValue($trigger)
                ->expectParameterCount(1)
                ->expectParameterValue('VALUE', 'DATE-TIME');
        });
});

test('it writes a zoned absolute trigger in UTC', function (string $date, string $timezone, string $utc, string $local, string $dateClass) {
    $trigger = (new $dateClass($date, new DateTimeZone($timezone)))->setTimezone(new DateTimeZone($timezone));
    $alert = Alert::date($trigger, 'Reminder');

    PropertyExpectation::create($alert->resolvePayload(), 'TRIGGER')
        ->expectBuilt("TRIGGER;VALUE=DATE-TIME:{$utc}Z");

    PropertyExpectation::create($alert->resolvePayload(), 'TRIGGER')
        ->expectBuilt("TRIGGER;VALUE=DATE-TIME:{$utc}Z");

    PropertyExpectation::create($alert->withoutTimezone()->resolvePayload(), 'TRIGGER')
        ->expectBuilt("TRIGGER;VALUE=DATE-TIME:{$local}");

    expect($trigger->getTimezone()->getName())->toBe($timezone)
        ->and($trigger->format('Ymd\THis'))->toBe($local);
})->with([
    'Brussels summer crossing midnight' => ['2026-05-16 00:15:00', 'Europe/Brussels', '20260515T221500', '20260516T001500'],
    'Brussels winter' => ['2026-01-16 00:15:00', 'Europe/Brussels', '20260115T231500', '20260116T001500'],
    'before spring transition' => ['2026-03-29 01:59:59', 'Europe/Brussels', '20260329T005959', '20260329T015959'],
    'after spring transition' => ['2026-03-29 03:00:00', 'Europe/Brussels', '20260329T010000', '20260329T030000'],
    'first autumn occurrence' => ['2026-10-25T02:30:00+02:00', 'Europe/Brussels', '20261025T003000', '20261025T023000'],
    'second autumn occurrence' => ['2026-10-25T02:30:00+01:00', 'Europe/Brussels', '20261025T013000', '20261025T023000'],
    'Newfoundland standard time' => ['2026-01-16 22:45:00', 'America/St_Johns', '20260117T021500', '20260116T224500'],
    'Newfoundland daylight time' => ['2026-05-16 22:45:00', 'America/St_Johns', '20260517T011500', '20260516T224500'],
    'negative half hour without DST' => ['2026-05-16 22:45:00', 'Pacific/Marquesas', '20260517T081500', '20260516T224500'],
    'positive fractional offset' => ['2026-05-16 00:15:00', 'Asia/Kathmandu', '20260515T183000', '20260516T001500'],
    'UTC' => ['2026-05-16 00:15:00', 'UTC', '20260516T001500', '20260516T001500'],
])->with([DateTime::class, DateTimeImmutable::class]);

test('it can create an alert without timezone at a date', function () {
    $trigger = new DateTime('16 may 2019');

    $payload = (new Alert('It is time'))
        ->withoutTimezone()
        ->triggerDate($trigger)
        ->resolvePayload();

    PropertyExpectation::create($payload, 'TRIGGER')
        ->expectParameterCount(1)
        ->expectParameterValue('VALUE', 'DATE-TIME');
});

test('it can create an alert at the start of an event', function () {
    $trigger = new DateInterval('PT5M');

    $payload = (new Alert())
        ->triggerAtStart($trigger)
        ->resolvePayload();

    PayloadExpectation::create($payload)
        ->expectType('VALARM')
        ->expectPropertyCount(2)
        ->expectPropertyValue('ACTION', 'DISPLAY')
        ->expectProperty('TRIGGER', function (PropertyExpectation $expectation) use ($trigger) {
            $expectation->expectValue($trigger)->expectParameterCount(0);
        });
});

test('it can create an alert at the end of an event', function () {
    $trigger = new DateInterval('PT5M');

    $payload = (new Alert())
        ->triggerAtEnd($trigger)
        ->resolvePayload();

    PayloadExpectation::create($payload)
        ->expectType('VALARM')
        ->expectPropertyCount(2)
        ->expectPropertyValue('ACTION', 'DISPLAY')
        ->expectProperty('TRIGGER', function (PropertyExpectation $expectation) use ($trigger) {
            $expectation->expectValue($trigger)
                ->expectParameterCount(1)
                ->expectParameterValue('RELATED', 'END');
        });
});

test('it can create constructed as static before or after', function () {
    $interval = new DateInterval('PT5M');

    $payload = Alert::minutesBeforeStart(5)->resolvePayload();
    $interval->invert = 1;

    PropertyExpectation::create($payload, 'TRIGGER')
        ->expectValue($interval)
        ->expectParameterCount(0);

    $payload = Alert::minutesAfterStart(5)->resolvePayload();
    $interval->invert = 0;

    PropertyExpectation::create($payload, 'TRIGGER')
        ->expectValue($interval)
        ->expectParameterCount(0);

    $payload = Alert::minutesBeforeEnd(5)->resolvePayload();
    $interval->invert = 1;

    PropertyExpectation::create($payload, 'TRIGGER')
        ->expectValue($interval)
        ->expectParameterCount(1)
        ->expectParameterValue('RELATED', 'END');

    $payload = Alert::minutesAfterEnd(5)->resolvePayload();
    $interval->invert = 0;

    PropertyExpectation::create($payload, 'TRIGGER')
        ->expectValue($interval)
        ->expectParameterCount(1)
        ->expectParameterValue('RELATED', 'END');
});
