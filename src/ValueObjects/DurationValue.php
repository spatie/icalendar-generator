<?php

namespace Spatie\IcalendarGenerator\ValueObjects;

use DateInterval;

class DurationValue
{
    public static function create(DateInterval|string $interval): DurationValue
    {
        if ($interval instanceof DateInterval) {
            return new self($interval);
        }

        return new self(new DateInterval($interval));
    }

    protected function __construct(protected DateInterval $interval)
    {
    }

    public function invert(): self
    {
        $this->interval->invert = 1;

        return $this;
    }

    public function format(): string
    {
        $value = $this->interval->invert ? '-P' : 'P';

        $days = $this->resolveDays();

        if ($days > 0) {
            $value .= "{$days}D";
        }

        if ($this->interval->s > 0 || $this->interval->i > 0 || $this->interval->h > 0) {
            $value .= 'T';
        }

        if ($this->interval->h > 0) {
            $value .= "{$this->interval->h}H";
        }

        if ($this->interval->i > 0) {
            $value .= "{$this->interval->i}M";
        }

        if ($this->interval->s > 0) {
            $value .= "{$this->interval->s}S";
        }

        if ($value == "P" || $value == "-P") {
            return "PT0S";
        }

        return $value;
    }

    /**
     * A duration has no unit for months and years. DateTime::diff() also provides the total number of days.
     */
    protected function resolveDays(): int
    {
        if (($this->interval->y !== 0 || $this->interval->m !== 0) && $this->interval->days !== false) {
            return $this->interval->days;
        }

        return $this->interval->d;
    }
}
