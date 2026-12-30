<?php

namespace Spatie\IcalendarGenerator\Builders;

use Spatie\IcalendarGenerator\ComponentPayload;

class ComponentBuilder
{
    public static function create(ComponentPayload $componentPayload): self
    {
        return new self($componentPayload);
    }

    public function __construct(protected ComponentPayload $componentPayload)
    {
    }

    public function build(): string
    {
        $lines = [];

        foreach ($this->buildComponent() as $line) {
            foreach ($this->chipLine($line) as $chippedLine) {
                $lines[] = $chippedLine;
            }
        }

        return implode("\r\n", $lines);
    }

    /**  @return array<string> */
    public function buildComponent(): array
    {
        $lines = ["BEGIN:{$this->componentPayload->getType()}"];

        $lines = array_merge(
            $lines,
            $this->buildProperties(),
            $this->buildSubComponents()
        );

        $lines[] = "END:{$this->componentPayload->getType()}";

        return $lines;
    }

    /**  @return array<string> */
    protected function buildProperties(): array
    {
        $lines = [];

        foreach ($this->componentPayload->getProperties() as $property) {
            $builder = new PropertyBuilder($property);

            foreach ($builder->build() as $key => $line) {
                if (is_string($key)) {
                    $lines[$key] = $line;

                    continue;
                }

                $lines[] = $line;
            }
        }

        return $lines;
    }

    /**  @return array<string> */
    protected function buildSubComponents(): array
    {
        $lines = [];

        foreach ($this->componentPayload->getSubComponents() as $component) {
            $builder = new ComponentBuilder($component->resolvePayload());

            foreach ($builder->buildComponent() as $key => $line) {
                if (is_string($key)) {
                    $lines[$key] = $line;

                    continue;
                }

                $lines[] = $line;
            }
        }

        return $lines;
    }

    /**  @return array<string> */
    protected function chipLine(string $line): array
    {
        $chippedLines = [];

        $length = strlen($line);
        $offset = 0;
        $indent = '';

        while ($length - $offset > 75 - strlen($indent)) {
            // Cut from a small piece, copying the whole remainder for each line is slow for long values like attachments
            $chippedLine = mb_strcut($indent.substr($line, $offset, 80), 0, 75, 'utf-8');

            $chippedLines[] = $chippedLine;
            $offset += strlen($chippedLine) - strlen($indent);
            $indent = ' ';
        }

        if ($offset < $length) {
            $chippedLines[] = $indent.substr($line, $offset);
        }

        return $chippedLines;
    }
}
