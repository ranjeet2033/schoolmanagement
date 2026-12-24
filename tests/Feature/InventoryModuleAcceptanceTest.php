<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InventoryModuleAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private User $accountantA;
    private User $teacherA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Alpha Inventory School', 'city' => 'Delhi', 'email' => 'alpha@inv.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta Inventory School', 'city' => 'Pune', 'email' => 'beta@inv.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $accRoleId = DB::table('roles')->where('slug', 'accountant')->value('id');
        $teacherRoleId = DB::table('roles')->where('slug', 'teacher')->value('id');

        $this->accountantA = User::create([
            'name' => 'Alpha Accountant', 'email' => 'acc@inv.test', 'password' => Hash::make('password123'),
            'role' => 'Accountant', 'role_id' => $accRoleId, 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->teacherA = User::create([
            'name' => 'Alpha Teacher', 'email' => 'teacher@inv.test', 'password' => Hash::make('password123'),
            'role' => 'Teacher', 'role_id' => $teacherRoleId, 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
    }

    public function test_inventory_kpis_low_stock_filter_atomic_adjustments_and_isolation(): void
    {
        $this->actingAs($this->accountantA);

        $this->post(route('erp.create', 'inventory_items'), [
            'school_id' => $this->schoolA,
            'name' => 'A4 Paper Ream',
            'category' => 'Stationery',
            'quantity' => 5,
            'reorder_level' => 10,
            'unit_cost' => 250.00,
            'supplier' => 'OfficeMart',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->post(route('erp.create', 'inventory_items'), [
            'school_id' => $this->schoolA,
            'name' => 'Whiteboard Marker',
            'category' => 'Stationery',
            'quantity' => 40,
            'reorder_level' => 10,
            'unit_cost' => 30.00,
            'supplier' => 'OfficeMart',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $paperId = DB::table('inventory_items')->where('name', 'A4 Paper Ream')->value('id');
        $betaItemId = DB::table('inventory_items')->insertGetId([
            'school_id' => $this->schoolB,
            'name' => 'Beta Microscope',
            'category' => 'Science',
            'quantity' => 3,
            'reorder_level' => 2,
            'unit_cost' => 5000.00,
            'supplier' => 'LabCo',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // List shows KPIs, Low Stock badge, and excludes School B
        $this->get(route('erp.index', 'inventory_items'))
            ->assertOk()
            ->assertSee('TOTAL ITEMS')
            ->assertSee('LOW STOCK ALERTS')
            ->assertSee('STOCK VALUE')
            ->assertSee('A4 Paper Ream')
            ->assertSee('Low Stock')
            ->assertSee('Whiteboard Marker')
            ->assertDontSee('Beta Microscope');

        // Low-stock filter shows only A4 Paper Ream
        $this->get(route('erp.index', ['module' => 'inventory_items', 'low_stock' => 1]))
            ->assertOk()
            ->assertSee('A4 Paper Ream')
            ->assertDontSee('Whiteboard Marker');

        // Restock +10 -> 15, then Issue -4 -> 11
        $this->post(route('erp.inventory.adjust', $paperId), ['direction' => 'in', 'delta' => 10])->assertRedirect();
        $this->assertSame(15, (int) DB::table('inventory_items')->where('id', $paperId)->value('quantity'));

        $this->post(route('erp.inventory.adjust', $paperId), ['direction' => 'out', 'delta' => 4])->assertRedirect();
        $this->assertSame(11, (int) DB::table('inventory_items')->where('id', $paperId)->value('quantity'));

        // Issue more than available -> rejected, stock stays 11
        $this->post(route('erp.inventory.adjust', $paperId), ['direction' => 'out', 'delta' => 99])
            ->assertRedirect()
            ->assertSessionHasErrors('inventory');
        $this->assertSame(11, (int) DB::table('inventory_items')->where('id', $paperId)->value('quantity'));

        // Cross-school adjustment denied
        $this->post(route('erp.inventory.adjust', $betaItemId), ['direction' => 'in', 'delta' => 5])->assertForbidden();

        // Teacher without module.inventory_items denied
        $this->actingAs($this->teacherA);
        $this->get(route('erp.index', 'inventory_items'))->assertForbidden();
        $this->post(route('erp.inventory.adjust', $paperId), ['direction' => 'in', 'delta' => 1])->assertForbidden();
    }
}
