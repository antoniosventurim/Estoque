<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\PurchaseListItem;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\User;
use App\Support\PermissionMap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PurchaseListAddTest extends TestCase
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

    private function nearMinProduct(array $attributes = []): Product
    {
        return Product::factory()->create(array_merge([
            'name' => 'Arroz Integral',
            'stock' => 12,
            'min_stock' => 10,
            'max_stock' => 30,
        ], $attributes));
    }

    // ── Listagem no modal ─────────────────────────────────────────────

    public function test_index_lists_near_min_products_in_add_modal(): void
    {
        $this->nearMinProduct();
        Product::factory()->create(['name' => 'Produto Longe', 'stock' => 100, 'min_stock' => 10, 'max_stock' => 100]);
        Product::factory()->create(['name' => 'Produto Abaixo', 'stock' => 5, 'min_stock' => 10, 'max_stock' => 40]);

        $this->actingAs($this->admin)->get(route('lista-compra.index'))
            ->assertOk()
            ->assertSee('Adicionar Próximos')
            ->assertSee('Arroz Integral')
            ->assertSee('Produto Abaixo')
            ->assertDontSee('Produto Longe');
    }

    public function test_index_opens_add_modal_automatically_with_query_flag(): void
    {
        $this->nearMinProduct();

        $this->actingAs($this->admin)->get(route('lista-compra.index', ['adicionar' => 1]))
            ->assertOk()
            ->assertSee('data-auto-open="1"', false);
    }

    public function test_dashboard_shows_add_to_list_link(): void
    {
        $this->nearMinProduct();

        $this->actingAs($this->admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Adicionar à Lista')
            ->assertSee('adicionar=1', false);
    }

    // ── Criação de itens ──────────────────────────────────────────────

    public function test_add_items_creates_manual_list_entries(): void
    {
        $product = $this->nearMinProduct();

        $this->actingAs($this->admin)->post(route('lista-compra.adicionar'), [
            'product_ids' => [$product->id],
            'quantities' => [$product->id => 7],
        ])->assertRedirect(route('lista-compra.index'));

        $this->assertDatabaseHas('purchase_list_items', [
            'product_id' => $product->id,
            'quantity' => 7,
            'user_id' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)->get(route('lista-compra.index'))
            ->assertOk()
            ->assertSee('Adicionado manualmente')
            ->assertSee('Arroz Integral');
    }

    public function test_add_is_idempotent_when_form_is_resubmitted(): void
    {
        $product = $this->nearMinProduct();

        $payload = [
            'product_ids' => [$product->id],
            'quantities' => [$product->id => 5],
        ];

        $this->actingAs($this->admin)->post(route('lista-compra.adicionar'), $payload)
            ->assertRedirect(route('lista-compra.index'));

        $this->actingAs($this->admin)->post(route('lista-compra.adicionar'), $payload)
            ->assertRedirect(route('lista-compra.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('purchase_list_items', 1);
        $this->assertDatabaseHas('purchase_list_items', ['product_id' => $product->id, 'quantity' => 5]);
    }

    // ── Skip de abaixo-do-mínimo / duplicados ─────────────────────────

    public function test_add_skips_below_minimum_and_already_listed_products(): void
    {
        $below = Product::factory()->create(['name' => 'Abaixo Min', 'stock' => 2, 'min_stock' => 10, 'max_stock' => 40]);
        $near = $this->nearMinProduct();
        PurchaseListItem::create(['product_id' => $near->id, 'quantity' => 3, 'user_id' => $this->admin->id]);

        $this->actingAs($this->admin)->post(route('lista-compra.adicionar'), [
            'product_ids' => [$below->id, $near->id],
            'quantities' => [$below->id => 10, $near->id => 10],
        ])->assertRedirect(route('lista-compra.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('purchase_list_items', 1);
        $this->assertDatabaseHas('purchase_list_items', ['product_id' => $near->id, 'quantity' => 3]);
    }

    public function test_add_ignores_products_with_pending_request_in_modal(): void
    {
        $near = $this->nearMinProduct(['name' => 'Produto Pendente']);

        $request = PurchaseRequest::create(['user_id' => $this->admin->id, 'status' => PurchaseRequest::STATUS_PENDING]);
        $request->items()->create(['product_id' => $near->id, 'quantity' => 10]);

        // Fora do modal de adição (e de qualquer outro ponto da página).
        $this->actingAs($this->admin)->get(route('lista-compra.index'))
            ->assertOk()
            ->assertDontSee('Produto Pendente');

        $this->assertDatabaseCount('purchase_list_items', 0);
    }

    // ── Validação de quantidades ──────────────────────────────────────

    public function test_add_validates_required_fields_and_quantities(): void
    {
        $product = $this->nearMinProduct();

        $this->actingAs($this->admin)->post(route('lista-compra.adicionar'), [])
            ->assertSessionHasErrors(['product_ids', 'quantities']);

        $this->actingAs($this->admin)->post(route('lista-compra.adicionar'), [
            'product_ids' => [$product->id],
            'quantities' => [$product->id => 0],
        ])->assertSessionHasErrors('quantities.'.$product->id);

        $this->actingAs($this->admin)->post(route('lista-compra.adicionar'), [
            'product_ids' => [$product->id],
            'quantities' => [$product->id => -2],
        ])->assertSessionHasErrors('quantities.'.$product->id);

        $this->assertDatabaseCount('purchase_list_items', 0);
    }

    // ── Adição manual com busca (modal) ───────────────────────────────

    public function test_search_returns_active_products_json(): void
    {
        Product::factory()->create(['name' => 'Café Torrado', 'stock' => 100, 'min_stock' => 10, 'max_stock' => 0]);
        Product::factory()->create(['name' => 'Produto Inativo', 'is_active' => false]);

        $this->actingAs($this->admin)->get(route('lista-compra.buscar', ['q' => 'Café']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['name' => 'Café Torrado']);
    }

    public function test_search_requires_minimum_length_and_excludes_listed_products(): void
    {
        $listed = $this->nearMinProduct(['name' => 'Arroz Longo']);
        PurchaseListItem::create(['product_id' => $listed->id, 'quantity' => 3, 'user_id' => $this->admin->id]);
        Product::factory()->create(['name' => 'Arroz Branco']);

        $this->actingAs($this->admin)->get(route('lista-compra.buscar', ['q' => 'a']))
            ->assertOk()
            ->assertExactJson([]);

        $this->actingAs($this->admin)->get(route('lista-compra.buscar', ['q' => 'Arroz']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['name' => 'Arroz Branco']);
    }

    public function test_add_manual_creates_entries_for_any_active_product(): void
    {
        $farProduct = Product::factory()->create(['name' => 'Produto Longe', 'stock' => 100, 'min_stock' => 10, 'max_stock' => 200]);
        $belowProduct = Product::factory()->create(['name' => 'Produto Abaixo', 'stock' => 1, 'min_stock' => 10, 'max_stock' => 50]);

        $this->actingAs($this->admin)->post(route('lista-compra.adicionarManual'), [
            'product_ids' => [$farProduct->id, $belowProduct->id],
            'quantities' => [$farProduct->id => 8, $belowProduct->id => 4],
        ])->assertRedirect(route('lista-compra.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('purchase_list_items', [
            'product_id' => $farProduct->id,
            'quantity' => 8,
            'user_id' => $this->admin->id,
        ]);
        $this->assertDatabaseHas('purchase_list_items', [
            'product_id' => $belowProduct->id,
            'quantity' => 4,
            'user_id' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)->get(route('lista-compra.index'))
            ->assertOk()
            ->assertSee('Adicionado manualmente');
    }

    public function test_add_manual_skips_already_listed_products(): void
    {
        $product = $this->nearMinProduct();
        PurchaseListItem::create(['product_id' => $product->id, 'quantity' => 3, 'user_id' => $this->admin->id]);

        $this->actingAs($this->admin)->post(route('lista-compra.adicionarManual'), [
            'product_ids' => [$product->id],
            'quantities' => [$product->id => 10],
        ])->assertRedirect(route('lista-compra.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('purchase_list_items', 1);
        $this->assertDatabaseHas('purchase_list_items', ['product_id' => $product->id, 'quantity' => 3]);
    }

    public function test_add_manual_logs_activity_with_causer(): void
    {
        $product = Product::factory()->create(['name' => 'Item Logado', 'stock' => 100, 'min_stock' => 10]);

        $this->actingAs($this->admin)->post(route('lista-compra.adicionarManual'), [
            'product_ids' => [$product->id],
            'quantities' => [$product->id => 5],
        ])->assertRedirect(route('lista-compra.index'));

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'estoque',
            'event' => 'created',
            'subject_type' => PurchaseListItem::class,
            'causer_type' => \App\Models\User::class,
            'causer_id' => $this->admin->id,
        ]);
    }

    public function test_search_and_add_manual_require_create_permission(): void
    {
        $product = $this->nearMinProduct();
        $viewer = User::factory()->create(['is_admin' => false]);
        $role = Role::firstOrCreate(['name' => 'Somente Visualização Busca']);
        $role->syncPermissions(['lista-compra.view']);
        $viewer->assignRole($role);

        $this->actingAs($viewer)->get(route('lista-compra.buscar', ['q' => 'Arroz']))
            ->assertForbidden();

        $this->actingAs($viewer)->post(route('lista-compra.adicionarManual'), [
            'product_ids' => [$product->id],
            'quantities' => [$product->id => 5],
        ])->assertForbidden();

        $this->assertDatabaseCount('purchase_list_items', 0);
    }

    public function test_index_shows_manual_add_button(): void
    {
        $this->actingAs($this->admin)->get(route('lista-compra.index'))
            ->assertOk()
            ->assertSee('Adicionar Itens')
            ->assertSee('manual-modal', false);
    }

    // ── Remoção ───────────────────────────────────────────────────────

    public function test_destroy_item_removes_from_list(): void
    {
        $product = $this->nearMinProduct();
        $item = PurchaseListItem::create(['product_id' => $product->id, 'quantity' => 8, 'user_id' => $this->admin->id]);

        $this->actingAs($this->admin)
            ->delete(route('lista-compra.destroyItem', $item->id))
            ->assertRedirect(route('lista-compra.index'));

        $this->assertDatabaseCount('purchase_list_items', 0);

        $this->actingAs($this->admin)->get(route('lista-compra.index'))
            ->assertOk()
            ->assertDontSee('Adicionado manualmente');
    }

    // ── Ciclo de vida dos itens na geração de solicitação ──────────────

    public function test_generate_keeps_manual_items_listed_with_pending_status(): void
    {
        $manual = $this->nearMinProduct();
        $low = Product::factory()->create(['name' => 'Baixo', 'stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);

        PurchaseListItem::create(['product_id' => $manual->id, 'quantity' => 6, 'user_id' => $this->admin->id]);

        $this->actingAs($this->admin)->post(route('solicitacoes.store'), [
            'product_ids' => [$manual->id, $low->id],
        ])->assertRedirect(route('solicitacoes.index'));

        $this->assertDatabaseCount('purchase_requests', 1);

        // O item manual continua na lista e passa a exibir o status de pendência.
        $this->assertDatabaseCount('purchase_list_items', 1);
        $this->assertDatabaseHas('purchase_list_items', ['product_id' => $manual->id, 'quantity' => 6]);

        $this->assertDatabaseHas('purchase_request_items', ['product_id' => $manual->id, 'quantity' => 6]);
        $this->assertDatabaseHas('purchase_request_items', ['product_id' => $low->id, 'quantity' => 18]);

        $this->actingAs($this->admin)->get(route('lista-compra.index'))
            ->assertOk()
            ->assertSee('Arroz Integral')
            ->assertSee('Baixo')
            ->assertSee('Aguardando recebimento')
            ->assertDontSee('Adicionado manualmente')
            ->assertDontSee('Adicionado automaticamente');
    }

    public function test_generate_uses_custom_quantity_for_manual_item(): void
    {
        $manual = $this->nearMinProduct();

        PurchaseListItem::create(['product_id' => $manual->id, 'quantity' => 9, 'user_id' => $this->admin->id]);

        $this->actingAs($this->admin)->post(route('solicitacoes.store'), [
            'product_ids' => [$manual->id],
            'quantities' => [$manual->id => 4],
        ])->assertRedirect(route('solicitacoes.index'));

        $this->assertDatabaseHas('purchase_request_items', [
            'product_id' => $manual->id,
            'quantity' => 4,
        ]);
        $this->assertDatabaseCount('purchase_list_items', 1);
    }

    public function test_generate_skips_manual_item_when_not_selected(): void
    {
        $manual = $this->nearMinProduct();
        $low = Product::factory()->create(['name' => 'Baixo', 'stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);
        PurchaseListItem::create(['product_id' => $manual->id, 'quantity' => 9, 'user_id' => $this->admin->id]);

        // Item desmarcado (fora de product_ids) não entra na solicitação.
        $this->actingAs($this->admin)->post(route('solicitacoes.store'), [
            'product_ids' => [$low->id],
        ])->assertRedirect(route('solicitacoes.index'));

        $this->assertDatabaseCount('purchase_requests', 1);
        $this->assertDatabaseCount('purchase_request_items', 1);
        $this->assertDatabaseHas('purchase_request_items', ['product_id' => $low->id, 'quantity' => 18]);
        $this->assertDatabaseMissing('purchase_request_items', ['product_id' => $manual->id]);
        $this->assertDatabaseCount('purchase_list_items', 1);
    }

    public function test_generate_modal_shows_manual_item_with_stored_quantity(): void
    {
        $manual = $this->nearMinProduct();
        PurchaseListItem::create(['product_id' => $manual->id, 'quantity' => 6, 'user_id' => $this->admin->id]);

        $this->actingAs($this->admin)->get(route('lista-compra.index'))
            ->assertOk()
            ->assertSee('Gerar Solicitação de Compra')
            ->assertSee('quantities['.$manual->id, false);
    }

    // ── Recebimento e exclusão da solicitação ─────────────────────────

    public function test_deliver_removes_received_manual_items_from_the_list(): void
    {
        $manual = $this->nearMinProduct();

        PurchaseListItem::create(['product_id' => $manual->id, 'quantity' => 6, 'user_id' => $this->admin->id]);

        $this->actingAs($this->admin)->post(route('solicitacoes.store'), [
            'product_ids' => [$manual->id],
        ])->assertRedirect(route('solicitacoes.index'));

        $request = PurchaseRequest::firstOrFail();

        $this->actingAs($this->admin)->post(route('solicitacoes.deliver', $request))
            ->assertRedirect(route('solicitacoes.index'));

        $this->assertDatabaseCount('purchase_list_items', 0);
        $this->assertDatabaseHas('products', ['id' => $manual->id, 'stock' => 18]);
        $this->assertDatabaseHas('purchase_requests', ['id' => $request->id, 'status' => PurchaseRequest::STATUS_DELIVERED]);

        // Recebido e acima do mínimo: sai da lista de compra.
        $this->actingAs($this->admin)->get(route('lista-compra.index'))
            ->assertOk()
            ->assertDontSee('Arroz Integral')
            ->assertDontSee('Adicionado manualmente');
    }

    public function test_partial_deliver_keeps_pending_manual_item_with_remaining_quantity(): void
    {
        $manual = $this->nearMinProduct();

        PurchaseListItem::create(['product_id' => $manual->id, 'quantity' => 6, 'user_id' => $this->admin->id]);

        $this->actingAs($this->admin)->post(route('solicitacoes.store'), [
            'product_ids' => [$manual->id],
        ])->assertRedirect(route('solicitacoes.index'));

        $request = PurchaseRequest::firstOrFail();
        $item = PurchaseRequestItem::firstOrFail();

        $this->actingAs($this->admin)->post(route('solicitacoes.deliver', $request), [
            'received' => [$item->id => 4],
        ])->assertRedirect(route('solicitacoes.show', $request));

        $this->assertDatabaseHas('purchase_requests', ['id' => $request->id, 'status' => PurchaseRequest::STATUS_PARTIAL]);
        $this->assertDatabaseHas('products', ['id' => $manual->id, 'stock' => 16]);

        // Ainda faltando: permanece na lista com a quantidade restante.
        $this->assertDatabaseHas('purchase_list_items', ['product_id' => $manual->id, 'quantity' => 2]);

        $this->actingAs($this->admin)->get(route('lista-compra.index'))
            ->assertOk()
            ->assertSee('Arroz Integral')
            ->assertSee('Aguardando recebimento');
    }

    public function test_destroy_keeps_manual_items_listed_and_clears_pending_status(): void
    {
        $manual = $this->nearMinProduct();

        PurchaseListItem::create(['product_id' => $manual->id, 'quantity' => 6, 'user_id' => $this->admin->id]);

        $this->actingAs($this->admin)->post(route('solicitacoes.store'), [
            'product_ids' => [$manual->id],
        ])->assertRedirect(route('solicitacoes.index'));

        $this->actingAs($this->admin)->get(route('lista-compra.index'))
            ->assertOk()
            ->assertSee('Aguardando recebimento')
            ->assertDontSee('Adicionado manualmente');

        $request = PurchaseRequest::firstOrFail();

        $this->actingAs($this->admin)->delete(route('solicitacoes.destroy', $request))
            ->assertRedirect(route('solicitacoes.index'));

        $this->assertDatabaseMissing('purchase_requests', ['id' => $request->id]);
        $this->assertDatabaseHas('purchase_list_items', [
            'product_id' => $manual->id,
            'quantity' => 6,
            'user_id' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)->get(route('lista-compra.index'))
            ->assertOk()
            ->assertSee('Arroz Integral')
            ->assertSee('Adicionado manualmente')
            ->assertDontSee('Aguardando recebimento');
    }

    public function test_pending_manual_item_cannot_be_removed_from_the_list(): void
    {
        $manual = $this->nearMinProduct();

        PurchaseListItem::create(['product_id' => $manual->id, 'quantity' => 6, 'user_id' => $this->admin->id]);

        $this->actingAs($this->admin)->post(route('solicitacoes.store'), [
            'product_ids' => [$manual->id],
        ])->assertRedirect(route('solicitacoes.index'));

        $item = PurchaseListItem::firstOrFail();

        // Interface: item pendente não oferece a ação de excluir.
        $this->actingAs($this->admin)->get(route('lista-compra.index'))
            ->assertOk()
            ->assertSee('Aguardando recebimento')
            ->assertDontSee(route('lista-compra.destroyItem', $item->id), false);

        // Servidor: recusa a remoção enquanto houver solicitação aberta.
        $this->actingAs($this->admin)->delete(route('lista-compra.destroyItem', $item->id))
            ->assertRedirect(route('lista-compra.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('purchase_list_items', 1);

        // Excluindo a solicitação, o item volta a ser removível.
        $request = PurchaseRequest::firstOrFail();

        $this->actingAs($this->admin)->delete(route('solicitacoes.destroy', $request))
            ->assertRedirect(route('solicitacoes.index'));

        $this->actingAs($this->admin)->get(route('lista-compra.index'))
            ->assertOk()
            ->assertSee(route('lista-compra.destroyItem', $item->id), false);

        $this->actingAs($this->admin)->delete(route('lista-compra.destroyItem', $item->id))
            ->assertRedirect(route('lista-compra.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseCount('purchase_list_items', 0);
    }

    public function test_destroy_does_not_list_low_stock_products_that_return_automatically(): void
    {
        $low = Product::factory()->create(['name' => 'Baixo', 'stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);

        $this->actingAs($this->admin)->post(route('solicitacoes.store'), [
            'product_ids' => [$low->id],
        ])->assertRedirect(route('solicitacoes.index'));

        $request = PurchaseRequest::firstOrFail();

        $this->actingAs($this->admin)->delete(route('solicitacoes.destroy', $request))
            ->assertRedirect(route('solicitacoes.index'));

        $this->assertDatabaseCount('purchase_list_items', 0);

        $this->actingAs($this->admin)->get(route('lista-compra.index'))
            ->assertOk()
            ->assertSee('Baixo')
            ->assertDontSee('Adicionado manualmente');
    }

    public function test_destroy_skips_inactive_and_already_listed_products(): void
    {
        $inactive = $this->nearMinProduct(['name' => 'Inativo', 'stock' => 12, 'is_active' => false]);
        $listed = $this->nearMinProduct(['name' => 'Ja Listado', 'stock' => 40, 'min_stock' => 5]);

        // Listado manualmente enquanto a solicitação já estava aberta.
        PurchaseListItem::create(['product_id' => $listed->id, 'quantity' => 2, 'user_id' => $this->admin->id]);

        $request = PurchaseRequest::create(['user_id' => $this->admin->id, 'status' => PurchaseRequest::STATUS_PENDING]);
        $request->items()->create(['product_id' => $inactive->id, 'quantity' => 4]);
        $request->items()->create(['product_id' => $listed->id, 'quantity' => 2]);

        $this->actingAs($this->admin)->delete(route('solicitacoes.destroy', $request))
            ->assertRedirect(route('solicitacoes.index'));

        $this->assertDatabaseCount('purchase_list_items', 1);
        $this->assertDatabaseMissing('purchase_list_items', ['product_id' => $inactive->id]);
        $this->assertDatabaseHas('purchase_list_items', ['product_id' => $listed->id, 'quantity' => 2]);
    }

    public function test_destroy_item_returns_low_stock_product_to_the_list(): void
    {
        $low = Product::factory()->create(['name' => 'Baixo Removido', 'stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);
        $other = Product::factory()->create(['name' => 'Outro Baixo', 'stock' => 1, 'min_stock' => 5, 'max_stock' => 20]);

        $this->actingAs($this->admin)->post(route('solicitacoes.store'), [
            'product_ids' => [$low->id, $other->id],
        ])->assertRedirect(route('solicitacoes.index'));

        $request = PurchaseRequest::firstOrFail();
        $item = $request->items()->where('product_id', $low->id)->firstOrFail();

        // Enquanto solicitado, os dois produtos ficam com badge de pendência
        // (badge renderizado na tabela desktop e nos cards mobile → 2× cada).
        $response = $this->actingAs($this->admin)->get(route('lista-compra.index'));
        $response->assertOk()->assertSee('Baixo Removido')->assertSee('Aguardando recebimento');
        $this->assertSame(4, substr_count($response->getContent(), 'Aguardando recebimento'));

        $this->actingAs($this->admin)
            ->delete(route('solicitacoes.destroyItem', [$request, $item]))
            ->assertRedirect(route('solicitacoes.show', $request));

        // Removido da solicitação: volta ao cálculo automático (abaixo do mínimo),
        // sem badge de pendência e sem row em purchase_list_items.
        $this->assertDatabaseCount('purchase_request_items', 1);
        $this->assertDatabaseCount('purchase_list_items', 0);

        $response = $this->actingAs($this->admin)->get(route('lista-compra.index'));
        $response->assertOk()->assertSee('Baixo Removido');
        // Só "Outro Baixo" (ainda na solicitação) mantém o badge (2 renderizações).
        $this->assertSame(2, substr_count($response->getContent(), 'Aguardando recebimento'));

        // O produto volta a ser elegível para uma nova geração de solicitação.
        $this->actingAs($this->admin)->post(route('solicitacoes.store'), [
            'product_ids' => [$low->id],
        ])->assertRedirect(route('solicitacoes.index'));

        $this->assertDatabaseCount('purchase_requests', 2);
        $this->assertDatabaseHas('purchase_request_items', ['product_id' => $low->id]);
    }

    // ── Permissões de operador ────────────────────────────────────────

    public function test_operator_with_permissions_can_add_and_remove(): void
    {
        $product = $this->nearMinProduct();
        $operator = User::factory()->create(['is_admin' => false]);
        $role = Role::firstOrCreate(['name' => 'Operador']);
        $role->syncPermissions(PermissionMap::OPERATOR_PERMISSIONS);
        $operator->assignRole($role);

        $this->actingAs($operator)->get(route('lista-compra.index'))->assertOk();

        $this->actingAs($operator)->post(route('lista-compra.adicionar'), [
            'product_ids' => [$product->id],
            'quantities' => [$product->id => 5],
        ])->assertRedirect(route('lista-compra.index'));

        $item = PurchaseListItem::firstOrFail();

        $this->actingAs($operator)
            ->delete(route('lista-compra.destroyItem', $item->id))
            ->assertRedirect(route('lista-compra.index'));

        $this->assertDatabaseCount('purchase_list_items', 0);
    }

    public function test_user_with_view_only_cannot_add_or_remove(): void
    {
        $product = $this->nearMinProduct();
        $viewer = User::factory()->create(['is_admin' => false]);
        $role = Role::firstOrCreate(['name' => 'Somente Visualização']);
        $role->syncPermissions(['lista-compra.view']);
        $viewer->assignRole($role);

        $this->actingAs($viewer)->get(route('lista-compra.index'))
            ->assertOk()
            ->assertDontSee('Adicionar Próximos');

        $this->actingAs($viewer)->post(route('lista-compra.adicionar'), [
            'product_ids' => [$product->id],
            'quantities' => [$product->id => 5],
        ])->assertForbidden();

        $item = PurchaseListItem::create(['product_id' => $product->id, 'quantity' => 4, 'user_id' => $this->admin->id]);

        $this->actingAs($viewer)
            ->delete(route('lista-compra.destroyItem', $item->id))
            ->assertForbidden();

        $this->assertDatabaseCount('purchase_list_items', 1);
    }

    // ── Exportação ────────────────────────────────────────────────────

    public function test_lista_compra_no_longer_shows_export_button(): void
    {
        $this->nearMinProduct();

        $this->actingAs($this->admin)->get(route('lista-compra.index'))
            ->assertOk()
            ->assertDontSee('Baixar Excel');
    }

    public function test_export_is_available_on_purchase_request_show(): void
    {
        $product = $this->nearMinProduct(['stock' => 0, 'min_stock' => 10, 'max_stock' => 30]);

        $this->actingAs($this->admin)->post(route('solicitacoes.store'), [
            'product_ids' => [$product->id],
        ])->assertRedirect(route('solicitacoes.index'));

        $request = PurchaseRequest::first();

        $this->actingAs($this->admin)->get(route('solicitacoes.show', $request))
            ->assertOk()
            ->assertSee('Baixar Excel')
            ->assertSee(route('solicitacoes.export', $request), false);

        $this->actingAs($this->admin)->get(route('solicitacoes.export', $request))
            ->assertOk()
            ->assertDownload('lista-compra-'.now()->format('d-m-Y').'.xlsx');

        $this->assertDatabaseHas('purchase_request_items', ['product_id' => $product->id]);
    }
}
