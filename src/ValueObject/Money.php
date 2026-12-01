<?php

declare(strict_types=1);

namespace Shop\ValueObject;

final class Money
{
    public function __construct(
        public readonly int $cents
    ) {}

    public function add(self $other): self
    {
        return new self($this->cents + $other->cents);
    }

    public function multiply(int $qty): self
    {
        return new self($this->cents * max(0, $qty));
    }

    public function formatKop(): string
    {
        return $this->cents . ' коп.';
    }

    public function formatUah(): string
    {
        $uah = $this->cents / 100;

        if ($this->cents % 100 === 0) {
            return number_format($uah, 0, '.', ' ') . ' грн';
        }

        return number_format($uah, 2, '.', ' ') . ' грн';
    }

    public static function fromUahInput(string|int|float $input): self
    {
        $normalized = str_replace([' ', ','], ['', '.'], trim((string) $input));
        if ($normalized === '' || !is_numeric($normalized)) {
            return new self(0);
        }

        $parts = explode('.', $normalized, 2);
        $uah = (int) $parts[0];
        $kopPart = isset($parts[1]) ? substr(str_pad($parts[1], 2, '0'), 0, 2) : '00';

        return new self(($uah * 100) + (int) $kopPart);
    }
}