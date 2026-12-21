<?php

use function PHPUnit\Framework\assertEquals;

use Spatie\IcalendarGenerator\ValueObjects\DateTimeValue;

test('it can update the timezone of a DateTime', function () {
    $datetime = new DateTime('16 may 2020 12:00:00', new DateTimeZone('Europe/Brussels'));

    $value = DateTimeValue::create($datetime)->convertToTimezone(
        new DateTimeZone('UTC')
    );

    assertEquals(
        '20200516T100000',
        $value->format()
    );
});

test('it can update the timezone of a DateTime immutable', function () {
    $datetime = new DateTimeImmutable('16 may 2020 12:00:00', new DateTimeZone('Europe/Brussels'));

    $value = DateTimeValue::create($datetime)->convertToTimezone(
        new DateTimeZone('UTC')
    );

    assertEquals(
        '20200516T100000',
        $value->format()
    );
});

test('it can convert a value to utc on creation without changing the original date', function () {
    $datetime = new DateTime('16 may 2020 12:00:00', new DateTimeZone('Europe/Brussels'));

    $value = DateTimeValue::createUtc($datetime);

    expect($value->format())->toBe('20200516T100000')
        ->and($value->getDateTime()->getTimezone()->getName())->toBe('UTC')
        ->and($datetime->format('Ymd\THis e'))->toBe('20200516T120000 Europe/Brussels');
});

test('it cannot disable the time zone of a utc value', function () {
    DateTimeValue::createUtc(new DateTime('16 may 2020 12:00:00'))->disableTimezone();
})->throws(LogicException::class);
