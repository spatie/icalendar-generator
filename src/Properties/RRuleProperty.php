<?php

namespace Spatie\IcalendarGenerator\Properties;

use Spatie\IcalendarGenerator\ValueObjects\RRule;

class RRuleProperty extends Property
{
    public static function create(string $name, RRule $recurrenceRule, bool $untilInUtc = false): self
    {
        return new self($name, $recurrenceRule, $untilInUtc);
    }

    public function __construct(
        string $name,
        protected RRule $recurrenceRule,
        protected bool $untilInUtc = false,
    ) {
        $this->name = $name;
    }

    public function getValue(): string
    {
        $segments = [];

        foreach ($this->recurrenceRule->compose($this->untilInUtc) as $property => $value) {
            $segments[] = "{$property}={$value}";
        }

        return implode(';', $segments);
    }

    public function getOriginalValue(): RRule
    {
        return $this->recurrenceRule;
    }
}
