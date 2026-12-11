<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Success = 'success';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('admin.payment_status_'.$this->value);
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Success, self::Failed, self::Cancelled], true);
    }
}
