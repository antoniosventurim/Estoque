<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PermissionMap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DashboardAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        PermissionMap::syncPermissions();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function userWith(string $roleName, array $permissions): User
    {
        $user = User::factory()->create(['is_admin' => false]);
        $role = Role::firstOrCreate(['name' => $roleName]);
        $role->syncPermissions($permissions);
        $user->assignRole($role);

        return $user;
    }

    public function test_user_without_dashboard_permission_is_redirected_to_first_accessible_page(): void
    {
        $user = $this->userWith('Retirada', ['saida.view', 'saida.create']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('saida'));

        $this->actingAs($user)
            ->followingRedirects()
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Registrar Saídas');
    }

    public function test_root_redirects_to_dashboard_then_to_fallback_page(): void
    {
        $user = $this->userWith('Retirada Root', ['saida.view', 'saida.create']);

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect(route('dashboard'));

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('saida'));
    }

    public function test_sidebar_hides_dashboard_link_without_permission(): void
    {
        $user = $this->userWith('Só Saída', ['saida.view']);

        $this->actingAs($user)
            ->followingRedirects()
            ->get(route('saida'))
            ->assertOk()
            ->assertDontSee('href="'.route('dashboard').'"', false);
    }

    public function test_operator_can_access_dashboard(): void
    {
        $operator = $this->userWith('Operador', PermissionMap::OPERATOR_PERMISSIONS);

        $this->actingAs($operator)
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_admin_can_access_dashboard(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk();
    }
}
