<?php

use function PHPUnit\Framework\assertEquals;
use Spatie\IcalendarGenerator\Builders\PropertyBuilder;
use Spatie\IcalendarGenerator\Enums\ParticipationStatus;
use Spatie\IcalendarGenerator\Properties\CalendarAddressProperty;
use Spatie\IcalendarGenerator\Tests\PropertyExpectation;
use Spatie\IcalendarGenerator\ValueObjects\CalendarAddress;

test('it can create a calendar property type', function () {
    $property = new CalendarAddressProperty(
        'ORGANIZER',
        new CalendarAddress('ruben@spatie.be')
    );

    PropertyExpectation::create($property)
        ->expectName('ORGANIZER')
        ->expectOutput('MAILTO:ruben@spatie.be')
        ->expectParameterCount(0);
});

test('it can set a name and participation status', function () {
    $property = new CalendarAddressProperty(
        'ORGANIZER',
        new CalendarAddress('ruben@spatie.be', 'Ruben', ParticipationStatus::Accepted)
    );

    PropertyExpectation::create($property)
        ->expectName('ORGANIZER')
        ->expectOutput('MAILTO:ruben@spatie.be')
        ->expectParameterCount(2)
        ->expectParameterValue('CN', 'Ruben')
        ->expectParameterValue('PARTSTAT', ParticipationStatus::Accepted->value);
});

test('it quotes a name with a comma, semicolon or colon', function () {
    $property = new CalendarAddressProperty(
        'ATTENDEE',
        new CalendarAddress('john@example.com', 'Doe, John')
    );

    assertEquals(
        ['ATTENDEE;CN="Doe, John":MAILTO:john@example.com'],
        (new PropertyBuilder($property))->build()
    );
});

test('it can set RSVP to true', function () {
    $property = new CalendarAddressProperty(
        'ATTENDEE',
        new CalendarAddress('ruben@spatie.be', 'Ruben', ParticipationStatus::NeedsAction, true)
    );

    PropertyExpectation::create($property)
        ->expectName('ATTENDEE')
        ->expectOutput('MAILTO:ruben@spatie.be')
        ->expectParameterCount(3)
        ->expectParameterValue('CN', 'Ruben')
        ->expectParameterValue('RSVP', 'TRUE')
        ->expectParameterValue('PARTSTAT', ParticipationStatus::NeedsAction->value);
});
