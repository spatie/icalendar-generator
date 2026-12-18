<?php

use function PHPUnit\Framework\assertEquals;
use Spatie\IcalendarGenerator\Enums\EventStatus;
use Spatie\IcalendarGenerator\Properties\Parameter;

use Spatie\IcalendarGenerator\ValueObjects\DateTimeValue;

test('it replaces all illegal characters', function () {
    assertEquals(
        'a backslash \\\\ ',
        (new Parameter('', 'a backslash \ '))->getValue()
    );

    assertEquals(
        'a quote ^\' ',
        (new Parameter('', 'a quote " '))->getValue()
    );

    assertEquals(
        'a comma \\, ',
        (new Parameter('', 'a comma , '))->getValue()
    );

    assertEquals(
        'a point-comma \\; ',
        (new Parameter('', 'a point-comma ; '))->getValue()
    );

    assertEquals(
        'a return ^n ',
        (new Parameter('', 'a return '.PHP_EOL.' '))->getValue()
    );

    assertEquals(
        'a circumflex accent ^^ ',
        (new Parameter('', 'a circumflex accent ^ '))->getValue()
    );
});

test('it can disable escaping', function () {
    assertEquals(
        'a backslash \ ',
        (new Parameter('', 'a backslash \ ', true))->getValue()
    );

    assertEquals(
        'a quote " ',
        (new Parameter('', 'a quote " ', true))->getValue()
    );

    assertEquals(
        'a comma , ',
        (new Parameter('', 'a comma , ', true))->getValue()
    );

    assertEquals(
        'a point-comma ; ',
        (new Parameter('', 'a point-comma ; ', true))->getValue()
    );

    assertEquals(
        'a return \n ',
        (new Parameter('', 'a return \n ', true))->getValue()
    );

    assertEquals(
        'a return ^ ',
        (new Parameter('', 'a return ^ ', true))->getValue()
    );
});

test('it encodes parameter newlines', function (string $newline) {
    assertEquals(
        'First^nSecond',
        Parameter::create('CN', "First{$newline}Second")->getValue()
    );
})->with([
    'LF' => ["\n"],
    'CRLF' => ["\r\n"],
    'CR' => ["\r"],
]);

test('it preserves literal caret escapes beside parameter newlines', function () {
    assertEquals(
        "one^^n^ntwo^^'^nthree^^^^^nfour",
        Parameter::create('CN', "one^n\r\ntwo^'\rthree^^\nfour")->getValue()
    );
});

test('it preserves parameter newlines when escaping is disabled', function (string $newline) {
    $value = "First{$newline}Second";

    assertEquals($value, Parameter::create('CN', $value, true)->getValue());
})->with([
    'LF' => ["\n"],
    'CRLF' => ["\r\n"],
    'CR' => ["\r"],
]);

test('it can format a boolean', function () {
    assertEquals(
        'TRUE',
        (new Parameter('RSVP', true))->getValue()
    );

    assertEquals(
        'FALSE',
        (new Parameter('RSVP', false))->getValue()
    );
});

test('it can format an enum', function () {
    assertEquals(
        'CANCELLED',
        (new Parameter('', EventStatus::Cancelled))->getValue()
    );
});

test('it can format a DateTime value', function () {
    $dateTime = new DateTime('16 may 1994');

    assertEquals(
        '19940516T000000',
        (new Parameter('X-DATE', DateTimeValue::create($dateTime)))->getValue()
    );

    assertEquals(
        '19940516',
        (new Parameter('X-DATE', DateTimeValue::create($dateTime, false)))->getValue()
    );
});

test('it writes the value type before a boolean for a VALUE parameter', function (string $name) {
    assertEquals(
        'BOOLEAN:TRUE',
        (new Parameter($name, true))->getValue()
    );

    assertEquals(
        'BOOLEAN:FALSE',
        (new Parameter($name, false))->getValue()
    );
})->with(['VALUE', 'value']);

test('it writes the value type before a DateTime value for a VALUE parameter', function (string $name) {
    $dateTime = new DateTime('16 may 1994');

    assertEquals(
        'DATE-TIME:19940516T000000',
        (new Parameter($name, DateTimeValue::create($dateTime)))->getValue()
    );

    assertEquals(
        'DATE:19940516',
        (new Parameter($name, DateTimeValue::create($dateTime, false)))->getValue()
    );
})->with(['VALUE', 'value']);

test('it does not add a value type for other values of a VALUE parameter', function () {
    assertEquals(
        'DATE',
        (new Parameter('VALUE', 'DATE'))->getValue()
    );
});
