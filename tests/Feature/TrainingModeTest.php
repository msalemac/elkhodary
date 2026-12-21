<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Models\Offer;
use Modules\Stock\Models\PurchaseInvoice;
use Modules\Stock\Models\Sale;
use Modules\Stock\Support\SalesService;
use Modules\Stock\Support\StockLedger;
use Modules\System\Settings\StoreSettings;
use Modules\System\Support\Training;
use Modules\System\Support\TrainingBlocked;
use Modules\System\Support\TrainingGuard;
use Tests\TestCase;

/** TR-1: التدريب لكل الأقسام — التدريب يشتغل كامل، والحقيقي (بيانات ومخزون وإعدادات وتقارير) ما يتلمسش */
class TrainingModeTest extends TestCase
{
    use RefreshDatabase;

    private Item $real;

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
        $this->real = Item::where('status', 'available')->whereHas('variants')->firstOrFail();
        $this->actingAs(User::factory()->create());
    }

    protected function tearDown(): void
    {
        Training::$force = null;
        Offer::flush();
        parent::tearDown();
    }

    private function trainingItem(): Item
    {
        $t = $this->real->replicate(['code', 'slug', 'is_training', 'stock_qty']);
        $t->code = 'TR-' . random_int(1000, 9999);
        $t->slug = 'tr-' . $t->code;
        $t->save();
        if (! $t->variants()->exists()) {
            $t->variants()->create(['sku' => $t->code, 'is_default' => true, 'is_visible' => true, 'sale_price' => 1000]);
        }

        return $t->fresh();
    }

    public function test_training_records_are_flagged_and_hidden_outside(): void
    {
        Training::$force = true;
        $offer = Offer::create(['title' => 'تدريب', 'type' => 'percent', 'value' => 10, 'applies_to' => 'all', 'is_active' => true, 'show_on_page' => true]);
        $this->assertTrue((bool) $offer->fresh()->is_training);

        Training::$force = false;
        Offer::flush();
        $this->assertNull(Offer::find($offer->id), 'عرض التدريب ظاهر برّه التدريب');
        $this->assertCount(0, Offer::live(), 'عرض التدريب بيتطبّق في الموقع');
    }

    public function test_real_data_and_settings_are_read_only_in_training(): void
    {
        $realOffer = Offer::create(['title' => 'حقيقي', 'type' => 'percent', 'value' => 5, 'applies_to' => 'all', 'is_active' => true]);
        Training::$force = true;

        $this->assertThrows(fn () => $this->real->update(['title' => 'اتغيّر']), TrainingBlocked::class);
        $this->assertThrows(fn () => $realOffer->delete(), TrainingBlocked::class);
        $this->assertThrows(function () {
            $s = app(StoreSettings::class);
            $s->save();
        }, TrainingBlocked::class);
        $this->assertFalse(auth()->user()->can('update', $this->real), 'زرار التعديل ظاهر على صنف حقيقي');
        $this->assertFalse(auth()->user()->can('create', \Modules\Catalog\Models\Category::class), 'إضافة قسم في التدريب');

        Training::$force = false;
        $this->assertNotSame('اتغيّر', $this->real->fresh()->title);
        $this->assertNotNull(Offer::find($realOffer->id));
    }

    public function test_stock_flow_works_on_training_items_and_real_stock_is_untouched(): void
    {
        $realVariant = $this->real->variants()->first();
        $before = [(float) $realVariant->stock_qty, DB::table('stock_movements')->where('variant_id', $realVariant->id)->count()];

        Training::$force = true;
        // البيع والحجز على صنف حقيقي ممنوعين
        $this->assertThrows(fn () => SalesService::sell([], [['variant_id' => $realVariant->id, 'qty' => 1, 'unit_price' => 100]]), TrainingBlocked::class);
        $this->assertThrows(fn () => SalesService::reserve($realVariant->id, 1), TrainingBlocked::class);

        // شراء وبيع على صنف تدريب: شغالين
        $t = $this->trainingItem();
        $v = $t->variants()->first();
        $sup = \Modules\Catalog\Models\Supplier::create(['name' => 'تاجر تدريب']);
        $this->assertTrue((bool) $sup->fresh()->is_training);
        $inv = PurchaseInvoice::create(['supplier_id' => $sup->id, 'number' => 'PI-TR1', 'invoice_date' => now(), 'status' => 'draft', 'discount_type' => 'amount', 'discount_value' => 0]);
        $inv->lines()->create(['variant_id' => $v->id, 'unit_name' => 'فردة', 'factor' => 1, 'qty' => 4, 'unit_price' => 500, 'sort_order' => 1]);
        StockLedger::postInvoice($inv);
        $sale = SalesService::sell([], [['variant_id' => $v->id, 'qty' => 2, 'unit_price' => 900]]);
        $this->assertTrue((bool) $sale->fresh()->is_training);
        $this->assertEquals(2.0, (float) $v->fresh()->stock_qty);

        // برّه التدريب: الحقيقي زي ما هو، والتقارير مافيهاش التدريب
        Training::$force = false;
        $realVariant->refresh();
        $this->assertSame($before, [(float) $realVariant->stock_qty, DB::table('stock_movements')->where('variant_id', $realVariant->id)->count()]);
        $this->assertNull(Sale::find($sale->id));
        $this->assertSame(0, DB::table('sales as s')->where('s.is_training', false)->where('s.id', $sale->id)->count());

        // المسح: كل التدريب يروح
        $done = TrainingGuard::purge();
        $this->assertGreaterThan(0, $done['sales'] ?? 0);
        foreach (['sales', 'purchase_invoices', 'stock_movements', 'stock_batches'] as $table) {
            $this->assertSame(0, DB::table($table)->where('is_training', true)->count(), $table);
        }
        $this->assertSame(0, DB::table('items')->where('is_training', true)->count());
        $this->assertNotNull(Item::find($this->real->id));
    }
}
