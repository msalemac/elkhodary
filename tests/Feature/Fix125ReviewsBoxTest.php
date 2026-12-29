<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Content\Models\HomeLayout;
use Modules\Content\Support\HomeGrid;
use Tests\TestCase;

/** FIX-125: بوكس آراء العملاء — الظاهر بس بيترسم · التقييم بالنجوم · زرار جوجل */
class Fix125ReviewsBoxTest extends TestCase
{
    use RefreshDatabase;

    public function test_reviews_box_renders_visible_reviews_only(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->assertStringEndsWith('_test', (string) getenv('DB_DATABASE'));
        $this->seed('Modules\Content\Database\Seeders\HomeGridSeeder');
        $this->assertArrayHasKey('reviews', HomeGrid::TYPES);

        $home = HomeLayout::published();
        $row = $home->rows()->create(['preset' => 'full', 'background' => 'default', 'sort_order' => 999]);
        $row->boxes()->create(['slot' => 1, 'type' => 'reviews', 'devices' => 'both', 'is_visible' => true, 'settings' => [
            'title' => 'آراء عملائنا', 'google' => true,
            'reviews' => [
                ['name' => 'محمد', 'car' => 'هيونداي توسان', 'rating' => 4, 'visible' => true, 'text' => 'ضبط زوايا ممتاز'],
                ['name' => 'مخفي', 'rating' => 5, 'visible' => false, 'text' => 'مش المفروض يظهر'],
            ],
        ]]);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('آراء عملائنا', $html);
        $this->assertStringContainsString('ضبط زوايا ممتاز', $html);
        $this->assertStringContainsString('aria-label="4 من 5">★★★★<span>★</span>', $html);
        $this->assertStringNotContainsString('مش المفروض يظهر', $html);
    }
}
