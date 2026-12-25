<?php

use function PHPUnit\Framework\assertEquals;

use Spatie\IcalendarGenerator\ValueObjects\DurationValue;

test('it can create a duration property type', function () {
    $value = DurationValue::create(new DateInterval('PT5M'));

    assertEquals('PT5M', $value->format());
});

test('it can invert a duration property type', function () {
    $value = DurationValue::create(new DateInterval('PT5M'))->invert();

    assertEquals('-PT5M', $value->format());
});

test('it can create a duration property with all properties', function () {
    $value = DurationValue::create(new DateInterval('P4DT3H2M1S'));

    assertEquals('P4DT3H2M1S', $value->format());
});

test('it can create 0 seconds duration', function () {
    $value = DurationValue::create('PT0S');

    assertEquals('PT0S', $value->format());
});

test('it can use a regular string as duration', function () {
    $value = DurationValue::create('PT5M');

    assertEquals('PT5M', $value->format());
});

test('it uses the total number of days of a difference between dates', function (string $start, string $end, string $expected) {
    $interval = (new DateTime($start))->diff(new DateTime($end));

    assertEquals($expected, DurationValue::create($interval)->format());
})->with([
    'less than a month' => ['2026-01-01', '2026-01-20', 'P19D'],
    'more than a month' => ['2026-01-01', '2026-02-10', 'P40D'],
    'exactly one year' => ['2026-01-01', '2027-01-01', 'P365D'],
    'with a time' => ['2026-01-01 09:00', '2026-03-05 10:30', 'P63DT1H30M'],
    'negative' => ['2026-02-10', '2026-01-01', '-P40D'],
]);
