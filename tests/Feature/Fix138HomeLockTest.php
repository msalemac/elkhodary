<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Reports\Settings\PriceModeSettings;
use Tests\TestCase;

/** FIX-138: 🔒 وضع الأسعار فوق الرئيسية — بيظهر بس لو الوضع شغال و"زرار 🔒" مفعّل */
class Fix138HomeLockTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_lock_follows_settings(): void
    {
        $s = app(PriceModeSettings::class);
        $s->enabled = true;
        $s->show_lock_button = true;
        $s->save();
        $this->get('/')->assertOk()->assertSee('class="wrap pm-home"', false)->assertSee('price-mode?back=%2F', false);

        $s->show_lock_button = false;
        $s->save();
        $this->get('/')->assertOk()->assertDontSee('pm-home', false);

        $s->show_lock_button = true;
        $s->enabled = false;
        $s->save();
        $this->get('/')->assertOk()->assertDontSee('pm-home', false);
    }
}
