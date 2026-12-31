<?php

use Spatie\IcalendarGenerator\Builders\ComponentBuilder;
use Spatie\IcalendarGenerator\Components\Timezone;
use Spatie\IcalendarGenerator\Components\TimezoneEntry;
use Spatie\IcalendarGenerator\Tests\PayloadExpectation;
use Spatie\IcalendarGenerator\Timezones\TimezoneTransitionsResolver;

use function Spatie\Snapshots\assertMatchesSnapshot;

test('it can create a timezone', function () {
    $payload = Timezone::create('Europe/Brussels')->resolvePayload();

    PayloadExpectation::create($payload)
        ->expectPropertyValue('TZID', 'Europe/Brussels');
});

test('it can set a last modified date as UTC', function () {
    $payload = Timezone::create('Europe/Brussels')
        ->lastModified(
            new \DateTime('16 may 2020 12:00:00', new \DateTimeZone('Europe/Brussels'))
        )
        ->resolvePayload();

    PayloadExpectation::create($payload)
        ->expectPropertyValue(
            'LAST-MODIFIED',
            new DateTime('16 may 2020 10:00:00', new DateTimeZone('UTC'))
        );
});

test('it can set an url', function () {
    $payload = Timezone::create('Europe/Brussels')
        ->url('https://spatie.be')
        ->resolvePayload();

    PayloadExpectation::create($payload)
        ->expectPropertyValue('TZURL', 'https://spatie.be');
});

test('it writes an url without escaping', function () {
    $output = Timezone::create('Europe/Brussels')
        ->url('https://example.org/tz?ids=1,2;v=1')
        ->toString();

    expect(explode("\r\n", $output))->toContain('TZURL:https://example.org/tz?ids=1,2;v=1');
});

test('it can add timezone entries', function () {
    $payload = Timezone::create('Europe/Brussels')
        ->entry(createTimezoneEntry())
        ->entry([createTimezoneEntry(), createTimezoneEntry()])
        ->entry(null)
        ->entry(createTimezoneEntry())
        ->resolvePayload();

    PayloadExpectation::create($payload)->expectSubComponentCount(4);
});

test('it can write out a timezone', function () {
    $timezone = Timezone::create('Europe/Brussels')
        ->lastModified(new DateTime('16 may 2020 12:00:00', new DateTimeZone('Europe/Brussels')))
        ->url('https://spatie.be')
        ->entry(createTimezoneEntry())
        ->resolvePayload();

    $output = (new ComponentBuilder($timezone))->build();

    assertMatchesSnapshot($output);
});

test('it writes resolved timezone offsets correctly', function (string $identifier, array $expectedOffsets) {
    $resolver = new TimezoneTransitionsResolver(
        new DateTimeZone($identifier),
        new DateTime('2024-01-01'),
        new DateTime('2024-01-01')
    );

    $timezone = Timezone::create($identifier);

    foreach ($resolver->getTransitions() as $transition) {
        $timezone->entry(TimezoneEntry::createFromTransition($transition));
    }

    preg_match_all('/TZOFFSET(?:FROM|TO):([+-]\d{4})/', $timezone->toString(), $matches);

    expect($matches[1])->toBe($expectedOffsets);
})->with([
    'Newfoundland standard and daylight' => ['America/St_Johns', ['-0230', '-0330', '-0330', '-0230']],
    'Marquesas' => ['Pacific/Marquesas', ['-0930', '-0930']],
    'Kolkata' => ['Asia/Kolkata', ['+0530', '+0530']],
    'Adelaide daylight and standard' => ['Australia/Adelaide', ['+0930', '+1030', '+1030', '+0930']],
    'negative whole hours' => ['America/New_York', ['-0400', '-0500', '-0500', '-0400']],
    'positive whole hours' => ['Europe/Brussels', ['+0200', '+0100', '+0100', '+0200']],
    'zero' => ['UTC', ['+0000', '+0000']],
]);
