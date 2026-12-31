<?php

namespace Spatie\IcalendarGenerator\Properties;

final class UriProperty extends Property
{
    protected bool $validated = true;

    public static function create(string $name, string $uri): UriProperty
    {
        return new self($name, $uri);
    }

    public function __construct(string $name, protected string $uri)
    {
        $this->name = $name;
    }

    public function withoutValidation(): self
    {
        $this->validated = false;

        return $this;
    }

    public function getValue(): string
    {
        if ($this->validated === false) {
            // Write line breaks the same way as TextProperty
            return str_replace(["\r\n", "\r", "\n"], '\n', $this->uri);
        }

        $uri = filter_var($this->uri, FILTER_VALIDATE_URL);

        return $uri === false ? '' : $uri;
    }

    public function getOriginalValue(): string
    {
        return $this->uri;
    }
}
