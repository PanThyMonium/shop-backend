<?php

declare(strict_types=1);

namespace Shop\ValueObject;

use InvalidArgumentException;

readonly class Money
{
    public function __construct(
        public int $cents,
    ) {
        if ($cents < 0) {
            throw new InvalidArgumentException('Сума не може бути від’ємною.');
        }
    }

    public function multiply(int $qty): self
    {
        if ($qty < 0) {
            throw new InvalidArgumentException('Кількість не може бути від’ємною.');
        }

        return new self($this->cents * $qty);
    }

    public function add(self $other): self
    {
        return new self($this->cents + $other->cents);
    }

    public function formatKop(): string
    {
        return $this->cents . ' коп.';
    }
}