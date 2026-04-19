<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case Paid           = 'paid';
    case Confirmed      = 'confirmed';   // ERP принял
    case Shipped        = 'shipped';
    case Delivered      = 'delivered';
    case Cancelled      = 'cancelled';
    case Refunded       = 'refunded';

    /**
     * Разрешённые переходы. Любой переход, которого здесь нет — запрещён.
     */
    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /** @return self[] */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PendingPayment => [self::Paid, self::Cancelled],
            self::Paid           => [self::Confirmed, self::Cancelled, self::Refunded],
            self::Confirmed      => [self::Shipped, self::Cancelled, self::Refunded],
            self::Shipped        => [self::Delivered, self::Refunded],
            self::Delivered      => [self::Refunded],
            self::Cancelled,
            self::Refunded       => [],   // финальные
        };
    }

    public function isFinal(): bool
    {
        return empty($this->allowedTransitions());
    }

    /**
     * Нужна ли активная бронь в этом статусе?
     * (используется в сервисе резервирования)
     */
    public function requiresReservation(): bool
    {
        return in_array($this, [
            self::PendingPayment,
            self::Paid,
            self::Confirmed,
        ], true);
    }
}