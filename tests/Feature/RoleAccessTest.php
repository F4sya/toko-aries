<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_all_sections_and_sees_admin_navigation(): void
    {
        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole('admin');

        $this->actingAs($user);

        $dashboard = $this->get(route('dashboard'));
        $dashboard->assertOk();
        $this->get(route('products.index'))->assertOk();
        $this->get(route('categories.index'))->assertOk();
        $this->get(route('cashier.index'))
            ->assertOk()
            ->assertSeeVolt('pages.cashier');
        $this->get(route('reports.index'))->assertOk();
        $dashboard
            ->assertSeeText('Produk')
            ->assertSeeText('Kategori')
            ->assertSeeText('Kasir')
            ->assertSeeText('Laporan');
    }

    public function test_kasir_can_access_dashboard_and_cashier_but_not_admin_sections(): void
    {
        Role::create(['name' => 'kasir', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole('kasir');

        $this->actingAs($user);

        $dashboard = $this->get(route('dashboard'));
        $dashboard->assertOk();
        $this->get(route('cashier.index'))
            ->assertOk()
            ->assertSeeVolt('pages.cashier');
        $this->get(route('products.index'))->assertForbidden();
        $this->get(route('categories.index'))->assertForbidden();
        $this->get(route('reports.index'))->assertForbidden();
        $dashboard
            ->assertSeeText('Kasir')
            ->assertDontSeeText('Produk')
            ->assertDontSeeText('Kategori')
            ->assertDontSeeText('Laporan');
    }
}
