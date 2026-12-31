<?php

use Spatie\IcalendarGenerator\Properties\UriProperty;
use Spatie\IcalendarGenerator\Tests\PropertyExpectation;

test('it accepts an URI', function () {
    PropertyExpectation::create(new UriProperty('', 'http://this.is/a/valid/uri'))
        ->expectValue('http://this.is/a/valid/uri');

    PropertyExpectation::create(new UriProperty('', 'foo://example.com:8042/over/there?name=ferret#nose'))
        ->expectValue('foo://example.com:8042/over/there?name=ferret#nose');
});

test('it will return an empty string if the URI is not valid', function () {
    PropertyExpectation::create(new UriProperty('', 'i-am-not-valid'))->expectOutput('');
});

test('it can write an URI without validating it', function (string $uri, string $output) {
    PropertyExpectation::create((new UriProperty('', $uri))->withoutValidation())->expectOutput($output);
})->with([
    'reserved characters' => ['https://example.org/a,b;c\\d', 'https://example.org/a,b;c\\d'],
    'no scheme' => ['example.org/cal.ics', 'example.org/cal.ics'],
    'non-ASCII characters' => ['https://example.org/é', 'https://example.org/é'],
    'CRLF' => ["https://example.org\r\nX", 'https://example.org\nX'],
    'CR' => ["https://example.org\rX", 'https://example.org\nX'],
    'LF' => ["https://example.org\nX", 'https://example.org\nX'],
]);
