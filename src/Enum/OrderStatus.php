<?php

declare(strict_types=1);

namespace Shop\Enum;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Shipped = 'shipped';
    case Canceled = 'canceled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Нове',
            self::Paid => 'Оплачене',
            self::Shipped => 'Відправлене',
            self::Canceled => 'Скасоване',
        };
    }

    public function canCancel(): bool
    {
        return match ($this) {
            self::Pending, self::Paid => true,
            self::Shipped, self::Canceled => false,
        };
    }
}