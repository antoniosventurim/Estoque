<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PermissionMap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AdminAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_is_blocked_from_admin_area(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)
            ->get('/admin/produtos')
            ->assertForbidden();

        $this->actingAs($user)
            ->get('/admin/saida')
            ->assertForbidden();

        $this->actingAs($user)
            ->get('/admin/usuarios')
            ->assertForbidden();
    }

    public function test_admin_can_access_admin_area(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get('/admin/produtos')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/admin/saida')
            ->assertOk();
    }

    public function test_user_without_permissions_cannot_access_dashboard(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_user_without_dashboard_permission_is_redirected_to_first_accessible_page(): void
    {
        PermissionMap::syncPermissions();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::factory()->create(['is_admin' => false]);
        $role = Role::firstOrCreate(['name' => 'Retirada']);
        $role->syncPermissions(['saida.view', 'saida.create']);
        $user->assignRole($role);

        $this->actingAs($user)
            ->get('/admin')
            ->assertRedirect(route('saida'));
    }
}
