<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class GeneralSettings extends Settings
{
    public string $site_name;

    public ?string $tagline;

    public ?string $phone;

    public ?string $whatsapp;

    public ?string $email;

    public static function group(): string
    {
        return 'general';
    }
}