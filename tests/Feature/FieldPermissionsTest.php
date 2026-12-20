<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Catalog\Models\Item;
use Modules\Reports\Support\Reports;
use Modules\Stock\Filament\Pages\VariantCard;
use Modules\Stock\Filament\Resources\PurchaseInvoices\PurchaseInvoiceResource;
use Modules\Stock\Filament\Resources\Sales\Pages\CreateSale;
use Modules\System\Filament\Pages\FieldPermissions;
use Modules\System\Support\Fields;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** F-1: صلاحيات الخانات — التكلفة والربح وتعديل السعر والتاجر حسب الدور، والمطوّر بيعدّي */
class FieldPermissionsTest extends TestCase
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
        Filament::setCurrentPanel('admin');
        \Artisan::call('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions', '--no-interaction' => true]);
        Role::firstOrCreate(['name' => config('filament-shield.super_admin.name', 'developer'), 'guard_name' => 'web']);
        $this->seed('Modules\System\Database\Seeders\RolesSeeder');
    }

    private function user(string $role): User
    {
        $u = User::factory()->create(['username' => 'u_' . uniqid(), 'is_active' => true]);
        $u->assignRole($role);

        return $u;
    }

    public function test_defaults_and_matrix_page(): void
    {
        $m = $this->user('manager');
        $e = $this->user('data_entry');
        $this->actingAs($m);
        $this->assertTrue(Fields::can('cost') && Fields::can('profit') && Fields::can('price_edit') && Fields::can('supplier'));
        $this->assertTrue(VariantCard::canAccess() && PurchaseInvoiceResource::canViewAny() && Reports::canSeeCost());
        $this->actingAs($e);
        $this->assertTrue(Fields::can('supplier'));
        $this->assertFalse(Fields::can('cost') || Fields::can('profit') || Fields::can('price_edit'));

        $dev = $this->user(config('filament-shield.super_admin.name', 'developer'));
        $this->actingAs($dev);
        Livewire::test(FieldPermissions::class)
            ->set('data.cost', [])->set('data.profit', ['manager'])->set('data.price_edit', [])->set('data.supplier', ['manager'])
            ->call('save')->assertHasNoErrors();

        $m = $m->fresh();
        $this->actingAs($m);
        $this->assertFalse(Fields::can('cost'));
        $this->assertFalse(VariantCard::canAccess());                                 // الكارت محتاج التكلفة
        $this->assertFalse(PurchaseInvoiceResource::canViewAny());
        $this->assertFalse(Reports::canSeeCost());
        $this->assertTrue(Fields::can('profit'));
        $this->actingAs($e->fresh());
        $this->assertFalse(Fields::can('supplier'));
        $this->actingAs($dev);
        $this->assertTrue(Fields::can('cost'));                                         // المطوّر دايمًا
    }

    public function test_price_forced_from_item_without_permission(): void
    {
        $this->seed('Modules\Catalog\Database\Seeders\CatalogSeeder');
        $this->seed('Modules\Catalog\Database\Seeders\DemoSeeder');
        $v = Item::whereHas('variants')->firstOrFail()->variants()->first();
        $v->update(['sale_price' => 700]);
        $lines = [['variant_id' => $v->id, 'qty' => 1, 'unit_price' => 1]];

        $this->actingAs($this->user('data_entry'));
        $this->assertSame(700.0, (float) CreateSale::enforcePrices($lines)[0]['unit_price']);
        $this->actingAs($this->user('manager'));
        $this->assertSame(1, CreateSale::enforcePrices($lines)[0]['unit_price']);
    }
}
