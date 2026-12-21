<?php

namespace Spatie\IcalendarGenerator\ValueObjects;

use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use LogicException;
use Spatie\IcalendarGenerator\Timezones\HasTimezones;
use Spatie\IcalendarGenerator\Timezones\TimezoneRangeCollection;

class DateTimeValue implements HasTimezones
{
    public static function create(
        DateTimeInterface $dateTime,
        bool $withTime = true,
        bool $withTimezone = true,
    ): self {
        return new self($dateTime, $withTime, $withTimezone);
    }

    public static function createUtc(DateTimeInterface $dateTime): self
    {
        $utc = new DateTimeZone('UTC');

        return new self(
            $dateTime instanceof DateTimeImmutable
                ? $dateTime->setTimezone($utc)
                : DateTime::createFromInterface($dateTime)->setTimezone($utc),
            utc: true,
        );
    }

    public function __construct(
        protected DateTimeInterface $dateTime,
        protected bool $withTime = true,
        protected bool $withTimezone = true,
        protected bool $utc = false,
    ) {
    }

    public function disableTimezone(): self
    {
        if ($this->utc) {
            throw new LogicException('A UTC date-time value cannot be written without a time zone');
        }

        $this->withTimezone = false;

        return $this;
    }

    public function format(): string
    {
        $format = $this->withTime ? 'Ymd\THis' : 'Ymd';

        return $this->resolveDateTime()->format($format);
    }

    public function hasTime(): bool
    {
        return $this->withTime;
    }

    public function withTimezone(): bool
    {
        return $this->withTimezone;
    }

    public function getDateTime(): DateTimeInterface
    {
        return $this->dateTime;
    }

    public function getTimezone(): DateTimeZone
    {
        return $this->resolveDateTime()->getTimezone();
    }

    public function hasNamedTimezone(): bool
    {
        return $this->dateTime->getTimezone()->getLocation() !== false;
    }

    /**
     * @deprecated Use DateTimeValue::createUtc() to build a UTC value.
     */
    public function convertToTimezone(DateTimeZone $dateTimeZone): self
    {
        if (! $this->withTime) {
            return $this;
        }

        $dateTime = $this->dateTime instanceof DateTimeImmutable
            ? DateTime::createFromImmutable($this->dateTime)
            : clone $this->dateTime;

        $this->dateTime = $dateTime->setTimezone($dateTimeZone);

        return $this;
    }

    public function getTimezoneRangeCollection(): TimezoneRangeCollection
    {
        return TimezoneRangeCollection::create()->add($this->dateTime);
    }

    public function __toString(): string
    {
        return $this->format();
    }

    protected function resolveDateTime(): DateTimeInterface
    {
        if (! $this->withTime) {
            return $this->dateTime;
        }

        if (! $this->withTimezone) {
            return $this->dateTime;
        }

        if ($this->hasNamedTimezone()) {
            return $this->dateTime;
        }

        return DateTimeImmutable::createFromInterface($this->dateTime)->setTimezone(new DateTimeZone('UTC'));
    }
}
