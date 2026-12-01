<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CostCenter;
use App\Models\Employee;
use App\Models\Movement;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductBatchTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Category $foodCategory;

    private Category $toolCategory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['is_admin' => true]);
        $this->foodCategory = Category::create(['name' => 'Alimentos', 'requires_expiration' => true]);
        $this->toolCategory = Category::create(['name' => 'Ferramentas', 'requires_expiration' => false]);
    }

    public function test_store_batch_increases_stock_and_creates_batch_and_movement(): void
    {
        $product = Product::factory()->create([
            'stock' => 5,
            'category_id' => $this->foodCategory->id,
        ]);

        $this->actingAs($this->admin)->post(route('produtos.storeBatch', $product), [
            'quantity' => 12,
            'expiration_date' => '2027-05-10',
        ])->assertRedirect(route('produtos.show', $product));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 17]);

        $batch = ProductBatch::where('product_id', $product->id)->first();
        $this->assertNotNull($batch);
        $this->assertSame(12, (int) $batch->quantity);
        $this->assertSame(12, (int) $batch->remaining);
        $this->assertSame('2027-05-10', $batch->expiration_date->toDateString());

        $movement = Movement::where('product_id', $product->id)->where('type', 'in')->first();
        $this->assertNotNull($movement);
        $this->assertSame(12, (int) $movement->quantity);
        $this->assertSame('2027-05-10', $movement->expiration_date->toDateString());
    }

    public function test_store_batch_requires_quantity_and_expiration_date(): void
    {
        $product = Product::factory()->create([
            'stock' => 5,
            'category_id' => $this->foodCategory->id,
        ]);

        $this->actingAs($this->admin)->from(route('produtos.show', $product))
            ->post(route('produtos.storeBatch', $product), [])
            ->assertRedirect(route('produtos.show', $product))
            ->assertSessionHasErrors(['quantity', 'expiration_date']);

        $this->assertDatabaseCount('product_batches', 0);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 5]);
    }

    public function test_product_show_shows_add_batch_button_only_for_food_category(): void
    {
        $food = Product::factory()->create(['category_id' => $this->foodCategory->id]);
        $tool = Product::factory()->create(['category_id' => $this->toolCategory->id]);

        $this->actingAs($this->admin)
            ->get(route('produtos.show', $food))
            ->assertOk()
            ->assertSee('Adicionar lote')
            ->assertSee('Lotes');

        $this->actingAs($this->admin)
            ->get(route('produtos.show', $tool))
            ->assertOk()
            ->assertDontSee('Adicionar lote');
    }

    public function test_product_index_hides_expiration_badge(): void
    {
        Product::factory()->create([
            'category_id' => $this->foodCategory->id,
            'expiration_date' => now()->addDays(20)->toDateString(),
        ]);

        $this->actingAs($this->admin)
            ->get(route('produtos.index'))
            ->assertOk()
            ->assertDontSee('Val. ');
    }

    public function test_saida_consumes_nearest_expiry_batch_first(): void
    {
        $product = Product::factory()->create([
            'stock' => 30,
            'category_id' => $this->foodCategory->id,
        ]);

        ProductBatch::create([
            'product_id' => $product->id,
            'quantity' => 10,
            'remaining' => 10,
            'expiration_date' => now()->addDays(60)->toDateString(),
            'received_at' => now(),
        ]);
        ProductBatch::create([
            'product_id' => $product->id,
            'quantity' => 10,
            'remaining' => 10,
            'expiration_date' => now()->addDays(10)->toDateString(),
            'received_at' => now(),
        ]);

        $employee = Employee::create(['name' => 'Funcionário Teste']);
        $costCenter = CostCenter::create(['name' => 'Medicina', 'type' => 'curso']);

        $this->actingAs($this->admin)->post('/admin/saida', [
            'barcode' => $product->barcode,
            'quantity' => 12,
            'cost_center_id' => $costCenter->id,
            'employee_id' => $employee->id,
        ])->assertRedirect(route('saida'));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 18]);

        $batches = ProductBatch::where('product_id', $product->id)
            ->orderBy('expiration_date')
            ->get();

        // Lote mais próximo (10 dias) zerou; o de 60 dias perdeu apenas 2.
        $this->assertSame(0, (int) $batches[0]->remaining);
        $this->assertSame(8, (int) $batches[1]->remaining);
    }

    public function test_entrada_with_expiration_creates_batch(): void
    {
        $product = Product::factory()->create([
            'stock' => 5,
            'category_id' => $this->foodCategory->id,
        ]);

        $this->actingAs($this->admin)->post(route('entrada.register'), [
            'barcode' => $product->barcode,
            'quantity' => 20,
            'expiration_date' => now()->addDays(90)->toDateString(),
        ])->assertRedirect(route('entrada'));

        $batch = ProductBatch::where('product_id', $product->id)->first();
        $this->assertNotNull($batch);
        $this->assertSame(20, (int) $batch->quantity);
        $this->assertSame(20, (int) $batch->remaining);
        $this->assertSame(now()->addDays(90)->toDateString(), $batch->expiration_date->toDateString());
    }

    public function test_deliver_requires_expiration_for_food_category(): void
    {
        $product = Product::factory()->create([
            'stock' => 2,
            'min_stock' => 5,
            'max_stock' => 20,
            'category_id' => $this->foodCategory->id,
        ]);

        $request = PurchaseRequest::create([
            'user_id' => $this->admin->id,
            'status' => PurchaseRequest::STATUS_PENDING,
        ]);
        $item = $request->items()->create(['product_id' => $product->id, 'quantity' => 18]);

        $this->actingAs($this->admin)->from(route('solicitacoes.show', $request))
            ->post(route('solicitacoes.deliver', $request))
            ->assertRedirect(route('solicitacoes.show', $request))
            ->assertSessionHasErrors("expiration_dates.{$item->id}");

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 2]);
        $this->assertDatabaseCount('product_batches', 0);
    }

    public function test_deliver_with_expiration_creates_batch_and_movement_date(): void
    {
        $product = Product::factory()->create([
            'stock' => 2,
            'min_stock' => 5,
            'max_stock' => 20,
            'category_id' => $this->foodCategory->id,
        ]);

        $request = PurchaseRequest::create([
            'user_id' => $this->admin->id,
            'status' => PurchaseRequest::STATUS_PENDING,
        ]);
        $item = $request->items()->create(['product_id' => $product->id, 'quantity' => 18]);
        $expiration = now()->addDays(45)->toDateString();

        $this->actingAs($this->admin)->post(route('solicitacoes.deliver', $request), [
            'expiration_dates' => [$item->id => $expiration],
        ])->assertRedirect(route('solicitacoes.index'));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 20]);

        $batch = ProductBatch::where('product_id', $product->id)->first();
        $this->assertNotNull($batch);
        $this->assertSame(18, (int) $batch->quantity);
        $this->assertSame(18, (int) $batch->remaining);
        $this->assertSame($expiration, $batch->expiration_date->toDateString());

        $movement = Movement::where('product_id', $product->id)->where('type', 'in')->first();
        $this->assertNotNull($movement);
        $this->assertSame(18, (int) $movement->quantity);
        $this->assertSame($expiration, $movement->expiration_date->toDateString());
    }

    public function test_deliver_without_expiration_still_works_for_normal_category(): void
    {
        $product = Product::factory()->create([
            'stock' => 2,
            'min_stock' => 5,
            'max_stock' => 20,
            'category_id' => $this->toolCategory->id,
        ]);

        $request = PurchaseRequest::create([
            'user_id' => $this->admin->id,
            'status' => PurchaseRequest::STATUS_PENDING,
        ]);
        $request->items()->create(['product_id' => $product->id, 'quantity' => 18]);

        $this->actingAs($this->admin)->post(route('solicitacoes.deliver', $request))
            ->assertRedirect(route('solicitacoes.index'));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 20]);
        $this->assertDatabaseCount('product_batches', 0);
    }

    public function test_partial_receive_skips_expiration_for_zero_quantity(): void
    {
        $productA = Product::factory()->create([
            'stock' => 2,
            'min_stock' => 5,
            'max_stock' => 20,
            'category_id' => $this->foodCategory->id,
        ]);
        $productB = Product::factory()->create([
            'stock' => 1,
            'min_stock' => 5,
            'max_stock' => 20,
            'category_id' => $this->foodCategory->id,
        ]);

        $request = PurchaseRequest::create([
            'user_id' => $this->admin->id,
            'status' => PurchaseRequest::STATUS_PENDING,
        ]);
        $itemA = $request->items()->create(['product_id' => $productA->id, 'quantity' => 18]);
        $itemB = $request->items()->create(['product_id' => $productB->id, 'quantity' => 19]);
        $expiration = now()->addDays(30)->toDateString();

        // ItemB zerado: validade não é exigida para ele.
        $this->actingAs($this->admin)->post(route('solicitacoes.deliver', $request), [
            'received' => [$itemA->id => 18, $itemB->id => 0],
            'expiration_dates' => [$itemA->id => $expiration],
        ])->assertRedirect(route('solicitacoes.show', $request));

        $batches = ProductBatch::where('product_id', $productA->id)->get();
        $this->assertCount(1, $batches);
        $this->assertSame(18, (int) $batches[0]->quantity);
        $this->assertSame($expiration, $batches[0]->expiration_date->toDateString());
        $this->assertDatabaseCount('product_batches', 1);
        $this->assertDatabaseHas('purchase_requests', [
            'id' => $request->id,
            'status' => PurchaseRequest::STATUS_PARTIAL,
        ]);
    }
}
