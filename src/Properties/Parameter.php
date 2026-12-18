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
        $value = $this->valueToString();

        $valueType = $this->valueType();

        if ($valueType !== null) {
            return "{$valueType}:{$value}";
        }

        if ($this->disableEscaping) {
            return $value;
        }

        return $this->escape($value);
    }

    protected function valueToString(): string
    {
        return match (true) {
            is_bool($this->value) => $this->value ? 'TRUE' : 'FALSE',
            $this->value instanceof BackedEnum => (string) $this->value->value,
            $this->value instanceof DateTimeValue => $this->value->format(),
            default => (string) $this->value,
        };
    }

    protected function valueType(): ?string
    {
        if (strtoupper($this->name) !== 'VALUE') {
            return null;
        }

        if (is_bool($this->value)) {
            return 'BOOLEAN';
        }

        if ($this->value instanceof DateTimeValue) {
            return $this->value->hasTime() ? 'DATE-TIME' : 'DATE';
        }

        return null;
    }

    protected function escape(string $value): string
    {
        $value = str_replace(["\r\n", "\r"], "\n", $value);

        // RFC 6868: a parameter value can't contain a DQUOTE or a newline, so they're caret-encoded
        $replacements = [
            '^' => '^^',
            '"' => '^\'',
            "\n" => '^n',
        ];

        $value = str_replace(array_keys($replacements), $replacements, $value);

        // RFC 5545 has no backslash escapes in parameter values: a value with a COLON,
        // SEMICOLON or COMMA must be written as a quoted string instead
        if (strpbrk($value, ':;,') !== false) {
            return "\"{$value}\"";
        }

        return $value;
    }
}
