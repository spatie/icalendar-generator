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
        $this->cleanupUtcOffsetTimezones();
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

        return $this->dateTime->format($format);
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

    protected function cleanupUtcOffsetTimezones(): void
    {
        $timezone = $this->dateTime->getTimezone();

        if ($timezone === false) {
            return;
        }

        $name = $timezone->getName();

        if (preg_match('/^[+\-]\d{2}:\d{2}$/', $name) !== 1) {
            return;
        }

        $this->dateTime = (clone $this->dateTime)->setTimezone(new DateTimeZone('UTC'));
    }
}
