<?php

namespace App\Enums;

enum ProductType: string
{
    case Simple = 'simple';
    case Component = 'component';

    public function label(): string
    {
        return __('admin.type_'.$this->value);
    }
}
