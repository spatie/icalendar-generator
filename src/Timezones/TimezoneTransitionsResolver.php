<?php

namespace Spatie\IcalendarGenerator\Timezones;

use DateInterval;
use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Exception;
use Spatie\IcalendarGenerator\Enums\TimezoneEntryType;

class TimezoneTransitionsResolver
{
    protected DateTimeImmutable $start;

    protected DateTimeImmutable $end;

    public function __construct(
        protected DateTimeZone $timeZone,
        DateTimeInterface $start,
        DateTimeInterface $end
    ) {
        $this->start = (new DateTimeImmutable($start->format(DATE_ATOM)))->sub(
            new DateInterval('P270D'),
        );
        $this->end = (new DateTimeImmutable($end->format(DATE_ATOM)))->add(
            new DateInterval('P185D')
        );
    }

    /**
     * @return TimezoneTransition[]
     */
    public function getTransitions(): array
    {
        $transitions = $this->timeZone->getTransitions(
            $this->start->getTimestamp(),
            $this->end->getTimestamp(),
        );

        if ($transitions === false) {
            // Fixed-offset and abbreviation timezones (e.g. '+00:00', 'EDT') return false
            // from DateTimeZone::getTransitions(), so synthesize a single STANDARD entry
            // using the timezone's offset at $this->start.
            $transitions = [
                [
                    'isdst' => false,
                    'offset' => $this->timeZone->getOffset($this->start),
                    'ts' => $this->start->getTimestamp(),
                    'abbr' => $this->timeZone->getName(),
                ],
            ];
        }

        if (count($transitions) === 1) {
            // Add a fake transition for UTC for example which does not have transitions
            $transitions[] = [
                'isdst' => $transitions[0]["isdst"],
                'offset' => $transitions[0]["offset"],
                'ts' => $this->start->getTimestamp(),
                'abbr' => $transitions[0]["abbr"],
            ];
        }

        $found = [];
        $previousTransition = $transitions[0];

        // Skip the first to determine the offset
        for ($i = 1; $i < count($transitions); $i++) {
            $transition = $transitions[$i];

            $type = $transition['isdst']
                ? TimezoneEntryType::Daylight
                : TimezoneEntryType::Standard;

            $offsetFrom = $this->resolveOffset($previousTransition['offset']);
            $offsetTo = $this->resolveOffset($transition['offset']);

            $found[] = new TimezoneTransition(
                $this->resolveStartDate((string) $transition['ts'], $previousTransition['offset']),
                $offsetFrom,
                $offsetTo,
                $type
            );

            $previousTransition = $transition;
        }

        return $found;
    }

    protected function resolveOffset(int $offset): DateInterval
    {
        $hours = intdiv($offset, 3600);
        $minutes = intdiv($offset, 60) % 60;

        return $this->resolveInterval($hours, $minutes);
    }

    protected function resolveInterval(int $hours, int $minutes): DateInterval
    {
        $interval = new DateInterval(
            'PT'.abs($hours).'H'.abs($minutes).'M'
        );

        if ($hours < 0 || $minutes < 0) {
            $interval->invert = 1;
        }

        return $interval;
    }

    protected function resolveStartDate(string $timestamp, int $utcOffsetBefore): DateTime
    {
        // Compute the local wall-clock onset time from the UTC transition instant
        // and the UTC offset that was in effect BEFORE the transition.
        // RFC 5545 §3.6.5 requires DTSTART to be local date-time (no "Z" suffix),
        // so we must NOT use a UTC-named DateTimeZone.
        $utcInstant = DateTime::createFromFormat('U', $timestamp, new DateTimeZone('UTC'));

        if ($utcInstant === false) {
            throw new Exception('Could not create DateTime from timestamp');
        }

        // Add the previous UTC offset to get the local onset time
        $localTimestamp = $utcInstant->getTimestamp() + $utcOffsetBefore;

        $localStart = DateTime::createFromFormat('U', (string) $localTimestamp);

        if ($localStart === false) {
            throw new Exception('Could not create DateTime from timestamp');
        }

        return $localStart;
    }
}
