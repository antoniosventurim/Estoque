<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\PurchaseListItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InactiveProductListTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['is_admin' => true]);
    }

    public function test_dashboard_hides_inactive_low_stock_product(): void
    {
        Product::factory()->create(['name' => 'Produto Inativo Oculto', 'stock' => 1, 'min_stock' => 5, 'is_active' => false]);
        Product::factory()->create(['name' => 'Produto Ativo Visivel', 'stock' => 1, 'min_stock' => 5, 'is_active' => true]);

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Produto Ativo Visivel')
            ->assertDontSee('Produto Inativo Oculto');
    }

    public function test_dashboard_hides_inactive_near_min_product(): void
    {
        Product::factory()->create(['name' => 'Produto Inativo Proximo', 'stock' => 12, 'min_stock' => 10, 'is_active' => false]);
        Product::factory()->create(['name' => 'Produto Ativo Proximo', 'stock' => 12, 'min_stock' => 10, 'is_active' => true]);

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Produto Ativo Proximo')
            ->assertDontSee('Produto Inativo Proximo');
    }

    public function test_relatorios_hides_inactive_critical_and_approaching_products(): void
    {
        Product::factory()->create(['name' => 'Critico Inativo', 'stock' => 0, 'min_stock' => 5, 'is_active' => false]);
        Product::factory()->create(['name' => 'Critico Ativo', 'stock' => 0, 'min_stock' => 5, 'is_active' => true]);
        Product::factory()->create(['name' => 'Proximo Inativo', 'stock' => 12, 'min_stock' => 10, 'is_active' => false]);
        Product::factory()->create(['name' => 'Proximo Ativo', 'stock' => 12, 'min_stock' => 10, 'is_active' => true]);

        $this->actingAs($this->admin)
            ->get(route('relatorios'))
            ->assertOk()
            ->assertSee('Critico Ativo')
            ->assertSee('Proximo Ativo')
            ->assertDontSee('Critico Inativo')
            ->assertDontSee('Proximo Inativo');
    }

    public function test_lista_compra_hides_inactive_low_stock_product(): void
    {
        Product::factory()->create(['name' => 'Reposicao Inativa', 'stock' => 1, 'min_stock' => 5, 'is_active' => false]);
        Product::factory()->create(['name' => 'Reposicao Ativa', 'stock' => 1, 'min_stock' => 5, 'is_active' => true]);

        $this->actingAs($this->admin)
            ->get(route('lista-compra.index'))
            ->assertOk()
            ->assertSee('Reposicao Ativa')
            ->assertDontSee('Reposicao Inativa');
    }

    public function test_generate_skips_inactive_low_stock_product(): void
    {
        $active = Product::factory()->create(['name' => 'Solicitado Ativo', 'stock' => 1, 'min_stock' => 5, 'max_stock' => 10, 'is_active' => true]);
        $inactive = Product::factory()->create(['name' => 'Solicitado Inativo', 'stock' => 1, 'min_stock' => 5, 'max_stock' => 10, 'is_active' => false]);

        $this->actingAs($this->admin)
            ->post(route('solicitacoes.store'), [
                'product_ids' => [$active->id, $inactive->id],
            ])
            ->assertRedirect(route('solicitacoes.index'));

        $this->assertDatabaseHas('purchase_request_items', ['product_id' => $active->id]);
        $this->assertDatabaseMissing('purchase_request_items', ['product_id' => $inactive->id]);
    }

    public function test_etiquetas_hides_inactive_product(): void
    {
        Product::factory()->create(['name' => 'Etiqueta Inativa', 'is_active' => false]);
        Product::factory()->create(['name' => 'Etiqueta Ativa', 'is_active' => true]);

        $this->actingAs($this->admin)
            ->get(route('etiquetas.index'))
            ->assertOk()
            ->assertSee('Etiqueta Ativa')
            ->assertDontSee('Etiqueta Inativa');
    }

    public function test_inventario_hides_inactive_product(): void
    {
        Product::factory()->create(['name' => 'Inventario Inativo', 'is_active' => false]);
        Product::factory()->create(['name' => 'Inventario Ativo', 'is_active' => true]);

        $this->actingAs($this->admin)
            ->get(route('inventario'))
            ->assertOk()
            ->assertSee('Inventario Ativo')
            ->assertDontSee('Inventario Inativo');
    }

    public function test_saida_and_entrada_exclude_inactive_product_options(): void
    {
        Product::factory()->create(['name' => 'Movimento Inativo', 'is_active' => false]);
        Product::factory()->create(['name' => 'Movimento Ativo', 'is_active' => true]);

        $this->actingAs($this->admin)
            ->get(route('saida'))
            ->assertOk()
            ->assertSee('Movimento Ativo')
            ->assertDontSee('Movimento Inativo');

        $this->actingAs($this->admin)
            ->get(route('entrada'))
            ->assertOk()
            ->assertSee('Movimento Ativo')
            ->assertDontSee('Movimento Inativo');
    }

    public function test_manual_list_item_of_inactive_product_is_hidden(): void
    {
        $inactive = Product::factory()->create(['name' => 'Manual Inativo', 'stock' => 50, 'min_stock' => 0, 'is_active' => false]);
        PurchaseListItem::create(['product_id' => $inactive->id, 'quantity' => 5, 'user_id' => $this->admin->id]);

        $this->actingAs($this->admin)
            ->get(route('lista-compra.index'))
            ->assertOk()
            ->assertDontSee('Manual Inativo');
    }

    public function test_inactive_product_still_visible_in_products_index(): void
    {
        Product::factory()->create(['name' => 'Cadastro Inativo', 'is_active' => false]);

        $this->actingAs($this->admin)
            ->get(route('produtos.index'))
            ->assertOk()
            ->assertSee('Cadastro Inativo');
    }
}
