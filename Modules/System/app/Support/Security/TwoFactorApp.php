<?php

namespace Modules\System\Support\Security;

use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\System\Settings\SecuritySettings;

/** A-1: نفس تطبيق المصادقة بتاع Filament — بس لو الميزة مقفولة من "الأمان" محدش بيتسأل على الكود */
class TwoFactorApp extends AppAuthentication
{
    public function isEnabled(Authenticatable $user): bool
    {
        return SecuritySettings::read()['enabled'] && parent::isEnabled($user);
    }
}
