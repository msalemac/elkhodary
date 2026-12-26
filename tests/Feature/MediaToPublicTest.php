<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Catalog\Models\Item;
use Tests\TestCase;

/** FIX-86: صور الأصناف اللي اترفعت على التخزين الخاص ← العام (كانت 404 في الموقع) */
class MediaToPublicTest extends TestCase
{
    use RefreshDatabase;

    public function test_moves_item_media_from_local_to_public(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->assertStringEndsWith('_test', (string) getenv('DB_DATABASE'), 'قاعدة الاختبار لازم اسمها يخلص بـ _test');
        Storage::fake('local');
        Storage::fake('public');
        $this->seed('Modules\Catalog\Database\Seeders\CatalogSeeder');
        $this->actingAs(User::factory()->create());
        \Modules\System\Support\Demo::seed();
        $item = Item::query()->firstOrFail();
        $item->clearMediaCollection('images');

        // زي اللي كان بيحصل من اللوحة: التخزين الخاص
        $m = $item->addMedia(UploadedFile::fake()->image('rim.jpg', 600, 600))->toMediaCollection('images', 'local');
        $this->assertSame('local', $m->disk);
        Storage::disk('local')->assertExists($m->getKey() . '/' . $m->file_name);
        Storage::disk('public')->assertMissing($m->getKey() . '/' . $m->file_name);

        $this->artisan('media:to-public')->assertSuccessful();   // عرض بس
        $this->assertSame('local', $m->fresh()->disk);

        $this->artisan('media:to-public', ['--yes' => true])->assertSuccessful();
        $m->refresh();
        $this->assertSame('public', $m->disk);
        $this->assertSame('public', $m->conversions_disk);
        Storage::disk('public')->assertExists($m->getKey() . '/' . $m->file_name);
        Storage::disk('public')->assertExists($m->getKey() . '/conversions/' . pathinfo($m->file_name, PATHINFO_FILENAME) . '-thumb.webp');
        Storage::disk('local')->assertMissing($m->getKey() . '/' . $m->file_name);
        $this->assertStringContainsString('/storage/' . $m->getKey() . '/', (string) $item->fresh()->coverUrl());

        $this->artisan('media:to-public')->expectsOutputToContain('كل صور الأصناف على التخزين العام')->assertSuccessful();
    }
}
