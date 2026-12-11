<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case CashOnDelivery = 'cash_on_delivery';
    case Card = 'card';
    case Wallet = 'wallet';

    public function label(): string
    {
        return __('payments.method_'.$this->value);
    }

    public function gatewayKey(): string
    {
        return match ($this) {
            self::CashOnDelivery => 'cash_on_delivery',
            self::Card => 'card',
            self::Wallet => 'wallet',
        };
    }

    public function requiresGateway(): bool
    {
        return $this !== self::CashOnDelivery;
    }
}
