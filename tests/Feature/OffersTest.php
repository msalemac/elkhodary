<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Catalog\Filament\Resources\Offers\Pages\ManageOffers;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Models\Offer;
use Modules\Catalog\Support\PublicPrice;
use Modules\Catalog\Support\Storefront;
use Modules\System\Settings\StoreSettings;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** O-1: العروض — الأوفر بيكسب، المدة، الأقسام بتمسك اللي جواها، والسعر بعد الخصم */
class OffersTest extends TestCase
{
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        $db = (string) (getenv('DB_DATABASE') ?: ($_ENV['DB_DATABASE'] ?? ''));
        if ((getenv('DB_CONNECTION') ?: ($_ENV['DB_CONNECTION'] ?? '')) === 'mysql' && ! str_ends_with($db, '_test')) {
            $this->fail("قاعدة الاختبار لازم اسمها يخلص بـ _test — الحالية: {$db}");
        }
        parent::setUp();
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->seed('Modules\Catalog\Database\Seeders\CatalogSeeder');
        $this->seed('Modules\Catalog\Database\Seeders\DemoSeeder');
        Offer::flush();
        $this->item = Item::where('status', 'available')->whereHas('variants')->firstOrFail();
        $this->item->variants()->update(['sale_price' => 1000]);
    }

    private function fresh(): Item
    {
        Offer::flush();

        return Item::with('brand', 'category')->findOrFail($this->item->id);
    }

    public function test_best_offer_period_and_categories(): void
    {
        $root = $this->item->category->ancestors()[0] ?? $this->item->category;
        Offer::create(['title' => 'قسم', 'type' => 'percent', 'value' => 10, 'applies_to' => 'categories', 'category_ids' => [$root->id]]);
        $this->assertSame("خصم \u{2066}10%\u{2069}", Offer::bestFor($this->fresh())->label());          // القسم الأب بيمسك اللي جواه

        Offer::create(['title' => 'مبلغ', 'type' => 'amount', 'value' => 150, 'applies_to' => 'items', 'item_ids' => [$this->item->id]]);
        $this->assertSame('مبلغ', Offer::bestFor($this->fresh(), 1000)->title);          // 150 > 100

        Offer::create(['title' => 'خلص', 'type' => 'percent', 'value' => 50, 'applies_to' => 'all', 'ends_at' => now()->subDay()]);
        Offer::create(['title' => 'لسه', 'type' => 'percent', 'value' => 60, 'applies_to' => 'all', 'starts_at' => now()->addDay()]);
        Offer::create(['title' => 'مقفول', 'type' => 'percent', 'value' => 70, 'applies_to' => 'all', 'is_active' => false]);
        $this->assertSame('مبلغ', Offer::bestFor($this->fresh(), 1000)->title);

        $s = app(StoreSettings::class);
        $s->show_prices = true;
        $s->save();
        $p = PublicPrice::for($this->fresh());
        $this->assertSame('850 ج', $p['text']);
        $this->assertSame('1,000 ج', $p['old']);

        $card = Storefront::card($this->fresh());
        $this->assertSame('offer', $card['badges'][0]['class']);

        $html = $this->get('/offers')->assertOk()->getContent();
        $this->assertStringContainsString('قسم', $html);
        $this->assertStringNotContainsString('مقفول', $html);
        $this->assertStringContainsString($this->item->code, $html);

        $this->item->update(['status' => 'sold']);                                      // المباع من غير عرض
        $this->assertNotSame('offer', Storefront::card($this->fresh())['badges'][0]['class'] ?? null);
    }

    public function test_panel_creates_offer(): void
    {
        Role::firstOrCreate(['name' => config('filament-shield.super_admin.name', 'developer'), 'guard_name' => 'web']);
        $u = User::factory()->create(['username' => 'qa_off', 'is_active' => true]);
        $u->assignRole(config('filament-shield.super_admin.name', 'developer'));
        $this->actingAs($u);
        Filament::setCurrentPanel('admin');

        Livewire::test(ManageOffers::class)
            ->callAction('create', ['title' => 'عرض الشتا', 'type' => 'percent', 'value' => 15, 'applies_to' => 'brands', 'brand_ids' => [], 'badge_color' => '#E31E24'])
            ->assertHasActionErrors(['brand_ids' => 'required']);
        Livewire::test(ManageOffers::class)->callAction('create', ['title' => 'عرض الشتا', 'type' => 'percent', 'value' => 95, 'applies_to' => 'all', 'badge_color' => '#E31E24'])
            ->assertHasActionErrors(['value']);
        Livewire::test(ManageOffers::class)->callAction('create', ['title' => 'عرض الشتا', 'type' => 'percent', 'value' => 15, 'applies_to' => 'all', 'badge_color' => '#E31E24', 'is_active' => true, 'show_on_page' => true])
            ->assertHasNoActionErrors();
        $this->assertSame("خصم \u{2066}15%\u{2069}", Offer::firstOrFail()->label());
    }
}
