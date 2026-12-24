<?php

use function PHPUnit\Framework\assertEquals;
use function PHPUnit\Framework\assertNotEquals;
use Spatie\IcalendarGenerator\Enums\TimezoneEntryType;

use Spatie\IcalendarGenerator\Timezones\TimezoneTransition;
use Spatie\IcalendarGenerator\Timezones\TimezoneTransitionsResolver;

test('it gets the correct timezone transitions', function () {
    $resolver = new TimezoneTransitionsResolver(
        new DateTimeZone('America/New_York'),
        new DateTime('1967-01-01'),
        new DateTime()
    );

    // Cases from https://tools.ietf.org/html/rfc5545#section-3.6.5
    $transitions = $resolver->getTransitions();

    /** @var \Spatie\IcalendarGenerator\Timezones\TimezoneTransition $first */
    $transition = $transitions[2];
    assertEquals('1967-04-30T02:00:00', $transition->start->format('Y-m-d\TH:i:s'));
    assertEquals(TimezoneEntryType::Daylight, $transition->type);
    assertEquals(createOffset(5, 0, true), $transition->offsetFrom);
    assertEquals(createOffset(4, 0, true), $transition->offsetTo);

    /** @var \Spatie\IcalendarGenerator\Timezones\TimezoneTransition $first */
    $transition = $transitions[3];
    assertEquals('1967-10-29T02:00:00', $transition->start->format('Y-m-d\TH:i:s'));
    assertEquals(TimezoneEntryType::Standard, $transition->type);
    assertEquals(createOffset(4, 0, true), $transition->offsetFrom);
    assertEquals(createOffset(5, 0, true), $transition->offsetTo);

    /** @var \Spatie\IcalendarGenerator\Timezones\TimezoneTransition $first */
    $transition = $transitions[16];
    assertEquals('1974-01-06T02:00:00', $transition->start->format('Y-m-d\TH:i:s'));
    assertEquals(TimezoneEntryType::Daylight, $transition->type);
    assertEquals(createOffset(5, 0, true), $transition->offsetFrom);
    assertEquals(createOffset(4, 0, true), $transition->offsetTo);

    /** @var \Spatie\IcalendarGenerator\Timezones\TimezoneTransition $first */
    $transition = $transitions[20];
    assertEquals('1976-04-25T02:00:00', $transition->start->format('Y-m-d\TH:i:s'));
    assertEquals(TimezoneEntryType::Daylight, $transition->type);
    assertEquals(createOffset(5, 0, true), $transition->offsetFrom);
    assertEquals(createOffset(4, 0, true), $transition->offsetTo);
});

test('it gets the correct timezone transitions for positive offsets', function () {
    $resolver = new TimezoneTransitionsResolver(
        new DateTimeZone('Europe/Brussels'),
        new DateTime('2000-01-01'),
        new DateTime()
    );

    $transitions = $resolver->getTransitions();

    /** @var \Spatie\IcalendarGenerator\Timezones\TimezoneTransition $first */
    $transition = $transitions[1];
    assertEquals('2000-03-26T02:00:00', $transition->start->format('Y-m-d\TH:i:s'));
    assertEquals(TimezoneEntryType::Daylight, $transition->type);
    assertEquals(createOffset(1, 0), $transition->offsetFrom);
    assertEquals(createOffset(2, 0), $transition->offsetTo);

    /** @var \Spatie\IcalendarGenerator\Timezones\TimezoneTransition $first */
    $transition = $transitions[2];
    assertEquals('2000-10-29T03:00:00', $transition->start->format('Y-m-d\TH:i:s'));
    assertEquals(TimezoneEntryType::Standard, $transition->type);
    assertEquals(createOffset(2, 0), $transition->offsetFrom);
    assertEquals(createOffset(1, 0), $transition->offsetTo);
});

test('it can work with funny timezones', function () {
    $resolver = new TimezoneTransitionsResolver(
        new DateTimeZone('Pacific/Chatham'),
        new DateTime('2000-01-01'),
        new DateTime()
    );

    $transitions = $resolver->getTransitions();

    /** @var \Spatie\IcalendarGenerator\Timezones\TimezoneTransition $first */
    $transition = $transitions[1];
    assertEquals('2000-03-19T03:45:00', $transition->start->format('Y-m-d\TH:i:s'));
    assertEquals(TimezoneEntryType::Standard, $transition->type);
    assertEquals(createOffset(13, 45), $transition->offsetFrom);
    assertEquals(createOffset(12, 45), $transition->offsetTo);

    /** @var \Spatie\IcalendarGenerator\Timezones\TimezoneTransition $first */
    $transition = $transitions[2];
    assertEquals('2000-10-01T02:45:00', $transition->start->format('Y-m-d\TH:i:s'));
    assertEquals(TimezoneEntryType::Daylight, $transition->type);
    assertEquals(createOffset(12, 45), $transition->offsetFrom);
    assertEquals(createOffset(13, 45), $transition->offsetTo);
});

test('it can work with negative offsets that are not whole hours', function () {
    $resolver = new TimezoneTransitionsResolver(
        new DateTimeZone('America/St_Johns'),
        new DateTime('2024-01-01'),
        new DateTime('2024-01-01')
    );

    $transitions = $resolver->getTransitions();

    /** @var \Spatie\IcalendarGenerator\Timezones\TimezoneTransition $first */
    $transition = $transitions[0];
    assertEquals('2023-11-05T02:00:00', $transition->start->format('Y-m-d\TH:i:s'));
    assertEquals(TimezoneEntryType::Standard, $transition->type);
    assertEquals(createOffset(2, 30, true), $transition->offsetFrom);
    assertEquals(createOffset(3, 30, true), $transition->offsetTo);

    /** @var \Spatie\IcalendarGenerator\Timezones\TimezoneTransition $first */
    $transition = $transitions[1];
    assertEquals('2024-03-10T02:00:00', $transition->start->format('Y-m-d\TH:i:s'));
    assertEquals(TimezoneEntryType::Daylight, $transition->type);
    assertEquals(createOffset(3, 30, true), $transition->offsetFrom);
    assertEquals(createOffset(2, 30, true), $transition->offsetTo);
});

test('it can use UTC as timezone', function () {
    $resolver = new TimezoneTransitionsResolver(
        new DateTimeZone('UTC'),
        new DateTime('2000-01-01'),
        new DateTime()
    );

    $transitions = $resolver->getTransitions();

    /** @var \Spatie\IcalendarGenerator\Timezones\TimezoneTransition $first */
    $transition = $transitions[0];
    assertEquals('1999-04-06T00:00:00', $transition->start->format('Y-m-d\TH:i:s'));
    assertEquals(TimezoneEntryType::Standard, $transition->type);
    assertEquals(createOffset(0, 0), $transition->offsetFrom);
    assertEquals(createOffset(0, 0), $transition->offsetTo);
});

test('it describes the offset of dates before the first transition', function (string $timezone, string $date, string $start, string $offset, array $laterStarts) {
    $resolver = new TimezoneTransitionsResolver(
        new DateTimeZone($timezone),
        new DateTimeImmutable($date, new DateTimeZone($timezone)),
        new DateTimeImmutable($date, new DateTimeZone($timezone))
    );

    $transitions = $resolver->getTransitions();

    assertEquals($start, $transitions[0]->start->format('Y-m-d\TH:i:s'));
    assertEquals(TimezoneEntryType::Standard, $transitions[0]->type);
    assertEquals($offset, $transitions[0]->offsetFrom->format('%R%H%I'));
    assertEquals($offset, $transitions[0]->offsetTo->format('%R%H%I'));
    assertEquals($laterStarts, array_map(
        fn (TimezoneTransition $transition) => $transition->start->format('Y-m-d\TH:i:s'),
        array_slice($transitions, 1)
    ));
})->with([
    // Changed its offset once, on 1 March 2024
    'Kazakhstan' => ['Asia/Almaty', '2024-01-15 10:00', '2023-04-20T10:00:00', '+0600', ['2024-03-01T00:00:00']],
    // Changes its offset around Ramadan, more than ten months after the previous change
    'Morocco' => ['Africa/Casablanca', '2025-02-10 10:00', '2024-05-16T10:00:00', '+0100', ['2025-02-23T03:00:00', '2025-04-06T02:00:00']],
]);

test('it does not add an extra transition when there is one before the first date', function () {
    $date = new DateTimeImmutable('2024-01-15 10:00', new DateTimeZone('Europe/Brussels'));

    $transitions = (new TimezoneTransitionsResolver($date->getTimezone(), $date, $date))->getTransitions();

    assertEquals(
        ['2023-10-29T03:00:00', '2024-03-31T02:00:00'],
        array_map(fn (TimezoneTransition $transition) => $transition->start->format('Y-m-d\TH:i:s'), $transitions)
    );
});

test('transition start datetime is not in UTC to prevent Z suffix in VTIMEZONE DTSTART', function () {
    $resolver = new TimezoneTransitionsResolver(
        new DateTimeZone('Europe/Brussels'),
        new DateTime('2000-01-01'),
        new DateTime()
    );

    $transitions = $resolver->getTransitions();

    foreach ($transitions as $transition) {
        assertNotEquals(
            'UTC',
            $transition->start->getTimezone()->getName(),
            'VTIMEZONE DTSTART must be local date-time per RFC 5545 §3.6.5, DateTime must not carry UTC timezone'
        );
    }
});

test('it resolves offsets for timezone abbreviations and fixed offsets without transitions', function (string $timezone, int $hours, int $minutes, bool $inverted) {
    $resolver = new TimezoneTransitionsResolver(
        new DateTimeZone($timezone),
        new DateTimeImmutable('2026-07-01 10:00:00', new DateTimeZone($timezone)),
        new DateTimeImmutable('2026-07-01 11:00:00', new DateTimeZone($timezone))
    );

    $transitions = $resolver->getTransitions();

    assertEquals(1, count($transitions));
    assertEquals('2025-10-04T10:00:00', $transitions[0]->start->format('Y-m-d\TH:i:s'));
    assertEquals(TimezoneEntryType::Standard, $transitions[0]->type);
    assertEquals(createOffset($hours, $minutes, $inverted), $transitions[0]->offsetFrom);
    assertEquals(createOffset($hours, $minutes, $inverted), $transitions[0]->offsetTo);
})->with([
    'EDT' => ['EDT', 4, 0, true],
    'EST' => ['EST', 5, 0, true],
    'NST' => ['NST', 3, 30, true],
    'ACDT' => ['ACDT', 10, 30, false],
    '+05:45' => ['+05:45', 5, 45, false],
    '-00:30' => ['-00:30', 0, 30, true],
    '-04:00' => ['-04:00', 4, 0, true],
    '+00:00' => ['+00:00', 0, 0, false],
]);
