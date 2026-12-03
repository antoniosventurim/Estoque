<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\PurchaseListItem;
use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardOrderBadgeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_admin' => true]);
    }

    public function test_low_stock_item_shows_ordered_badge_when_in_open_request(): void
    {
        $product = Product::factory()->create(['name' => 'Coca-Cola 2L', 'stock' => 1, 'min_stock' => 5]);

        $request = PurchaseRequest::create([
            'user_id' => $this->admin->id,
            'status' => PurchaseRequest::STATUS_PENDING,
        ]);
        $request->items()->create(['product_id' => $product->id, 'quantity' => 10]);

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pedido realizado')
            ->assertDontSee('Não pedido');
    }

    public function test_low_stock_item_shows_listed_badge_without_request(): void
    {
        Product::factory()->create(['name' => 'Arroz 5kg', 'stock' => 1, 'min_stock' => 5]);

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Na lista de compra')
            ->assertDontSee('Pedido realizado');
    }

    public function test_delivered_request_does_not_show_ordered_badge(): void
    {
        $product = Product::factory()->create(['name' => 'Feijão', 'stock' => 1, 'min_stock' => 5]);

        $request = PurchaseRequest::create([
            'user_id' => $this->admin->id,
            'status' => PurchaseRequest::STATUS_DELIVERED,
        ]);
        $request->items()->create([
            'product_id' => $product->id,
            'quantity' => 10,
            'received_quantity' => 10,
        ]);

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Pedido realizado');
    }

    public function test_near_min_item_shows_none_badge_when_not_listed(): void
    {
        // Acima do mínimo (não entra na lista automática), sem item manual.
        Product::factory()->create(['name' => 'Sabão em Pó', 'stock' => 12, 'min_stock' => 10, 'max_stock' => 50]);

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Não pedido')
            ->assertDontSee('Pedido realizado');
    }

    public function test_near_min_item_shows_listed_badge_when_in_purchase_list(): void
    {
        $product = Product::factory()->create(['name' => 'Detergente', 'stock' => 12, 'min_stock' => 10, 'max_stock' => 50]);

        PurchaseListItem::create([
            'product_id' => $product->id,
            'quantity' => 5,
            'user_id' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Na lista de compra')
            ->assertDontSee('Não pedido');
    }

    public function test_partial_request_still_shows_ordered_badge(): void
    {
        $product = Product::factory()->create(['name' => 'Óleo de Soja', 'stock' => 1, 'min_stock' => 5]);

        $request = PurchaseRequest::create([
            'user_id' => $this->admin->id,
            'status' => PurchaseRequest::STATUS_PARTIAL,
        ]);
        $request->items()->create([
            'product_id' => $product->id,
            'quantity' => 10,
            'received_quantity' => 4,
        ]);

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pedido realizado');
    }
}
