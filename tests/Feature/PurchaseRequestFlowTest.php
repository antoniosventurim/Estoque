<?php

namespace Tests\Feature;

use App\Models\Movement;
use App\Models\Product;
use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseRequestFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_admin' => true]);
    }

    public function test_store_creates_purchase_request_from_low_stock_products(): void
    {
        $low = Product::factory()->create(['stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);
        Product::factory()->create(['stock' => 50, 'min_stock' => 5, 'max_stock' => 20]);

        $response = $this->actingAs($this->admin)->post(route('solicitacoes.store'), [
            'product_ids' => [$low->id],
        ]);

        $response->assertRedirect(route('solicitacoes.index'));
        $this->assertDatabaseCount('purchase_requests', 1);
        $this->assertDatabaseCount('purchase_request_items', 1);

        $item = \App\Models\PurchaseRequestItem::first();
        $this->assertEquals(18, $item->quantity);
    }

    public function test_store_skips_products_already_in_pending_request(): void
    {
        $product = Product::factory()->create(['stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);

        $request = PurchaseRequest::create(['user_id' => $this->admin->id, 'status' => PurchaseRequest::STATUS_PENDING]);
        $request->items()->create(['product_id' => $product->id, 'quantity' => 18]);

        $this->actingAs($this->admin)->post(route('solicitacoes.store'), [
            'product_ids' => [$product->id],
        ])->assertSessionHas('error');

        $this->assertDatabaseCount('purchase_requests', 1);
    }

    public function test_store_accepts_custom_quantity(): void
    {
        $product = Product::factory()->create(['stock' => 0, 'min_stock' => 5, 'max_stock' => 50]);

        $this->actingAs($this->admin)->post(route('solicitacoes.store'), [
            'product_ids' => [$product->id],
            'quantities' => [$product->id => 30],
        ])->assertRedirect(route('solicitacoes.index'));

        $this->assertDatabaseHas('purchase_request_items', [
            'product_id' => $product->id,
            'quantity' => 30,
        ]);
    }

    public function test_store_caps_custom_quantity_at_default(): void
    {
        $product = Product::factory()->create(['stock' => 0, 'min_stock' => 5, 'max_stock' => 50]);

        $this->actingAs($this->admin)->post(route('solicitacoes.store'), [
            'product_ids' => [$product->id],
            'quantities' => [$product->id => 999],
        ]);

        $this->assertDatabaseHas('purchase_request_items', [
            'product_id' => $product->id,
            'quantity' => 50,
        ]);
    }

    public function test_store_excludes_unselected_items(): void
    {
        $productA = Product::factory()->create(['stock' => 0, 'min_stock' => 5, 'max_stock' => 50]);
        $productB = Product::factory()->create(['stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);

        $this->actingAs($this->admin)->post(route('solicitacoes.store'), [
            'product_ids' => [$productB->id],
            'quantities' => [$productA->id => 10, $productB->id => 10],
        ])->assertRedirect(route('solicitacoes.index'));

        $this->assertDatabaseCount('purchase_request_items', 1);
        $this->assertDatabaseHas('purchase_request_items', [
            'product_id' => $productB->id,
            'quantity' => 10,
        ]);
    }

    public function test_store_requires_at_least_one_selected_product(): void
    {
        Product::factory()->create(['stock' => 0, 'min_stock' => 5, 'max_stock' => 50]);

        $this->actingAs($this->admin)->post(route('solicitacoes.store'), [])
            ->assertSessionHasErrors('product_ids');

        $this->assertDatabaseCount('purchase_requests', 0);
    }

    public function test_store_rejects_zero_quantity_for_selected_product(): void
    {
        $product = Product::factory()->create(['stock' => 0, 'min_stock' => 5, 'max_stock' => 50]);

        $this->actingAs($this->admin)->post(route('solicitacoes.store'), [
            'product_ids' => [$product->id],
            'quantities' => [$product->id => 0],
        ])->assertSessionHasErrors('quantities.'.$product->id);

        $this->assertDatabaseCount('purchase_requests', 0);
    }

    public function test_deliver_updates_stock_and_creates_in_movement(): void
    {
        $product = Product::factory()->create(['stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);

        $request = PurchaseRequest::create(['user_id' => $this->admin->id, 'status' => PurchaseRequest::STATUS_PENDING]);
        $request->items()->create(['product_id' => $product->id, 'quantity' => 18]);

        $response = $this->actingAs($this->admin)->post(route('solicitacoes.deliver', $request));

        $response->assertRedirect(route('solicitacoes.index'));
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 20]);
        $this->assertDatabaseHas('movements', [
            'product_id' => $product->id,
            'type' => Movement::TYPE_IN,
            'quantity' => 18,
            'stock_before' => 2,
            'stock_after' => 20,
            'user_id' => $this->admin->id,
        ]);
        $this->assertDatabaseHas('purchase_requests', [
            'id' => $request->id,
            'status' => PurchaseRequest::STATUS_DELIVERED,
            'delivered_by' => $this->admin->id,
        ]);
    }

    public function test_delivered_request_cannot_be_deleted(): void
    {
        $product = Product::factory()->create(['stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);

        $request = PurchaseRequest::create(['user_id' => $this->admin->id, 'status' => PurchaseRequest::STATUS_PENDING]);
        $request->items()->create(['product_id' => $product->id, 'quantity' => 18]);

        $this->actingAs($this->admin)->post(route('solicitacoes.deliver', $request));

        $this->actingAs($this->admin)->delete(route('solicitacoes.destroy', $request))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('purchase_requests', ['id' => $request->id]);
    }

    public function test_partial_receive_updates_stock_and_sets_partial_status(): void
    {
        $productA = Product::factory()->create(['stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);
        $productB = Product::factory()->create(['stock' => 1, 'min_stock' => 5, 'max_stock' => 20]);

        $request = PurchaseRequest::create(['user_id' => $this->admin->id, 'status' => PurchaseRequest::STATUS_PENDING]);
        $itemA = $request->items()->create(['product_id' => $productA->id, 'quantity' => 18]);
        $itemB = $request->items()->create(['product_id' => $productB->id, 'quantity' => 19]);

        $response = $this->actingAs($this->admin)->post(route('solicitacoes.deliver', $request), [
            'received' => [$itemA->id => 18, $itemB->id => 0],
        ]);

        $response->assertRedirect(route('solicitacoes.show', $request));
        $this->assertDatabaseHas('products', ['id' => $productA->id, 'stock' => 20]);
        $this->assertDatabaseHas('products', ['id' => $productB->id, 'stock' => 1]);
        $this->assertDatabaseHas('movements', [
            'product_id' => $productA->id,
            'type' => Movement::TYPE_IN,
            'quantity' => 18,
        ]);
        $this->assertDatabaseCount('movements', 1);
        $this->assertDatabaseHas('purchase_requests', ['id' => $request->id, 'status' => PurchaseRequest::STATUS_PARTIAL]);
        $this->assertDatabaseHas('purchase_request_items', ['id' => $itemA->id, 'received_quantity' => 18]);
        $this->assertDatabaseHas('purchase_request_items', ['id' => $itemB->id, 'received_quantity' => 0]);
    }

    public function test_partial_receive_cannot_exceed_missing_quantity(): void
    {
        $product = Product::factory()->create(['stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);

        $request = PurchaseRequest::create(['user_id' => $this->admin->id, 'status' => PurchaseRequest::STATUS_PENDING]);
        $item = $request->items()->create(['product_id' => $product->id, 'quantity' => 18]);

        $this->actingAs($this->admin)->post(route('solicitacoes.deliver', $request), [
            'received' => [$item->id => 999],
        ]);

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 20]);
        $this->assertDatabaseHas('purchase_request_items', ['id' => $item->id, 'received_quantity' => 18]);
        $this->assertDatabaseHas('purchase_requests', ['id' => $request->id, 'status' => PurchaseRequest::STATUS_DELIVERED]);
    }

    public function test_partial_then_finalize_receives_remaining_and_delivers(): void
    {
        $productA = Product::factory()->create(['stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);
        $productB = Product::factory()->create(['stock' => 1, 'min_stock' => 5, 'max_stock' => 20]);

        $request = PurchaseRequest::create(['user_id' => $this->admin->id, 'status' => PurchaseRequest::STATUS_PENDING]);
        $itemA = $request->items()->create(['product_id' => $productA->id, 'quantity' => 18]);
        $itemB = $request->items()->create(['product_id' => $productB->id, 'quantity' => 19]);

        $this->actingAs($this->admin)->post(route('solicitacoes.deliver', $request), [
            'received' => [$itemA->id => 10, $itemB->id => 0],
        ]);

        $this->assertDatabaseHas('purchase_requests', ['id' => $request->id, 'status' => PurchaseRequest::STATUS_PARTIAL]);

        $this->actingAs($this->admin)->post(route('solicitacoes.deliver', $request))
            ->assertRedirect(route('solicitacoes.index'));

        $this->assertDatabaseHas('products', ['id' => $productA->id, 'stock' => 20]);
        $this->assertDatabaseHas('products', ['id' => $productB->id, 'stock' => 20]);
        $this->assertDatabaseHas('purchase_request_items', ['id' => $itemA->id, 'received_quantity' => 18]);
        $this->assertDatabaseHas('purchase_request_items', ['id' => $itemB->id, 'received_quantity' => 19]);
        $this->assertDatabaseHas('purchase_requests', [
            'id' => $request->id,
            'status' => PurchaseRequest::STATUS_DELIVERED,
            'delivered_by' => $this->admin->id,
        ]);
    }

    public function test_partial_request_cannot_be_deleted(): void
    {
        $product = Product::factory()->create(['stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);

        $request = PurchaseRequest::create(['user_id' => $this->admin->id, 'status' => PurchaseRequest::STATUS_PENDING]);
        $item = $request->items()->create(['product_id' => $product->id, 'quantity' => 18]);

        $this->actingAs($this->admin)->post(route('solicitacoes.deliver', $request), [
            'received' => [$item->id => 5],
        ]);

        $this->actingAs($this->admin)->delete(route('solicitacoes.destroy', $request))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('purchase_requests', ['id' => $request->id, 'status' => PurchaseRequest::STATUS_PARTIAL]);
    }

    public function test_pending_request_can_be_deleted(): void
    {
        $request = PurchaseRequest::create(['user_id' => $this->admin->id, 'status' => PurchaseRequest::STATUS_PENDING]);

        $this->actingAs($this->admin)->delete(route('solicitacoes.destroy', $request))
            ->assertRedirect(route('solicitacoes.index'));

        $this->assertDatabaseMissing('purchase_requests', ['id' => $request->id]);
    }

    public function test_non_admin_cannot_access_solicitacoes(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)->get(route('solicitacoes.index'))
            ->assertForbidden();
    }

    // ── Remoção de item individual ────────────────────────────────────

    public function test_destroy_item_removes_it_from_pending_request(): void
    {
        $productA = Product::factory()->create(['stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);
        $productB = Product::factory()->create(['stock' => 1, 'min_stock' => 5, 'max_stock' => 20]);

        $request = PurchaseRequest::create(['user_id' => $this->admin->id, 'status' => PurchaseRequest::STATUS_PENDING]);
        $itemA = $request->items()->create(['product_id' => $productA->id, 'quantity' => 18]);
        $request->items()->create(['product_id' => $productB->id, 'quantity' => 19]);

        $this->actingAs($this->admin)
            ->delete(route('solicitacoes.destroyItem', [$request, $itemA]))
            ->assertRedirect(route('solicitacoes.show', $request))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('purchase_request_items', ['id' => $itemA->id]);
        $this->assertDatabaseCount('purchase_request_items', 1);
        $this->assertDatabaseHas('purchase_requests', ['id' => $request->id, 'status' => PurchaseRequest::STATUS_PENDING]);
    }

    public function test_destroy_last_item_deletes_the_request(): void
    {
        $product = Product::factory()->create(['stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);

        $request = PurchaseRequest::create(['user_id' => $this->admin->id, 'status' => PurchaseRequest::STATUS_PENDING]);
        $item = $request->items()->create(['product_id' => $product->id, 'quantity' => 18]);

        $this->actingAs($this->admin)
            ->delete(route('solicitacoes.destroyItem', [$request, $item]))
            ->assertRedirect(route('solicitacoes.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('purchase_requests', ['id' => $request->id]);
        $this->assertDatabaseCount('purchase_request_items', 0);
    }

    public function test_destroy_item_is_rejected_on_non_pending_request(): void
    {
        $product = Product::factory()->create(['stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);

        $request = PurchaseRequest::create(['user_id' => $this->admin->id, 'status' => PurchaseRequest::STATUS_PENDING]);
        $item = $request->items()->create(['product_id' => $product->id, 'quantity' => 18]);

        $this->actingAs($this->admin)->post(route('solicitacoes.deliver', $request), [
            'received' => [$item->id => 18],
        ]);

        $this->actingAs($this->admin)
            ->delete(route('solicitacoes.destroyItem', [$request, $item]))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('purchase_request_items', 1);
        $this->assertDatabaseHas('purchase_requests', ['id' => $request->id, 'status' => PurchaseRequest::STATUS_DELIVERED]);
    }

    public function test_destroy_item_rejects_item_from_another_request(): void
    {
        $product = Product::factory()->create(['stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);

        $requestA = PurchaseRequest::create(['user_id' => $this->admin->id, 'status' => PurchaseRequest::STATUS_PENDING]);
        $requestA->items()->create(['product_id' => $product->id, 'quantity' => 18]);

        $requestB = PurchaseRequest::create(['user_id' => $this->admin->id, 'status' => PurchaseRequest::STATUS_PENDING]);
        $itemB = $requestB->items()->create(['product_id' => $product->id, 'quantity' => 10]);

        $this->actingAs($this->admin)
            ->delete(route('solicitacoes.destroyItem', [$requestA, $itemB]))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('purchase_request_items', 2);
    }

    public function test_destroy_item_is_allowed_on_partial_request_when_not_received(): void
    {
        $cafe = Product::factory()->create(['name' => 'Café Torrado', 'stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);
        $sugar = Product::factory()->create(['name' => 'Açúcar Refinado', 'stock' => 1, 'min_stock' => 5, 'max_stock' => 20]);

        $request = PurchaseRequest::create(['user_id' => $this->admin->id, 'status' => PurchaseRequest::STATUS_PENDING]);
        $itemCafe = $request->items()->create(['product_id' => $cafe->id, 'quantity' => 10]);
        $itemSugar = $request->items()->create(['product_id' => $sugar->id, 'quantity' => 8]);

        // Recebe parcialmente só o café (3 de 10) → status vira parcial.
        $this->actingAs($this->admin)->post(route('solicitacoes.deliver', $request), [
            'received' => [$itemCafe->id => 3],
        ]);

        $this->assertDatabaseHas('purchase_requests', ['id' => $request->id, 'status' => PurchaseRequest::STATUS_PARTIAL]);

        // Açúcar (recebido = 0) pode ser removido mesmo com a solicitação parcial.
        $this->actingAs($this->admin)
            ->delete(route('solicitacoes.destroyItem', [$request, $itemSugar]))
            ->assertRedirect(route('solicitacoes.show', $request))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('purchase_request_items', ['id' => $itemSugar->id]);
        $this->assertDatabaseHas('purchase_request_items', ['id' => $itemCafe->id, 'received_quantity' => 3]);
        $this->assertDatabaseHas('purchase_requests', ['id' => $request->id, 'status' => PurchaseRequest::STATUS_PARTIAL]);

        // Com estoque baixo, o produto removido volta à lista de compra.
        $this->actingAs($this->admin)->get(route('lista-compra.index'))
            ->assertOk()
            ->assertSee('Açúcar Refinado');
    }

    public function test_destroy_partial_received_item_is_rejected(): void
    {
        $cafe = Product::factory()->create(['name' => 'Café Torrado', 'stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);

        $request = PurchaseRequest::create(['user_id' => $this->admin->id, 'status' => PurchaseRequest::STATUS_PENDING]);
        $itemCafe = $request->items()->create(['product_id' => $cafe->id, 'quantity' => 10]);

        $this->actingAs($this->admin)->post(route('solicitacoes.deliver', $request), [
            'received' => [$itemCafe->id => 3],
        ]);

        $this->actingAs($this->admin)
            ->delete(route('solicitacoes.destroyItem', [$request, $itemCafe]))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('purchase_request_items', ['id' => $itemCafe->id, 'received_quantity' => 3]);
        $this->assertDatabaseHas('purchase_requests', ['id' => $request->id, 'status' => PurchaseRequest::STATUS_PARTIAL]);
    }

    public function test_receive_modal_shows_remove_only_for_items_without_receipt(): void
    {
        $cafe = Product::factory()->create(['name' => 'Café Torrado', 'stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);
        $sugar = Product::factory()->create(['name' => 'Açúcar Refinado', 'stock' => 1, 'min_stock' => 5, 'max_stock' => 20]);

        $request = PurchaseRequest::create(['user_id' => $this->admin->id, 'status' => PurchaseRequest::STATUS_PENDING]);
        $itemCafe = $request->items()->create(['product_id' => $cafe->id, 'quantity' => 10]);
        $itemSugar = $request->items()->create(['product_id' => $sugar->id, 'quantity' => 8]);

        $this->actingAs($this->admin)->post(route('solicitacoes.deliver', $request), [
            'received' => [$itemCafe->id => 3],
        ]);

        $this->actingAs($this->admin)->get(route('solicitacoes.show', $request))
            ->assertOk()
            ->assertSee('receive-remove-'.$itemSugar->id, false)
            ->assertDontSee('receive-remove-'.$itemCafe->id, false);
    }

    public function test_destroy_item_requires_delete_permission(): void
    {
        $product = Product::factory()->create(['stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);

        $request = PurchaseRequest::create(['user_id' => $this->admin->id, 'status' => PurchaseRequest::STATUS_PENDING]);
        $item = $request->items()->create(['product_id' => $product->id, 'quantity' => 18]);

        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)
            ->delete(route('solicitacoes.destroyItem', [$request, $item]))
            ->assertForbidden();

        $this->assertDatabaseCount('purchase_request_items', 1);
    }

    public function test_show_renders_remove_button_only_on_pending_request(): void
    {
        $product = Product::factory()->create(['stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);

        $request = PurchaseRequest::create(['user_id' => $this->admin->id, 'status' => PurchaseRequest::STATUS_PENDING]);
        $request->items()->create(['product_id' => $product->id, 'quantity' => 18]);

        $this->actingAs($this->admin)->get(route('solicitacoes.show', $request))
            ->assertOk()
            ->assertSee('Remover')
            ->assertSee(route('solicitacoes.destroyItem', [$request, $request->items()->first()]), false);

        $this->actingAs($this->admin)->post(route('solicitacoes.deliver', $request), [
            'received' => [$request->items()->first()->id => 18],
        ]);

        $this->actingAs($this->admin)->get(route('solicitacoes.show', $request))
            ->assertOk()
            ->assertDontSee(route('solicitacoes.destroyItem', [$request, $request->items()->first()]), false);
    }

    public function test_partial_receive_with_nothing_checked_is_rejected(): void
    {
        $product = Product::factory()->create(['stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);

        $request = PurchaseRequest::create(['user_id' => $this->admin->id, 'status' => PurchaseRequest::STATUS_PENDING]);
        $item = $request->items()->create(['product_id' => $product->id, 'quantity' => 18]);

        $this->actingAs($this->admin)->from(route('solicitacoes.show', $request))
            ->post(route('solicitacoes.deliver', $request), [
                'received' => [$item->id => 0],
            ])
            ->assertRedirect(route('solicitacoes.show', $request))
            ->assertSessionHasErrors('received');

        $this->assertDatabaseHas('purchase_requests', ['id' => $request->id, 'status' => PurchaseRequest::STATUS_PENDING]);
        $this->assertDatabaseHas('purchase_request_items', ['id' => $item->id, 'received_quantity' => 0]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 2]);
        $this->assertDatabaseCount('movements', 0);
    }

    public function test_receive_modal_renders_selection_checkboxes_and_wider_panel(): void
    {
        $productA = Product::factory()->create(['stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);
        $productB = Product::factory()->create(['stock' => 1, 'min_stock' => 5, 'max_stock' => 20]);

        $request = PurchaseRequest::create(['user_id' => $this->admin->id, 'status' => PurchaseRequest::STATUS_PENDING]);
        $itemA = $request->items()->create(['product_id' => $productA->id, 'quantity' => 18]);
        $itemB = $request->items()->create(['product_id' => $productB->id, 'quantity' => 19]);

        $this->actingAs($this->admin)->get(route('solicitacoes.show', $request))
            ->assertOk()
            // Modal mais largo em telas grandes (mesmo padrão dos demais modais).
            ->assertSee('max-w-lg', false)
            ->assertSee('lg:max-w-3xl', false)
            ->assertSee('xl:max-w-5xl', false)
            // Checkbox geral + um checkbox por item (marcados por padrão).
            ->assertSee('data-receive-check-all', false)
            ->assertSee('data-receive-check data-item="'.$itemA->id.'"', false)
            ->assertSee('data-receive-check data-item="'.$itemB->id.'"', false)
            ->assertSee('Marque os itens', false)
            ->assertSee('name="received['.$itemA->id.']"', false)
            ->assertSee('data-receive-submit', false);
    }

    public function test_pages_render_with_modal_and_tabs(): void
    {
        $product = Product::factory()->create(['stock' => 2, 'min_stock' => 5, 'max_stock' => 20]);
        Product::factory()->create(['stock' => 1, 'min_stock' => 5, 'max_stock' => 20]);

        $request = PurchaseRequest::create(['user_id' => $this->admin->id, 'status' => PurchaseRequest::STATUS_PENDING]);
        $item = $request->items()->create(['product_id' => $product->id, 'quantity' => 18]);

        $this->actingAs($this->admin)->get(route('solicitacoes.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('solicitacoes.show', $request))->assertOk();
        $this->actingAs($this->admin)->get(route('lista-compra.index'))
            ->assertOk()
            ->assertSee('Gerar Solicitação de Compra')
            ->assertSee('quantities[', false)
            ->assertDontSee("confirm('Gerar solicitação");

        $this->actingAs($this->admin)->post(route('solicitacoes.deliver', $request), [
            'received' => [$item->id => 5],
        ]);

        $this->actingAs($this->admin)->get(route('solicitacoes.show', $request))
            ->assertOk()
            ->assertSee('Parcial')
            ->assertSee('Faltantes');

        $this->actingAs($this->admin)->get(route('solicitacoes.show', [$request, 'tab' => 'faltantes']))
            ->assertOk()
            ->assertSee('Faltantes')
            ->assertDontSee('Receber Restante e Finalizar');
    }
}
