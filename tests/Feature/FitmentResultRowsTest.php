<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\Models\Car;
use Modules\Catalog\Settings\FitmentSettings;
use Tests\TestCase;

/** F-81: نتيجة العربية — كل مقاس في سطر + الصواميل/المسامير وطول المسمار */
class FitmentResultRowsTest extends TestCase
{
    use RefreshDatabase;

    public function test_rows_follow_lug_type(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->assertStringEndsWith('_test', (string) getenv('DB_DATABASE'), 'قاعدة الاختبار لازم اسمها يخلص بـ _test');
        $this->seed('Modules\Catalog\Database\Seeders\CatalogSeeder');
        \Illuminate\Support\Facades\Artisan::call('fitment:import-ankusi', ['--file' => base_path('tests/fixtures/cars-sample.csv'), '--yes' => true]);
        $s = app(FitmentSettings::class);
        $s->finder_enabled = true;
        $s->save();

        $car = Car::with('make')->firstOrFail();
        $car->update(['lug_type' => 'nut', 'nut_thread' => 'M12x1.5', 'nut_seat' => 'cone', 'tire_sizes' => ['205/55R16']]);
        $url = route('fitment.result', [$car->make->slug, \Illuminate\Support\Str::slug($car->model), $car->year_from]);

        $html = $this->get($url)->assertOk()->getContent();
        foreach (['الجنط', 'الكاوتش', 'PCD', 'البعد (ET)', 'السنتر', 'الصواميل', '205/55R16', 'M12x1.5'] as $t) {
            $this->assertStringContainsString($t, $html);
        }
        $this->assertStringNotContainsString('طول المسمار', $html);

        $car->update(['lug_type' => 'bolt', 'bolt_length' => 27]);
        $html = $this->get($url)->assertOk()->getContent();
        $this->assertStringContainsString('المسامير', $html);
        $this->assertStringContainsString('طول المسمار', $html);
        $this->assertStringContainsString('27 مم', $html);
    }
}
