<?php

namespace Spatie\IcalendarGenerator\Properties;

use Spatie\IcalendarGenerator\ValueObjects\RRule;

class RRuleProperty extends Property
{
    public static function create(
        string $name,
        RRule $recurrenceRule,
        bool $untilInUtc = false,
        bool $untilAsDate = false,
        bool $startingWithTimezone = false,
    ): self {
        return new self($name, $recurrenceRule, $untilInUtc, $untilAsDate, $startingWithTimezone);
    }

    public function __construct(
        string $name,
        protected RRule $recurrenceRule,
        protected bool $untilInUtc = false,
        protected bool $untilAsDate = false,
        protected bool $startingWithTimezone = false,
    ) {
        $this->name = $name;
    }

    public function getValue(): string
    {
        $segments = [];

        foreach ($this->recurrenceRule->compose($this->untilInUtc, $this->untilAsDate, $this->startingWithTimezone) as $property => $value) {
            $segments[] = "{$property}={$value}";
        }

        return implode(';', $segments);
    }

    public function getOriginalValue(): RRule
    {
        return $this->recurrenceRule;
    }
}
