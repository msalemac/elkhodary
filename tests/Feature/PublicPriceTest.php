<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Catalog\Filament\Resources\Categories\Pages\EditCategory;
use Modules\Catalog\Filament\Resources\Items\Pages\EditItem;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Support\PublicPrice;
use Modules\System\Settings\StoreSettings;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** PV-1: السعر للعميل على 4 مستويات + كود التاجر اختياري */
class PublicPriceTest extends TestCase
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
        $this->item = Item::where('status', 'available')->whereHas('variants', fn ($q) => $q->whereNotNull('supplier_code'))->firstOrFail();
        $this->item->variants()->update(['sale_price' => 1260]);
    }

    private function set(array $v): void
    {
        $s = app(StoreSettings::class);
        foreach ($v as $k => $x) {
            $s->{$k} = $x;
        }
        $s->save();
    }

    private function fresh(): Item
    {
        return Item::with('brand', 'category')->findOrFail($this->item->id);
    }

    public function test_levels_closest_wins(): void
    {
        $this->set(['show_prices' => false]);
        $this->assertNull(PublicPrice::for($this->fresh()));                         // الافتراضي: مستخبي

        $this->item->category->update(['show_price' => true]);                       // القسم يفتح
        $this->assertNotNull(PublicPrice::for($this->fresh()));

        $this->item->brand?->update(['show_price' => false]);                        // الماركة تقفل (أقرب من القسم)
        if ($this->item->brand) {
            $this->assertNull(PublicPrice::for($this->fresh()));
        }
        $this->item->update(['show_price' => true]);                                 // الصنف يكسب الكل
        $p = PublicPrice::for($this->fresh());
        $this->assertStringContainsString(number_format((float) $this->item->variants()->min('sale_price')), $p['text']);

        $this->item->update(['show_price' => null, 'status' => 'sold']);             // المباع: من غير سعر
        $this->item->category->update(['show_price' => null]);
        $this->set(['show_prices' => true]);
        $this->assertNull(PublicPrice::for($this->fresh()));
    }

    public function test_pages_show_price_and_supplier_code_only_when_chosen(): void
    {
        $code = (string) $this->item->variants()->whereNotNull('supplier_code')->value('supplier_code');
        $url = \Modules\Catalog\Support\Storefront::itemUrl($this->item);

        $this->set(['show_prices' => false, 'show_supplier_code' => false]);
        $html = $this->get($url)->assertOk()->getContent();
        $this->assertStringNotContainsString('class="pprice', $html);
        $this->assertStringNotContainsString($code, $html);

        $this->set(['show_prices' => true, 'price_date' => true, 'show_supplier_code' => true]);
        $html = $this->get($url)->assertOk()->getContent();
        $this->assertStringContainsString('class="pprice big"', $html);
        $this->assertStringContainsString($code, $html);

        $this->item->update(['show_supplier_code' => false]);                       // الصنف بيغلب العام
        $this->assertStringNotContainsString($code, $this->get($url)->getContent());
    }

    public function test_panel_saves_the_selects(): void
    {
        Role::firstOrCreate(['name' => config('filament-shield.super_admin.name', 'developer'), 'guard_name' => 'web']);
        $u = User::factory()->create(['username' => 'qa_pv']);
        $u->assignRole(config('filament-shield.super_admin.name', 'developer'));
        $this->actingAs($u);
        Filament::setCurrentPanel('admin');

        Livewire::test(EditItem::class, ['record' => $this->item->getRouteKey()])
            ->set('data.show_price', '1')->set('data.show_supplier_code', '0')->call('save')->assertHasNoErrors();
        $this->assertSame([1, 0], [(int) $this->fresh()->show_price, (int) $this->fresh()->show_supplier_code]);

        Livewire::test(EditItem::class, ['record' => $this->item->getRouteKey()])
            ->set('data.show_price', null)->call('save')->assertHasNoErrors();
        $this->assertNull($this->fresh()->show_price);                               // "زي اللي فوقه" بيتحفظ null

        Livewire::test(EditCategory::class, ['record' => $this->item->category->getRouteKey()])
            ->set('data.show_price', '0')->call('save')->assertHasNoErrors();
        $this->assertSame(0, (int) $this->item->category->fresh()->show_price);
        $this->assertNotNull($this->item->category->fresh()->show_price);
    }
}
