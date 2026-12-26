<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Models\Supplier;
use Modules\Catalog\Support\PriceFloor;
use Modules\Stock\Filament\Resources\Sales\Pages\CreateSale;
use Modules\Stock\Models\PurchaseInvoice;
use Modules\Stock\Support\StockLedger;
use Modules\System\Settings\StoreSettings;
use Modules\System\Support\Roles;
use Tests\TestCase;

/** F-84: أقصى خصم (الصنف ← القسم ← العام) + منع البيع تحته إلا بصلاحية وتأكيد */
class PriceFloorTest extends TestCase
{
    use RefreshDatabase;

    private int $variant;

    protected function setUp(): void
    {
        parent::setUp();
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->assertStringEndsWith('_test', (string) getenv('DB_DATABASE'), 'قاعدة الاختبار لازم اسمها يخلص بـ _test');
        $this->seed('Modules\Catalog\Database\Seeders\CatalogSeeder');
        $this->seed('Modules\System\Database\Seeders\RolesSeeder');
        $this->actingAs(User::factory()->create());
        \Modules\System\Support\Demo::seed();
        $item = Item::whereIn('id', DB::table('demo_records')->where('record_type', Item::class)->pluck('record_id'))->whereHas('variants')->firstOrFail();
        $item->forceFill(['status' => 'available'])->saveQuietly();
        $v = $item->variants()->first();
        $v->forceFill(['is_visible' => true])->saveQuietly();
        $v->forceFill(['sale_price' => 1000])->saveQuietly();
        $this->variant = $v->id;
        $inv = PurchaseInvoice::create(['supplier_id' => Supplier::create(['name' => 'تاجر'])->id, 'number' => 'PI-F84', 'invoice_date' => now(), 'status' => 'draft', 'discount_type' => 'amount', 'discount_value' => 0]);
        $inv->lines()->create(['variant_id' => $v->id, 'unit_name' => 'فردة', 'factor' => 1, 'qty' => 10, 'unit_price' => 500, 'sort_order' => 1]);
        StockLedger::postInvoice($inv);
    }

    public function test_percent_precedence_and_check(): void
    {
        $item = Item::find(DB::table('item_variants')->where('id', $this->variant)->value('item_id'));
        $cat = Category::find($item->primary_category_id);
        $s = app(StoreSettings::class);
        $s->max_discount = 5;
        $s->save();
        $this->assertEquals(5, PriceFloor::percentForItem($item->id));      // العام
        $root = $cat->ancestors()[0] ?? $cat;
        $root->update(['max_discount' => 12]);
        $this->assertEquals(12, PriceFloor::percentForItem($item->id));     // قسم فوق
        $cat->update(['max_discount' => 10]);
        $this->assertEquals(10, PriceFloor::percentForItem($item->id));     // القسم نفسه
        $item->update(['max_discount' => 3]);
        $this->assertEquals(3, PriceFloor::percentForItem($item->id));      // الصنف

        $this->assertNull(PriceFloor::check([['variant_id' => $this->variant, 'qty' => 2, 'unit_price' => 1000]], 60));    // 2000−60 ≥ 1940
        $c = PriceFloor::check([['variant_id' => $this->variant, 'qty' => 2, 'unit_price' => 1000]], 61);
        $this->assertEquals(1940, $c['floor']);
        $this->assertNotNull(PriceFloor::check([['variant_id' => $this->variant, 'qty' => 1, 'unit_price' => 900]]));

        // وضع الأسعار: النسبة وأقل سعر جنب السعر
        $code = $item->code;
        $out = \Modules\Reports\PriceMode\PriceMode::prices((object) ['id' => 0, 'user_id' => auth()->id()], [$code]);
        $this->assertEquals(3, $out[$code]['disc']);
        $this->assertEquals(970, $out[$code]['min']);
    }

    public function test_sale_below_floor_needs_permission_and_confirmation(): void
    {
        $s = app(StoreSettings::class);
        $s->max_discount = 10;
        $s->save();
        Filament::setCurrentPanel('admin');
        $form = ['sale_date' => now()->toDateTimeString(), 'payment_method' => 'cash', 'discount_amount' => 300,
            'lines' => [['variant_id' => $this->variant, 'qty' => 1, 'unit_price' => 1000]]];   // 700 < 900

        // شاشة البيع نفسها (shield:generate مش متشغّل في قاعدة الاختبار)
        foreach (['ViewAny:Sale', 'View:Sale', 'Create:Sale'] as $p) {
            \Spatie\Permission\Models\Permission::findOrCreate($p, 'web');
        }
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $staff = User::factory()->create();
        $staff->assignRole(Roles::MANAGER);
        $staff->givePermissionTo(['ViewAny:Sale', 'View:Sale', 'Create:Sale']);
        \Spatie\Permission\Models\Role::findByName(Roles::MANAGER, 'web')->revokePermissionTo('field.price.below_min');
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $this->actingAs($staff);
        $before = DB::table('sales')->count();
        $this->sale($form)->assertNotified('السعر أقل من المسموح');
        $this->assertSame($before, DB::table('sales')->count());

        $manager = User::factory()->create();
        $manager->assignRole(Roles::MANAGER);
        $manager->givePermissionTo(['ViewAny:Sale', 'View:Sale', 'Create:Sale', 'field.price.below_min']);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $this->actingAs($manager);
        $this->sale($form)->assertNotified('أكّد البيع بأقل من الحد');
        $this->assertSame($before, DB::table('sales')->count());

        $this->sale($form + ['confirm_below_min' => true])->assertHasNoErrors();
        $this->assertSame($before + 1, DB::table('sales')->count());
        $this->assertTrue(DB::table('activity_log')->where('description', 'بيع بأقل من الحد المسموح (بتأكيد)')->exists());

        // في الحدود ← بيتحفظ عادي للموظف
        $this->actingAs($staff);
        $this->sale(['discount_amount' => 50] + $form)->assertHasNoErrors();
        $this->assertSame($before + 2, DB::table('sales')->count());
    }

    private function sale(array $form)
    {
        $t = Livewire::test(CreateSale::class);
        foreach ($form as $k => $v) {
            $t->set('data.' . $k, $k === 'lines' ? ['l1' => $v[0]] : $v);
        }

        $t = $t->call('create');
        return $t;
    }
}
