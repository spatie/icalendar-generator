<?php

namespace Spatie\IcalendarGenerator\Properties;

use BackedEnum;
use Spatie\IcalendarGenerator\ValueObjects\DateTimeValue;
use Stringable;

class Parameter
{
    public static function create(string $name, string|int|bool|BackedEnum|DateTimeValue|Stringable $value, bool $disableEscaping = false): Parameter
    {
        return new self($name, $value, $disableEscaping);
    }

    public function __construct(
        protected string $name,
        protected string|int|bool|BackedEnum|DateTimeValue|Stringable $value,
        protected bool $disableEscaping = false
    ) {
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getValue(): string
    {
        $valueTypeWithPropertyValue = $this->valueTypeWithPropertyValue();

        if ($valueTypeWithPropertyValue !== null) {
            return $valueTypeWithPropertyValue;
        }

        $value = $this->valueToString();

        if ($this->disableEscaping) {
            return $value;
        }

        $value = str_replace(["\r\n", "\r"], "\n", $value);

        $replacements = [
            // RFC 5545
            '\\' => '\\\\',
            ',' => '\\,',
            ';' => '\\;',
            // RFC 6868
            '^' => '^^',
            '"' => '^\'',
            "\n" => '^n',
        ];

        return str_replace(array_keys($replacements), $replacements, $value);
    }

    protected function valueTypeWithPropertyValue(): ?string
    {
        if (strtoupper($this->name) !== 'VALUE') {
            return null;
        }

        if (is_bool($this->value)) {
            return "BOOLEAN:{$this->booleanToString($this->value)}";
        }

        if ($this->value instanceof DateTimeValue) {
            $type = $this->value->hasTime() ? 'DATE-TIME' : 'DATE';

            return "{$type}:{$this->value->format()}";
        }

        return null;
    }

    protected function valueToString(): string
    {
        if (is_bool($this->value)) {
            return $this->booleanToString($this->value);
        }

        if ($this->value instanceof BackedEnum) {
            return (string) $this->value->value;
        }

        if ($this->value instanceof DateTimeValue) {
            return $this->value->format();
        }

        return (string) $this->value;
    }

    protected function booleanToString(bool $value): string
    {
        return $value ? 'TRUE' : 'FALSE';
    }
}
