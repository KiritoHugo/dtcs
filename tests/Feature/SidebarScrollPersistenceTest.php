<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class SidebarScrollPersistenceTest extends TestCase
{
    use DatabaseTransactions;

    protected function createUserWithRole(string $roleSlug): User
    {
        $user = User::create([
            'name'        => 'Sidebar ' . ucfirst($roleSlug) . ' ' . Str::random(4),
            'email'       => "{$roleSlug}_sb_" . uniqid() . '@hospital.test',
            'password'    => bcrypt('password'),
            'employee_id' => 'EMP-' . strtoupper(Str::random(8)),
            'department'  => 'Operations',
            'status'      => 'active',
        ]);

        $role = Role::where('slug', $roleSlug)->first();
        if ($role) {
            $user->roles()->attach($role->id);
        }

        return $user;
    }

    public function test_01_sidebar_scroll_persistence_and_write_protection_rendered_across_all_roles(): void
    {
        $cases = [
            ['role' => 'doctor',      'route' => 'doctor.dashboard'],
            ['role' => 'pharmacist',  'route' => 'pharmacy.dashboard'],
            ['role' => 'admin',       'route' => 'admin.dashboard'],
            ['role' => 'super_admin', 'route' => 'super-admin.dashboard'],
        ];

        foreach ($cases as $case) {
            $user = $this->createUserWithRole($case['role']);
            $expectedKey = "dtcs_sidebar_scroll_{$user->id}_{$case['role']}";

            $res = $this->actingAs($user)->get(route($case['route']));
            $res->assertStatus(200);
            $res->assertSee('id="sidebarNavScroll"', false);
            $res->assertSee('data-sidebar-scroll-key="' . $expectedKey . '"', false);
            $res->assertSee('overflow-anchor:none', false);
            $res->assertSee('window.__dtcsInitialTargetScrollTop', false);
            $res->assertSee('window.__dtcsSaveSidebarScroll', false);
            $res->assertSee('window.__dtcsRestoreSidebarScroll', false);
            $res->assertSee('userHasScrolled', false);
            $res->assertSee('navigationInProgress', false);
            $res->assertSee('ResizeObserver', false);
        }
    }

    public function test_02_pharmacy_inventory_sequence_dashboard_to_products_to_stock_to_lower_items(): void
    {
        $pharmacist = $this->createUserWithRole('pharmacist');
        $expectedKey = "dtcs_sidebar_scroll_{$pharmacist->id}_pharmacist";

        // 1. Open Pharmacy Dashboard
        $dashRes = $this->actingAs($pharmacist)->get(route('pharmacy.dashboard'));
        $dashRes->assertStatus(200);
        $dashRes->assertSee('data-sidebar-scroll-key="' . $expectedKey . '"', false);

        // 2. Click Products (Product Catalog) under Inventory section
        $prodRes = $this->actingAs($pharmacist)->get(route('pharmacy.products.index'));
        $prodRes->assertStatus(200);
        $prodRes->assertSee('data-sidebar-scroll-key="' . $expectedKey . '"', false);
        $prodRes->assertSee('href="' . route('pharmacy.products.index') . '" class="nav-link active"', false);

        // 3. Click Stock Monitoring
        $stockRes = $this->actingAs($pharmacist)->get(route('pharmacy.inventory.items'));
        $stockRes->assertStatus(200);
        $stockRes->assertSee('data-sidebar-scroll-key="' . $expectedKey . '"', false);
        $stockRes->assertSee('href="' . route('pharmacy.inventory.items') . '" class="nav-link active"', false);

        // 4. Click lower item (Discounts & Adjustments)
        $discRes = $this->actingAs($pharmacist)->get(route('pharmacy.discounts.index'));
        $discRes->assertStatus(200);
        $discRes->assertSee('data-sidebar-scroll-key="' . $expectedKey . '"', false);
        $discRes->assertSee('href="' . route('pharmacy.discounts.index') . '" class="nav-link active"', false);
    }

    public function test_03_admin_and_doctor_submenus_remain_expanded_with_scroll_persistence_across_modules(): void
    {
        $admin = $this->createUserWithRole('admin');
        $adminKey = "dtcs_sidebar_scroll_{$admin->id}_admin";

        // Admin navigates to Pharmacy Products & Stock inside #grp-pms submenu
        $pmsProd = $this->actingAs($admin)->get(route('pharmacy.products.index'));
        $pmsProd->assertStatus(200);
        $pmsProd->assertSee('data-sidebar-scroll-key="' . $adminKey . '"', false);
        $pmsProd->assertSee('class="collapse show" id="grp-pms"', false);

        $pmsStock = $this->actingAs($admin)->get(route('pharmacy.medicines.index'));
        $pmsStock->assertStatus(200);
        $pmsStock->assertSee('data-sidebar-scroll-key="' . $adminKey . '"', false);
        $pmsStock->assertSee('class="collapse show" id="grp-pms"', false);

        // Doctor navigates to Pharmacy Stock Monitoring inside #grp-pms submenu
        $doctor = $this->createUserWithRole('doctor');
        $docKey = "dtcs_sidebar_scroll_{$doctor->id}_doctor";

        $docStock = $this->actingAs($doctor)->get(route('pharmacy.medicines.index'));
        $docStock->assertStatus(200);
        $docStock->assertSee('data-sidebar-scroll-key="' . $docKey . '"', false);
        $docStock->assertSee('class="collapse show" id="grp-pms"', false);
    }
}
