<?php

namespace Modules\System\Settings;

use Spatie\LaravelSettings\Settings;

class ContactSettings extends Settings
{
    public array $phones;

    public bool $whatsapp_button_enabled;

    public string $whatsapp_float_side = 'start';   // FIX-89

    public array $whatsapp_numbers;

    public array $emails;

    public ?string $address;

    public ?string $map_url;

    public ?string $map_embed_url;

    public array $working_hours;

    public ?string $hours_note;

    public static function group(): string
    {
        return 'contact';
    }
}