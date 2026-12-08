<?php

namespace App\Support;

use App\Commerce\Services\CommerceSettings;

/** OKJT Commerce settings from the dashboard's Site settings (keys "commerce_*"). */
class NurseryCommerceSettings extends CommerceSettings
{
    public function value(string $key, ?string $default = null): ?string
    {
        $value = setting('commerce_'.$key);

        return ($value === null || $value === '') ? parent::value($key, $default) : $value;
    }

    public function businessName(): string
    {
        return 'Wisdom Propagation Nursery';
    }
}
