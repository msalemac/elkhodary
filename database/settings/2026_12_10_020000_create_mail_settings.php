<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('mail.from_name', null);
        $this->migrator->add('mail.reply_to', null);
        $this->migrator->add('mail.notify_emails', []);
    }
};
