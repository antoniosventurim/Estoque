<?php

namespace Tests\Feature;

use App\Models\CostCenter;
use App\Models\Employee;
use App\Models\Product;
use App\Models\User;
use App\Support\PermissionMap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SaidaResponsavelTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    private CostCenter $costCenter;

    protected function setUp(): void
    {
        parent::setUp();
        PermissionMap::syncPermissions();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->product = Product::factory()->create(['stock' => 10]);
        $this->costCenter = CostCenter::create(['name' => 'Logística', 'type' => 'setor']);
    }

    private function operator(?Employee $employee = null): User
    {
        $user = User::factory()->create(['is_admin' => false]);
        $role = Role::firstOrCreate(['name' => 'Operador Saída']);
        $role->syncPermissions(['saida.view', 'saida.create']);
        $user->assignRole($role);

        if ($employee !== null) {
            $user->update(['employee_id' => $employee->id]);
        }

        return $user;
    }

    public function test_non_admin_saida_is_forced_to_own_linked_employee(): void
    {
        $own = Employee::create(['name' => 'Antonio Venturim']);
        $other = Employee::create(['name' => 'Outra Pessoa']);
        $user = $this->operator($own);

        $this->actingAs($user)->post(route('saida.register'), [
            'barcode' => $this->product->barcode,
            'quantity' => 2,
            'cost_center_id' => $this->costCenter->id,
            'employee_id' => $other->id,
        ])->assertRedirect(route('saida'));

        $this->assertDatabaseHas('movements', [
            'product_id' => $this->product->id,
            'type' => 'out',
            'employee_id' => $own->id,
        ]);
        $this->assertDatabaseMissing('movements', ['employee_id' => $other->id]);
    }

    public function test_non_admin_batch_saida_is_forced_to_own_linked_employee(): void
    {
        $own = Employee::create(['name' => 'Antonio Venturim']);
        $other = Employee::create(['name' => 'Outra Pessoa']);
        $user = $this->operator($own);

        $this->actingAs($user)->post(route('saida.batch'), [
            'items' => [['barcode' => $this->product->barcode, 'quantity' => 3]],
            'cost_center_id' => $this->costCenter->id,
            'employee_id' => $other->id,
        ])->assertRedirect(route('saida'));

        $this->assertDatabaseHas('movements', [
            'product_id' => $this->product->id,
            'type' => 'out',
            'employee_id' => $own->id,
        ]);
        $this->assertDatabaseMissing('movements', ['employee_id' => $other->id]);
    }

    public function test_non_admin_without_employee_link_is_blocked(): void
    {
        $employee = Employee::create(['name' => 'Antonio Venturim']);
        $user = $this->operator();

        $this->actingAs($user)->from(route('saida'))->post(route('saida.register'), [
            'barcode' => $this->product->barcode,
            'quantity' => 1,
            'cost_center_id' => $this->costCenter->id,
            'employee_id' => $employee->id,
        ])->assertSessionHasErrors([
            'employee_id' => 'Seu usuário não está vinculado a um funcionário. Fale com o administrador para registrar saídas.',
        ]);

        $this->assertDatabaseMissing('movements', ['product_id' => $this->product->id, 'type' => 'out']);
    }

    public function test_admin_can_choose_any_responsible_employee(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $employee = Employee::create(['name' => 'Outra Pessoa']);

        $this->actingAs($admin)->post(route('saida.register'), [
            'barcode' => $this->product->barcode,
            'quantity' => 1,
            'cost_center_id' => $this->costCenter->id,
            'employee_id' => $employee->id,
        ])->assertRedirect(route('saida'));

        $this->assertDatabaseHas('movements', [
            'product_id' => $this->product->id,
            'type' => 'out',
            'employee_id' => $employee->id,
        ]);
    }

    public function test_saida_page_locks_employee_field_for_non_admin(): void
    {
        $own = Employee::create(['name' => 'Antonio Venturim']);
        $other = Employee::create(['name' => 'Outra Pessoa']);
        $user = $this->operator($own);

        $this->actingAs($user)->get(route('saida'))
            ->assertOk()
            ->assertSee('Funcionário Responsável *')
            ->assertSee($own->name)
            ->assertSee('Definido pelo seu usuário')
            ->assertSee('name="employee_id" value', false)
            ->assertDontSee('Buscar funcionário...')
            ->assertDontSee($other->name);

        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->get(route('saida'))
            ->assertOk()
            ->assertSee('Buscar funcionário...')
            ->assertSee($other->name);
    }

    public function test_saida_page_warns_and_disables_submit_without_link(): void
    {
        $user = $this->operator();

        $this->actingAs($user)->get(route('saida'))
            ->assertOk()
            ->assertSee('não está vinculado a um funcionário')
            ->assertSee('id="saida-submit-btn" disabled', false)
            ->assertDontSee('name="employee_id" value', false);
    }

    public function test_admin_links_employee_to_user_and_form_shows_it(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $target = User::factory()->create(['is_admin' => false]);
        $employee = Employee::create(['name' => 'Vinculado ao Usuário']);

        $this->actingAs($admin)->get(route('usuarios.edit', $target))
            ->assertOk()
            ->assertSee('Funcionário vinculado')
            ->assertSee($employee->name);

        $this->actingAs($admin)->put(route('usuarios.update', $target), [
            'name' => $target->name,
            'email' => $target->email,
            'password' => '',
            'employee_id' => $employee->id,
        ])->assertRedirect(route('usuarios'));

        $this->assertDatabaseHas('users', ['id' => $target->id, 'employee_id' => $employee->id]);
    }

    public function test_employee_link_is_unique_between_users(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $employee = Employee::create(['name' => 'Compartilhado']);
        $first = User::factory()->create(['is_admin' => false]);
        $second = User::factory()->create(['is_admin' => false]);

        $this->actingAs($admin)->put(route('usuarios.update', $first), [
            'name' => $first->name,
            'email' => $first->email,
            'password' => '',
            'employee_id' => $employee->id,
        ])->assertRedirect(route('usuarios'));

        $this->actingAs($admin)->from(route('usuarios.edit', $second))->put(route('usuarios.update', $second), [
            'name' => $second->name,
            'email' => $second->email,
            'password' => '',
            'employee_id' => $employee->id,
        ])->assertSessionHasErrors(['employee_id' => 'Este funcionário já está vinculado a outro usuário.']);

        $this->assertDatabaseHas('users', ['id' => $second->id, 'employee_id' => null]);
    }
}
