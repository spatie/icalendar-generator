# Changelog

All notable changes to `icalendar-generator` will be documented in this file

## 3.4.1 - 2026-12-24

Three fixes for recurrence dates and timezone definitions.

* Extend automatic timezone coverage through an explicit recurrence `UNTIL`, including one in UTC or another timezone, in #192.
* Include the initial timezone offset when an event precedes the first generated transition, in #193.
* Write all-day recurrence additions and exceptions as `DATE` values, in #194. Date-only properties no longer include the `TZID` parameter, as RFC 5545 requires.

Thanks @tathankochi for all three contributions.

For `rruleAsString()`, supply the recurrence end using its `$until` argument as well. Rules without `UNTIL`, including count-only rules, still need custom timezone components covering their recurrence. The proposed ten-year fallback was removed because it would leave later occurrences with incorrect offsets.

If you compare generated calendars in snapshots, expect changes to initial timezone observances and date-only properties.

**Full changelog**: https://github.com/spatie/icalendar-generator/compare/3.4.0...3.4.1

## 3.4.0 - 2026-12-21

A round of time zone fixes for abbreviation time zones like `EDT`, for UTC-only properties, and for dates written without a time zone.

### Fix VTIMEZONE offsets for abbreviation timezones (#188)

An event created with a time zone abbreviation like `EDT` got a `VTIMEZONE` with an offset of `+0000`, so calendar apps showed it four hours early (#187). PHP returns no transitions for abbreviations, and the fallback for that case always used an offset of zero. The fallback now uses the real offset of the time zone.

Thanks @MohannadElemary.

### Write VTODO completion times in UTC (#189)

A task completed at 00:15 in Brussels was written as `COMPLETED;TZID=Europe/Brussels:20260516T001500`. RFC 5545 requires `COMPLETED` to be in UTC, so it is now written as `COMPLETED:20260515T221500Z`.

Thanks @ssyunuss.

### Always write UTC-only date-time properties in UTC (#191)

RFC 5545 requires `DTSTAMP`, `LAST-MODIFIED`, an absolute `TRIGGER` and `COMPLETED` to be in UTC. These are now always written in UTC with a `Z`, also when `withoutTimezone()` is used. `withoutTimezone()` now only affects wall-clock properties like `DTSTART`, `DTEND`, `DUE`, `RDATE`, `EXDATE` and the `UNTIL` of a recurrence rule.

If you use `withoutTimezone()` with an alert at an absolute date, its `TRIGGER` changes from a floating time to a fixed UTC moment. Pass the date in the time zone you mean.

`Alert::withoutTimezone()`, `DateTimeValue::convertToTimezone()` and the `$withTime` argument of `createdAt()` and `Todo::completedAt()` are deprecated and will be removed in the next major version.

### Convert abbreviation timezones to UTC (#190)

Dates in a UTC offset time zone (`+02:00`) or an abbreviation time zone (`EDT`) are now written in UTC, without a `VTIMEZONE`. Abbreviations were written with `TZID=EDT` before. That is not an IANA name, so a client that looked up the name itself could still get the time wrong.

```php
Event::create('Meeting')
    ->startsAt(new DateTimeImmutable('2026-07-01 10:00 EDT'));

// DTSTART:20260701T140000Z
```
This also fixes two bugs for UTC offsets. With `withoutTimezone()`, a `+02:00` event at 10:00 was written as 08:00, and it now stays at 10:00. A full day event at 01:00 `+02:00` moved to the previous day, and it now keeps its date.

### What's Changed

* Fix VTIMEZONE offsets for abbreviation timezones by @MohannadElemary in https://github.com/spatie/icalendar-generator/pull/188
* Write VTODO completion times in UTC by @ssyunuss in https://github.com/spatie/icalendar-generator/pull/189
* Convert abbreviation timezones to UTC by @rubenvanassche in https://github.com/spatie/icalendar-generator/pull/190
* Always write UTC-only date-time properties in UTC by @rubenvanassche in https://github.com/spatie/icalendar-generator/pull/191

**Full Changelog**: https://github.com/spatie/icalendar-generator/compare/3.3.9...3.4.0

## 3.3.9 - 2026-12-18

Two fixes for how property parameter values are written.

### Quote parameter values instead of escaping them with backslashes (#185)

Parameter values containing a comma or semicolon were escaped with backslashes, and a colon was not handled at all. RFC 5545 has no backslash escapes in parameters, so calendar apps read them wrongly. A name like `Doe, John` was split into two values with stray backslashes, and a colon in a name ended the parameters early, so the organizer's email address was lost.

Values containing `:`, `;` or `,` are now written as quoted strings, and a backslash is no longer doubled.

```php
Event::create('Planning')
    ->attendee('john@example.com', 'Doe, John');

// ATTENDEE;CN="Doe, John":MAILTO:john@example.com
```
If your tests compare generated output, update the snapshots that contain names or addresses with commas or colons.

Thanks @codemaster844.

### Write plain boolean and date parameter values (#186)

Boolean and date parameter values were written with a type prefix, like `NON-SMOKER=BOOLEAN:TRUE`. RFC 5545 has no such syntax, so parsers read that as `NON-SMOKER=BOOLEAN` followed by the property value `TRUE`. Booleans are now written as `TRUE` or `FALSE`, and dates as their plain value, like `19940516`.

A parameter named `VALUE` keeps the prefix, so `EmptyProperty` with a `VALUE` parameter still produces lines like `DTSTART;VALUE=DATE:20210608`.

### What's Changed

* Quote parameter values instead of escaping them with backslashes by @codemaster844 in https://github.com/spatie/icalendar-generator/pull/185
* Write plain boolean and date parameter values by @rubenvanassche in https://github.com/spatie/icalendar-generator/pull/186

**Full Changelog**: https://github.com/spatie/icalendar-generator/compare/3.3.8...3.3.9

## 3.3.8 - 2026-12-17

### Honor `withoutTimezone` for recurrence dates (#183)

Calling `withoutTimezone()` on a recurring event or todo removed the timezone from `DTSTART`, but the extra dates from `repeatOn()` and the exceptions from `doNotRepeatOn()` still carried a `TZID`. A floating event at 14:30 was then paired with an exception at 14:30 in a specific timezone, so the exception could miss the occurrence it was meant to remove.

`RDATE` and `EXDATE` now follow the timezone setting of the component. The dates are cloned before the timezone is dropped, so rendering a floating copy leaves the original zoned dates intact.

```php
Event::create()
    ->startsAt($date)
    ->repeatOn($date->modify('+1 week'))
    ->doNotRepeatOn($date->modify('+2 weeks'))
    ->withoutTimezone();

// RDATE;VALUE=DATE-TIME:20260523T143000
// EXDATE;VALUE=DATE-TIME:20260530T143000
```
Thanks @manch1915.

### What's Changed

* Honor withoutTimezone for recurrence dates by @manch1915 in https://github.com/spatie/icalendar-generator/pull/183

**Full Changelog**: https://github.com/spatie/icalendar-generator/compare/3.3.7...3.3.8

## 3.3.7 - 2026-12-16

### What changed

- Write recurrence-rule `UNTIL` as a DATE when an event or todo has a date-only `DTSTART`, as required by RFC 5545 section 3.3.10.
- Write `UNTIL` in UTC for explicit STANDARD and DAYLIGHT recurrence rules inside VTIMEZONE. Their `DTSTART` remains local.
- Add regression coverage for mutable and immutable dates, timezone suppression, midnight rollover, repeated rendering, and shared rules. See #182.

Existing timed and floating output, raw RRULE strings, direct rule serialization defaults, rules without UNTIL, and caller-owned dates are unchanged. No dependency or PHP requirement changes. Requires PHP 8.4 or higher.

Validation: all 12 new regression cases fail without the fix and pass with it. The suite passes with 231 tests and 760 assertions. PHPStan and styling pass locally with both lowest and stable dependencies on PHP 8.4. GitHub CI passes on the PR and merged commit across PHP 8.4, 8.5, and 8.6 with lowest and stable dependencies, plus PHPStan and styling. Comparing 180 full calendars and 140 direct serializations found only the 60 intended UNTIL changes; the other 260 outputs are byte-identical.

This patch contains only #182 and the preceding changelog update since 3.3.6.

**Full changelog**: https://github.com/spatie/icalendar-generator/compare/3.3.6...3.3.7

## 3.3.6 - 2026-12-16

### What's changed

- Write recurrence-rule `UNTIL` values in UTC when an event or todo has a UTC or timezone-aware `DTSTART`, as required by RFC 5545 section 3.3.10. This prevents strict calendar readers from rejecting the rule or dropping its last occurrence. Thanks to @codemaster844 for #181.
- Extend regression coverage for UTC starts, daylight-saving changes, fractional offsets crossing midnight, different start and end timezones, shared recurrence rules, repeated rendering, and caller-date preservation.

Floating components, raw recurrence strings, direct recurrence-rule serialization, and existing all-day output are unchanged. Existing method calls remain compatible. No dependency or PHP requirement changes. Requires PHP 8.4 or higher.

Validation: 219 tests (692 assertions), PHPStan, and styling pass locally with both lowest and stable dependencies on PHP 8.4. Nine targeted regression cases fail without the fix and pass with it. Independent parser checks accept all 12 corrected zoned rules and include their final occurrence. Across 96 full-calendar comparisons, only the 12 intended zoned UNTIL lines change. GitHub CI passes on PHP 8.4, 8.5, and 8.6 with lowest and stable dependencies, plus PHPStan and styling.

**Full changelog**: https://github.com/spatie/icalendar-generator/compare/3.3.5...3.3.6

## 3.3.5 - 2026-12-16

### What's changed

- Write zoned absolute alarm triggers as UTC DATE-TIME values, as required by RFC 5545 section 3.8.6.3. The scheduled instant is preserved across timezone offsets and daylight-saving transitions. Thanks to @manch1915 (Levon Oganesian) for #180.
- Expand regression coverage for mutable and immutable dates, DST boundaries and repeated hours, midnight rollover, negative half-hour offsets, UTC, repeated rendering, and caller-date preservation.

Relative alarms and other date output are unchanged. The explicit `withoutTimezone()` option retains its existing floating-time output. No public API or dependency changes. Requires PHP 8.4 or higher.

Validation: 209 tests (668 assertions), PHPStan and styling pass locally with both lowest and stable dependencies on PHP 8.4. The regression cases fail without the fix. Full-calendar comparisons across 423 timezone forms found changes only in absolute TRIGGER lines, with every UTC value preserving the original instant. GitHub CI passes on PHP 8.4, 8.5 and 8.6 with lowest and stable dependencies, plus PHPStan and styling.

**Full changelog**: https://github.com/spatie/icalendar-generator/compare/3.3.4...3.3.5

## 3.3.4 - 2026-12-15

### What's changed

- Keep double quotes literal in calendar TEXT values, including SUMMARY, DESCRIPTION, and LOCATION, as required by RFC 5545 section 3.3.11. This removes the invalid backslash escape before double quotes. Thanks to @mokshupadhyay for #177.
- Fix the Todo examples in the README. Thanks to @manch1915 for #179.

Backslash, comma, semicolon, and newline escaping is unchanged. Parameter encoding is unchanged. No public API or dependency changes. Requires PHP 8.4 or higher.

Validation: 187 tests (558 assertions), PHPStan, and styling pass locally with both lowest and stable dependencies on PHP 8.4. The quote regression test fails without the fix and passes with it. All eight checks pass on both the PR and the merged commit, covering lowest and stable dependencies on PHP 8.4, 8.5, and 8.6, plus PHPStan and styling.

**Full changelog**: https://github.com/spatie/icalendar-generator/compare/3.3.3...3.3.4

## 3.3.3 - 2026-12-15

### What's changed

- Fix generated VTIMEZONE offsets for negative fractional-hour timezones. America/St_Johns now emits -03:30 standard time and -02:30 daylight time; Pacific/Marquesas now emits -09:30. Thanks to @samipuro for #178.
- Add regression coverage for serialized negative and positive half-hour, whole-hour, and zero offsets.

Positive, whole-hour, and zero offsets are unchanged. No public API or dependency changes. Requires PHP 8.4 or higher.

Validation: 187 tests (558 assertions), PHPStan, and styling pass locally. GitHub CI passes with lowest and stable dependencies on PHP 8.4, 8.5, and 8.6, plus PHPStan and styling. Complete VTIMEZONE output comparisons across 419 timezones for the checked 2023-2024 transition window found changes only in the corrected negative fractional-hour offset lines.

**Full changelog**: https://github.com/spatie/icalendar-generator/compare/3.3.2...3.3.3

## 3.3.2 - 2026-11-06

### What's changed

- Improve large-calendar generation performance by avoiding repeated copies of accumulated component lines. Thanks to @ptweezy for #174.
- Preserve existing output ordering and named property-alias overwrite behavior, including collisions across sibling and nested components. Add regression coverage for these cases.
- Extend CI coverage to PHP 8.6 alongside PHP 8.4 and 8.5 (#175).
- Update the README sponsor image URL and include the previous release's changelog entry.

No public API, PHP requirement, or dependency changes in this release. Requires PHP 8.4 or higher.

Validation: 179 tests (543 assertions), PHPStan, and style checks pass. GitHub CI passes with lowest and stable dependencies on PHP 8.4, 8.5, and 8.6. Independent byte/key parity checks match the previous implementation across 74 asymmetric calendars and custom payloads, including folded Unicode lines and named aliases.

**Full changelog**: https://github.com/spatie/icalendar-generator/compare/3.3.1...3.3.2

## 3.3.1 - 2026-10-19

### What changed

- Normalize CRLF, CR and LF in parameter values before RFC 6868 encoding, including organizer and attendee names. Preserve literal carets and the escaping bypass. (#173)
- Update test tooling to Pest 5 and snapshot plugin 2.4, test PHP 8.4 and 8.5 with lowest and latest dependencies, and run PHPStan for pull requests.
- Replace styling auto-commits with reproducible, read-only Composer style checks.

Requires PHP 8.4 or higher. No public API breaking changes.

Validation: all 177 tests (541 assertions) pass across the four PHP/dependency combinations; PHPStan and style checks pass.

## 3.3.0 - 2026-03-18

Fix VTIMEZONE DTSTART to use local wall-clock time per RFC 5545 §3.6.5

## 3.2.1 - 2026-01-05

### What's Changed

* Fix: normalize CRLF and CR newlines before escaping in TextProperty by @gnutix in https://github.com/spatie/icalendar-generator/pull/166

### New Contributors

* @gnutix made their first contribution in https://github.com/spatie/icalendar-generator/pull/166

**Full Changelog**: https://github.com/spatie/icalendar-generator/compare/3.2.0...3.2.1

## 3.2.0 - 2025-12-03

### Breaking Change

All day events no longer get an extra day added, due to revert of #128.
Any logic that uses the `fullDay` method needs to be modified, if this behaviour was written between 2.6.2 - 2024-05-08 and 3.2.0 - 2025-12-03

See [UPGRADING.md](UPGRADING.md) for what to change in your code.

## 3.1.1 - 2025-11-18

### What's Changed

* ci: add tests for PHP 8.5 by @Chris53897 in https://github.com/spatie/icalendar-generator/pull/160
* fix: full timezone offset issue half hour by @atymic in https://github.com/spatie/icalendar-generator/pull/165

### New Contributors

* @atymic made their first contribution in https://github.com/spatie/icalendar-generator/pull/165

**Full Changelog**: https://github.com/spatie/icalendar-generator/compare/3.1.0...3.1.1

## 3.1.0 - 2025-10-24

### What's Changed

* Update issue template by @AlexVanderbist in https://github.com/spatie/icalendar-generator/pull/155
* feat(Added VTODO) by @xtay2 in https://github.com/spatie/icalendar-generator/pull/157
* Fixed a bug with unix timezeones offsets not following spec

**Full Changelog**: https://github.com/spatie/icalendar-generator/compare/3.0.0...3.1.0

## 3.0.0 - 2025-04-17

### What's Changed

* Removed dependency on spatie/enum and use PHP native enums
* Cleanup of the code base with PHPStan static analysis
* Rework of payload construction
* Use more modern PHP standards
* allow for zero-second durations. by @peccator085 in https://github.com/spatie/icalendar-generator/pull/150

You can find the upgrade notes in `UPGRADING.MD`, should be a smooth update since the only breaking change are another enum convention.

**Full Changelog**: https://github.com/spatie/icalendar-generator/compare/2.9.2...3.0.0

## 2.9.2 - 2025-03-21

### What's Changed

* feat: Add sequence to event by @andrewbroberg in https://github.com/spatie/icalendar-generator/pull/151

### New Contributors

* @andrewbroberg made their first contribution in https://github.com/spatie/icalendar-generator/pull/151

**Full Changelog**: https://github.com/spatie/icalendar-generator/compare/2.9.1...2.9.2

## 2.9.1 - 2025-01-31

**Full Changelog**: https://github.com/spatie/icalendar-generator/compare/2.9.0...2.9.1

## 2.9.0 - 2024-12-02

### What's Changed

* fix: typo in property name for PeriodValue ($staring to $starting) by @Ayomided in https://github.com/spatie/icalendar-generator/pull/145
* Fix PHP 8.4 deprecations by @nikow13 in https://github.com/spatie/icalendar-generator/pull/146

### New Contributors

* @Ayomided made their first contribution in https://github.com/spatie/icalendar-generator/pull/145

**Full Changelog**: https://github.com/spatie/icalendar-generator/compare/2.8.1...2.9.0

## 2.8.1 - 2024-06-24

### What's Changed

* feat: drop support for PHP \< 8.1 by @Chris53897 in https://github.com/spatie/icalendar-generator/pull/136
* ci: improve ci by @Chris53897 in https://github.com/spatie/icalendar-generator/pull/135
* Fix timezone issue

**Full Changelog**: https://github.com/spatie/icalendar-generator/compare/2.8.0...2.8.1

## 2.8.0 - 2024-05-16

### What's Changed

* feat: use rfc 6868 escaping by @joostdebruijn in https://github.com/spatie/icalendar-generator/pull/131

**Full Changelog**: https://github.com/spatie/icalendar-generator/compare/2.7.0...2.8.0

## 2.7.0 - 2024-05-16

### What's Changed

* feat: improved compatibility all day events for Microsoft products by @joostdebruijn in https://github.com/spatie/icalendar-generator/pull/132

**Full Changelog**: https://github.com/spatie/icalendar-generator/compare/2.6.2...2.7.0

## 2.6.2 - 2024-05-08

### What's Changed

* fix: dtend for full day events should be on the next day at midnight by @joostdebruijn in https://github.com/spatie/icalendar-generator/pull/128

**Full Changelog**: https://github.com/spatie/icalendar-generator/compare/2.6.1...2.6.2

## 2.6.1 - 2024-02-26

### What's Changed

* upgrade nesbot/carbon to allow sf7 by @nikow13 in https://github.com/spatie/icalendar-generator/pull/121

### New Contributors

* @nikow13 made their first contribution in https://github.com/spatie/icalendar-generator/pull/121

**Full Changelog**: https://github.com/spatie/icalendar-generator/compare/2.6.0...2.6.1

## 2.6.0 - 2024-02-14

- Carbon is not mandatory, we can use php DateTime objects (#115)

## 2.5.6 - 2023-03-24

- Fix bugs introduced with previous pr

## 2.5.5 - 2023-03-10

- Allow adding rrules as string (#110)

## 2.5.4 - 2023-01-25

### What's Changed

- Fix PHP 7.4 and test issues by @htto in https://github.com/spatie/icalendar-generator/pull/106

### New Contributors

- @htto made their first contribution in https://github.com/spatie/icalendar-generator/pull/106

**Full Changelog**: https://github.com/spatie/icalendar-generator/compare/2.5.3...2.5.4

## 2.5.3 - 2023-01-24

- fix syntax error

**Full Changelog**: https://github.com/spatie/icalendar-generator/compare/2.5.2...2.5.3

## 2.5.2 - 2023-01-23

- Add embedded attachments to Events (#104)

## 2.5.1 - 2022-10-26

### What's Changed

- Refactor all tests to PEST by @alexmanase in https://github.com/spatie/icalendar-generator/pull/100
- Fix GEO coordinates on locale with comma as decimal separator by @cweiske in https://github.com/spatie/icalendar-generator/pull/99

### New Contributors

- @alexmanase made their first contribution in https://github.com/spatie/icalendar-generator/pull/100

**Full Changelog**: https://github.com/spatie/icalendar-generator/compare/2.5.0...2.5.1

## 2.5.0 - 2022-10-10

### What's Changed

- Add google meet and microsoft teams to event by @MammutAlex in https://github.com/spatie/icalendar-generator/pull/98

### New Contributors

- @MammutAlex made their first contribution in https://github.com/spatie/icalendar-generator/pull/98

**Full Changelog**: https://github.com/spatie/icalendar-generator/compare/2.4.0...2.5.0

## 2.4.0 - 2022-09-08

### What's Changed

- `then` -> `than` by @edalzell in https://github.com/spatie/icalendar-generator/pull/85
- Add calendar source parameter by @cweiske in https://github.com/spatie/icalendar-generator/pull/95

**Full Changelog**: https://github.com/spatie/icalendar-generator/compare/2.3.3...2.4.0

## 2.3.3 - 2022-02-10

- Use UTC timezone for default DTSTAMP value (#78)

## 2.3.2 - 2020-11-25

- add support for adding images to an event (#71)

## 2.3.1 - 2020-11-02

- add support for requires RSVP on attendees (#67)
- fix an issue in the timezone time range calculation where the max value would always be today

## 2.3.0 - 2020-08-20

- add support for attachments on events
- add a new expectation testing mechanism for internal tests

## 2.2.2 - 2020-08-19

- fix date timezones on all day events (#55)

## 2.2.1 - 2020-07-08

- fix coordinates with Apple calendar (#51)

## 2.2.0 - 2020-06-08

- follow the RFC more exactly with full days
- add support for multiple value types within parameters
- add an `EmptyProperty` without value and only parameters

## 2.1.1 - 2020-03-03

- allow a full day event without specifying the end date

## 2.1.0 - 2020-02-19

- add the use 'Z' within UTC timestamps and remove the TZID parameter

## 2.0.2 - 2020-01-07

- fix positive timezone offsets

## 2.0.1 - 2020-01-07

- fix case when getTransitions() returns a false value (#38)

## 2.0.0 - 2020-11-26

- add support for timezones with automatically generated components
- add `Timezone` and `TimezoneEntry` components
- add support for basic RRULE's
- add support for repeating events on specific dates
- add support for not repeating events on specific dates
- add valueObjects for most used types
- remove `final` classes
- remove support for \< PHP 7.4
- add Psalm typechecking

## 1.0.6 - 2020-11-26

- add support for PHP 8.0

## 1.0.5 - 2020-10-09

- add support for url's for events (#31)

## 1.0.4 - 2020-09-25

- fix timezones on older clients (#30)

## 1.0.3 - 2020-04-29

- fix addresses not working without the name of the address

## 1.0.2 - 2020-03-27

- add escaping in property parameters (#17)

## 1.0.1 - 2020-03-25

- add more conformity to RFC5545 (#13, #14)

## 1.0.0 - 2020-01-17

- initial release
