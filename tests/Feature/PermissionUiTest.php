<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Support\PermissionMap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PermissionUiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_admin' => true]);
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

    private function operator(): User
    {
        return $this->userWith('Operador', PermissionMap::OPERATOR_PERMISSIONS);
    }

    // ── Produtos ─────────────────────────────────────────────────────

    public function test_operator_sees_only_view_actions_on_products_index(): void
    {
        Product::factory()->create(['name' => 'Arroz']);
        $operator = $this->operator();

        $this->actingAs($operator)->get(route('produtos.index'))
            ->assertOk()
            ->assertSee('Arroz')
            ->assertDontSee('Novo Produto')
            ->assertDontSee('/editar', false)
            ->assertDontSee('data-confirm-title="Excluir produto"', false)
            ->assertDontSee('Excluir selecionados')
            ->assertDontSee('name="select_all"', false);

        $this->actingAs($this->admin)->get(route('produtos.index'))
            ->assertOk()
            ->assertSee('Novo Produto')
            ->assertSee('/editar', false);
    }

    public function test_view_only_user_sees_no_edit_or_batch_actions_on_product_show(): void
    {
        $category = Category::create(['name' => 'Alimentos', 'requires_expiration' => true]);
        $product = Product::factory()->create(['name' => 'Feijão', 'category_id' => $category->id]);
        $viewer = $this->userWith('Somente Visualização', ['produtos.view']);

        $this->actingAs($viewer)->get(route('produtos.show', $product))
            ->assertOk()
            ->assertSee('Feijão')
            ->assertDontSee('/editar', false)
            ->assertDontSee('data-open-batch', false)
            ->assertDontSee('Adicionar lote');

        $this->actingAs($this->admin)->get(route('produtos.show', $product))
            ->assertOk()
            ->assertSee('Adicionar lote');
    }

    // ── Lista de compra / solicitações ───────────────────────────────

    public function test_generate_purchase_request_button_requires_solicitacoes_create(): void
    {
        Product::factory()->create(['name' => 'Baixo', 'stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);
        $viewer = $this->userWith('Só Lista', ['lista-compra.view']);

        $this->actingAs($viewer)->get(route('lista-compra.index'))
            ->assertOk()
            ->assertDontSee('Gerar Solicitação');

        $this->actingAs($this->operator())->get(route('lista-compra.index'))
            ->assertOk()
            ->assertSee('Gerar Solicitação');

        $this->actingAs($this->admin)->get(route('lista-compra.index'))
            ->assertOk()
            ->assertSee('Gerar Solicitação');
    }

    public function test_receive_and_delete_actions_require_solicitacoes_permissions(): void
    {
        $product = Product::factory()->create(['name' => 'Óleo', 'stock' => 1, 'min_stock' => 5, 'max_stock' => 20]);
        $request = PurchaseRequest::create(['user_id' => $this->admin->id, 'status' => PurchaseRequest::STATUS_PENDING]);
        $request->items()->create(['product_id' => $product->id, 'quantity' => 19]);
        $viewer = $this->userWith('Só Consulta', ['solicitacoes.view']);

        $this->actingAs($viewer)->get(route('solicitacoes.index'))
            ->assertOk()
            ->assertSee('Detalhes')
            ->assertDontSee('data-open-receive', false)
            ->assertDontSee('data-confirm-title="Excluir solicitação"', false);

        $this->actingAs($this->operator())->get(route('solicitacoes.index'))
            ->assertOk()
            ->assertSee('data-open-receive', false)
            ->assertSee('data-confirm-title="Excluir solicitação"', false);

        $this->actingAs($this->admin)->get(route('solicitacoes.index'))
            ->assertOk()
            ->assertSee('data-open-receive', false);
    }

    // ── Inventário / entrada / saída ─────────────────────────────────

    public function test_inventory_adjust_form_hidden_without_create_permission(): void
    {
        $product = Product::factory()->create(['name' => 'Açúcar']);
        $viewer = $this->userWith('Conferente', ['inventario.view']);

        $this->actingAs($viewer)->get(route('inventario', ['product_id' => $product->id]))
            ->assertOk()
            ->assertSee('Açúcar')
            ->assertSee('Somente visualização')
            ->assertDontSee('Registrar Ajuste');

        $this->actingAs($this->admin)->get(route('inventario', ['product_id' => $product->id]))
            ->assertOk()
            ->assertSee('Registrar Ajuste');
    }

    public function test_entrada_and_saida_forms_hidden_without_create_permission(): void
    {
        $product = Product::factory()->create(['name' => 'Macarrão']);
        $viewer = $this->userWith('Consulta', ['entrada.view', 'saida.view']);

        $this->actingAs($viewer)->get(route('entrada', ['barcode' => $product->barcode]))
            ->assertOk()
            ->assertSee('Macarrão')
            ->assertDontSee('Registrar Entrada');

        $this->actingAs($viewer)->get(route('saida'))
            ->assertOk()
            ->assertDontSee('Registrar Saídas')
            ->assertDontSee('id="saida-batch-form"', false);

        $this->actingAs($this->admin)->get(route('entrada', ['barcode' => $product->barcode]))
            ->assertOk()
            ->assertSee('Registrar Entrada');

        $this->actingAs($this->admin)->get(route('saida'))
            ->assertOk()
            ->assertSee('Registrar Saídas');
    }

    // ── Sidebar ──────────────────────────────────────────────────────

    public function test_sidebar_hides_modules_without_permission(): void
    {
        $viewer = $this->userWith('Somente Produtos', ['produtos.view']);

        $this->actingAs($viewer)->followingRedirects()->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Produtos')
            ->assertDontSee('Solicitações')
            ->assertDontSee('Lista de Compra')
            ->assertDontSee('Configurações');

        $operator = $this->operator();

        $this->actingAs($operator)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Solicitações')
            ->assertSee('Configurações')
            ->assertSee('Etiquetas')
            ->assertDontSee('Usuários')
            ->assertDontSee('Centros de Custo')
            ->assertDontSee('Permissões');

        $this->actingAs($this->admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Configurações')
            ->assertSee('Centros de Custo')
            ->assertSee('Usuários')
            ->assertSee('Permissões');
    }

    // ── Dashboard ────────────────────────────────────────────────────

    public function test_dashboard_hides_lista_compra_links_without_permission(): void
    {
        Product::factory()->create(['name' => 'Crítico', 'stock' => 1, 'min_stock' => 5, 'max_stock' => 20]);
        Product::factory()->create(['name' => 'Quase', 'stock' => 6, 'min_stock' => 5, 'max_stock' => 20]);
        $viewer = $this->userWith('Sem Lista', ['movimentacoes.view']);

        $this->actingAs($viewer)->followingRedirects()->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Ver Lista de Compra')
            ->assertDontSee('Adicionar à Lista');

        $this->actingAs($this->admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ver Lista de Compra');
    }
}
