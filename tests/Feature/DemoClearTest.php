<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Models\Supplier;
use Modules\Stock\Models\PurchaseInvoice;
use Modules\Stock\Support\SalesService;
use Modules\Stock\Support\StockLedger;
use Modules\System\Support\Demo;
use Tests\TestCase;

/** FIX-73: مسح التجريبي بعد ما اتعمل عليه بيع وشراء تجربة (حصل على الإنتاج: sale_lines منعت مسح الصنف) */
class DemoClearTest extends TestCase
{
    use RefreshDatabase;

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
        $this->actingAs(User::factory()->create());
    }

    public function test_demo_clear_removes_demo_items_with_their_test_sales_and_keeps_real_data(): void
    {
        Demo::seed();
        $this->assertTrue(Demo::exists());
        $demo = Item::whereIn('id', DB::table('demo_records')->where('record_type', Item::class)->pluck('record_id'))->whereHas('variants')->firstOrFail();
        $dv = $demo->variants()->first();

        // صنف حقيقي + فاتورة شراء فيها الاتنين + بيعة فيها الاتنين
        $real = $demo->replicate(['code', 'slug']);
        $real->code = 'REAL-1';
        $real->slug = 'real-1';
        $real->save();
        $rv = $real->variants()->first() ?? $real->variants()->create(['sku' => 'REAL-1', 'is_default' => true, 'is_visible' => true, 'sale_price' => 1000]);
        $inv = PurchaseInvoice::create(['supplier_id' => Supplier::create(['name' => 'تاجر حقيقي'])->id, 'number' => 'PI-X', 'invoice_date' => now(), 'status' => 'draft', 'discount_type' => 'amount', 'discount_value' => 0]);
        foreach ([$dv, $rv] as $i => $v) {
            $inv->lines()->create(['variant_id' => $v->id, 'unit_name' => 'فردة', 'factor' => 1, 'qty' => 4, 'unit_price' => 500, 'sort_order' => $i + 1]);
        }
        StockLedger::postInvoice($inv);
        $mixed = SalesService::sell([], [['variant_id' => $dv->id, 'qty' => 1, 'unit_price' => 900], ['variant_id' => $rv->id, 'qty' => 1, 'unit_price' => 900]]);
        $onlyDemo = SalesService::sell([], [['variant_id' => $dv->id, 'qty' => 1, 'unit_price' => 900]]);

        $r = Demo::clear();

        $this->assertSame(0, $r['kept']);
        $this->assertFalse(Demo::exists());
        $this->assertNull(Item::find($demo->id), 'الصنف التجريبي لسه موجود');
        $this->assertNotNull(Item::find($real->id), 'الصنف الحقيقي اتمسح');
        $this->assertSame(1, DB::table('sale_lines')->where('sale_id', $mixed->id)->count(), 'سطر الصنف الحقيقي في البيعة لازم يفضل');
        $this->assertNull(DB::table('sales')->find($onlyDemo->id), 'بيعة كلها تجريبي لازم تتشال');
        $this->assertSame(1, DB::table('purchase_invoice_lines')->where('purchase_invoice_id', $inv->id)->count());
    }
}
