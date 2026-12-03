<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardProductLimitTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_admin' => true]);
    }

    public function test_low_stock_table_shows_show_all_button_when_more_than_10_products(): void
    {
        foreach (range(1, 12) as $i) {
            Product::factory()->create(['name' => "Baixo {$i}", 'stock' => 0, 'min_stock' => 5]);
        }

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Exibir todos (12)')
            ->assertSee('data-extra', false);
    }

    public function test_show_all_button_hidden_with_10_or_fewer_products(): void
    {
        foreach (range(1, 10) as $i) {
            Product::factory()->create(['name' => "Baixo {$i}", 'stock' => 0, 'min_stock' => 5]);
        }

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Exibir todos');
    }

    public function test_only_rows_beyond_ten_are_marked_as_extra(): void
    {
        foreach (range(1, 11) as $i) {
            Product::factory()->create(['name' => "Extra {$i}", 'stock' => 0, 'min_stock' => 5]);
        }

        $html = $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Exibir todos (11)')
            ->getContent();

        // Apenas a 11ª linha deve ser extra/oculta; as 10 primeiras ficam visíveis.
        $this->assertSame(1, substr_count($html, 'hidden" data-extra'), 'deve haver exatamente 1 linha extra');
        $this->assertStringContainsString('hidden" data-extra', $html);
    }

    public function test_stats_keep_full_counts_when_table_is_limited(): void
    {
        foreach (range(1, 12) as $i) {
            Product::factory()->create(['name' => "Contagem {$i}", 'stock' => 0, 'min_stock' => 5]);
        }

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Total de Itens: 12')
            ->assertSee('>12<', false);
    }
}
