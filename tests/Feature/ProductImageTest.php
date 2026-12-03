<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Movement;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_product_with_image(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['is_admin' => true]);
        $category = Category::create(['name' => 'Imagens']);
        $barcode = 'IMG-'.uniqid();

        $this->actingAs($user)->post('/admin/produtos', [
            'name' => 'Produto Imagem Teste',
            'barcode' => $barcode,
            'category_id' => $category->id,
            'stock' => 5,
            'min_stock' => 1,
            'unit' => 'un',
            'image' => UploadedFile::fake()->image('foto.png', 10, 10),
        ])->assertRedirect();

        $product = Product::where('barcode', $barcode)->first();
        $this->assertNotNull($product, 'produto deve ser criado');
        $this->assertNotNull($product->image, 'imagem deve ser salva');
        Storage::disk('public')->assertExists($product->image);
    }

    public function test_saida_preview_shows_image(): void
    {
        $user = User::factory()->create(['is_admin' => true]);
        $product = Product::factory()->create(['image' => 'produtos/foto.png']);

        $this->actingAs($user)
            ->get('/admin/saida?barcode='.$product->barcode)
            ->assertOk()
            ->assertSee('storage/'.$product->image);
    }

    public function test_saida_search_options_include_product_image(): void
    {
        $user = User::factory()->create(['is_admin' => true]);
        Product::factory()->create(['name' => 'Com Imagem', 'image' => 'produtos/com-imagem.png']);
        Product::factory()->create(['name' => 'Sem Imagem', 'image' => null]);

        $this->actingAs($user)
            ->get(route('saida'))
            ->assertOk()
            ->assertSee('data-image="http://localhost/storage/produtos/com-imagem.png"', false)
            ->assertSee('data-image=""', false)
            ->assertSee('src="http://localhost/storage/produtos/com-imagem.png"', false);
    }

    public function test_saida_search_json_includes_product_image(): void
    {
        $user = User::factory()->create(['is_admin' => true]);
        Product::factory()->create(['name' => 'Cadeira Ergonômica', 'image' => 'produtos/cadeira.png']);

        $this->actingAs($user)->get(route('saida.search', ['q' => 'Ergonômica']))
            ->assertOk()
            ->assertJsonFragment(['image' => asset('storage/produtos/cadeira.png')]);
    }

    public function test_saida_image_zoom_triggers_are_rendered(): void
    {
        $user = User::factory()->create(['is_admin' => true]);
        Product::factory()->create(['name' => 'Produto Zoom', 'image' => 'produtos/zoom.png']);

        $this->actingAs($user)
            ->get(route('saida'))
            ->assertOk()
            ->assertSee('id="saida-product-img-btn"', false)
            ->assertSee('aria-label="Ampliar imagem"', false)
            ->assertSee('data-image-zoom', false)
            ->assertSee('data-src="http://localhost/storage/produtos/zoom.png"', false)
            ->assertSee('cursor-zoom-in', false);
    }

    public function test_inventario_selected_product_image_is_zoomable(): void
    {
        $user = User::factory()->create(['is_admin' => true]);
        $product = Product::factory()->create(['image' => 'produtos/inv.png']);

        $this->actingAs($user)
            ->get(route('inventario', ['product_id' => $product->id]))
            ->assertOk()
            ->assertSee('data-image-zoom', false)
            ->assertSee('data-src="http://localhost/storage/produtos/inv.png"', false)
            ->assertSee('aria-label="Ampliar imagem"', false);
    }

    public function test_movimentacoes_product_thumbnail_is_zoomable(): void
    {
        $user = User::factory()->create(['is_admin' => true]);
        $product = Product::factory()->create(['image' => 'produtos/mov.png']);
        Movement::create([
            'product_id' => $product->id,
            'type' => Movement::TYPE_OUT,
            'quantity' => 1,
            'stock_before' => 10,
            'stock_after' => 9,
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->get(route('movimentacoes'))
            ->assertOk()
            ->assertSee('data-image-zoom', false)
            ->assertSee('data-src="http://localhost/storage/produtos/mov.png"', false);
    }
}
