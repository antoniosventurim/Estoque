<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserDeactivationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['is_admin' => true]);
    }

    public function test_edit_form_shows_active_toggle(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)
            ->get(route('usuarios.edit', $user))
            ->assertOk()
            ->assertSee('name="is_active"', false)
            ->assertSee('Usuário ativo');
    }

    public function test_deactivated_user_cannot_login(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_blocked_message_shows_blocked_user(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Usuário bloqueado. Contate o administrador.']);
    }

    public function test_active_user_can_login_normally(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_can_deactivate_user_via_edit(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)->put(route('usuarios.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'is_active' => '0',
        ])->assertRedirect(route('usuarios'));

        $this->assertDatabaseHas('users', ['id' => $user->id, 'is_active' => false]);
    }

    public function test_admin_can_reactivate_user_via_edit(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->actingAs($this->admin)->put(route('usuarios.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'is_active' => '1',
        ])->assertRedirect(route('usuarios'));

        $this->assertDatabaseHas('users', ['id' => $user->id, 'is_active' => true]);
    }

    public function test_user_cannot_deactivate_self(): void
    {
        $this->actingAs($this->admin)
            ->from(route('usuarios.edit', $this->admin))
            ->put(route('usuarios.update', $this->admin), [
                'name' => $this->admin->name,
                'email' => $this->admin->email,
                'is_active' => '0',
            ])
            ->assertSessionHasErrors('is_active');

        $this->assertDatabaseHas('users', ['id' => $this->admin->id, 'is_active' => true]);
    }

    public function test_inactive_user_with_live_session_is_logged_out(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $user->update(['is_active' => false]);

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_index_shows_inactive_badge(): void
    {
        User::factory()->create(['name' => 'Bloqueado Silva', 'is_active' => false]);

        $this->actingAs($this->admin)
            ->get(route('usuarios'))
            ->assertOk()
            ->assertSee('Bloqueado Silva')
            ->assertSee('Inativo');
    }
}
