<?php

namespace Spatie\IcalendarGenerator\Components\Concerns;

use DateTimeImmutable;
use DateTimeInterface;
use Spatie\IcalendarGenerator\ComponentPayload;
use Spatie\IcalendarGenerator\Components\Event;
use Spatie\IcalendarGenerator\Components\Todo;
use Spatie\IcalendarGenerator\Properties\DateTimeProperty;
use Spatie\IcalendarGenerator\Properties\Parameter;
use Spatie\IcalendarGenerator\Properties\RRuleProperty;
use Spatie\IcalendarGenerator\Properties\TextProperty;
use Spatie\IcalendarGenerator\ValueObjects\DateTimeValue;
use Spatie\IcalendarGenerator\ValueObjects\RRule;

trait HasRRule
{
    /** @var RRule|string|null */
    protected $rrule = null;

    protected ?DateTimeInterface $rruleStarting = null;

    protected ?DateTimeInterface $rruleUntil = null;

    /** @var DateTimeValue[] */
    protected array $recurrenceDates = [];

    /** @var DateTimeValue[] */
    public array $excludedRecurrenceDates = [];

    public function rrule(RRule $rrule): self
    {
        $this->rrule = $rrule;

        return $this;
    }

    public function rruleAsString(string $rrule, ?DateTimeInterface $starting = null, ?DateTimeInterface $until = null): self
    {
        $this->rrule = $rrule;
        $this->rruleStarting = $starting;
        $this->rruleUntil = $until;

        return $this;
    }

    /**
     * @param DateTimeInterface[]|DateTimeInterface $dates
     */
    public function doNotRepeatOn(array|DateTimeInterface $dates, bool $withTime = true): self
    {
        $dates = array_map(
            fn (DateTimeInterface $date) => DateTimeValue::create($date, $withTime),
            is_array($dates) ? $dates : [$dates]
        );

        $this->excludedRecurrenceDates = array_merge($this->excludedRecurrenceDates, $dates);

        return $this;
    }

    /**
     * @param DateTimeInterface[]|DateTimeInterface $dates
     */
    public function repeatOn(array|DateTimeInterface $dates, bool $withTime = true): self
    {
        $dates = array_map(
            fn (DateTimeInterface $date) => DateTimeValue::create($date, $withTime),
            is_array($dates) ? $dates : [$dates]
        );

        $this->recurrenceDates = array_merge($this->recurrenceDates, $dates);

        return $this;
    }

    /**
     * @param bool $startsWithTimezone Whether DTSTART is written as a date-time with a timezone or in UTC
     * @param bool $startsAsDate Whether DTSTART is written as a DATE
     */
    protected function resolveRruleProperties(ComponentPayload $payload, bool $startsWithTimezone = false, bool $startsAsDate = false): self
    {
        if ($this->rrule) {
            $property = is_string($this->rrule)
                ? TextProperty::create('RRULE', $this->rrule)->withoutEscaping()
                : RRuleProperty::create('RRULE', $this->rrule, $startsWithTimezone, $startsAsDate);

            $payload->property($property);
        }

        $withTimezone = match (true) {
            $this instanceof Event, $this instanceof Todo => $this->withTimezone,
            default => true,
        };

        foreach (['RDATE' => $this->recurrenceDates, 'EXDATE' => $this->excludedRecurrenceDates] as $name => $dates) {
            foreach ($dates as $date) {
                if ($startsAsDate) {
                    $date = DateTimeValue::create($date->getDateTime(), withTime: false);
                }

                $value = $withTimezone ? $date : (clone $date)->disableTimezone();
                $payload->property(self::dateTimePropertyWithSpecifiedType($name, $value));
            }
        }

        return $this;
    }

    /**
     * @return array{0: array{0: DateTimeInterface|null, 1: DateTimeInterface|null}|RRule|string|null, 1: DateTimeValue[], 2: DateTimeValue[]}
     */
    protected function getRRuleTimezoneEntries(): array
    {
        return [
            is_string($this->rrule) ? [$this->rruleStarting, $this->rruleUntil] : $this->rrule,
            $this->recurrenceDates,
            $this->excludedRecurrenceDates,
        ];
    }

    protected function getRecurrenceTimezoneEnd(?DateTimeValue $starts): ?DateTimeInterface
    {
        if (! $this->rrule || $starts === null) {
            return null;
        }

        $until = is_string($this->rrule)
            ? $this->rruleUntil
            : $this->rrule->until;

        if ($until === null) {
            return null;
        }

        return DateTimeImmutable::createFromInterface($until)->setTimezone($starts->getTimezone());
    }

    protected static function dateTimePropertyWithSpecifiedType(
        string $name,
        DateTimeValue $dateTimeValue
    ): DateTimeProperty {
        $property = DateTimeProperty::create($name, $dateTimeValue);

        if ($dateTimeValue->hasTime()) {
            $property->addParameter(Parameter::create('VALUE', 'DATE-TIME'));
        }

        return $property;
    }
}
