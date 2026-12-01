<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    protected $fillable = [
        'name',
        'barcode',
        'image',
        'category_id',
        'stock',
        'min_stock',
        'max_stock',
        'note',
        'unit',
        'is_active',
        'expiration_date',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'expiration_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Product $product) {
            if (! $product->forceDeleting && $product->barcode !== null) {
                $product->barcode = null;
                $product->saveQuietly();
            }
        });

        static::restoring(function (Product $product) {
            $exists = static::query()
                ->where('barcode', $product->barcode)
                ->where('id', '!=', $product->id)
                ->exists();

            if ($product->barcode === null || $exists) {
                $product->barcode = static::generateUniqueBarcode();
            }
        });
    }

    public static function generateUniqueBarcode(): string
    {
        do {
            $code = str_pad((string) mt_rand(1, 999999999999), 12, '0', STR_PAD_LEFT);
            $barcode = $code.static::ean13CheckDigit($code);
        } while (static::query()->where('barcode', $barcode)->exists());

        return $barcode;
    }

    protected static function ean13CheckDigit(string $code): string
    {
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int) $code[$i] * ($i % 2 === 0 ? 1 : 3);
        }

        $remainder = $sum % 10;

        return $remainder === 0 ? '0' : (string) (10 - $remainder);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function unitModel(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit', 'abbreviation');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(Movement::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(ProductBatch::class)->orderBy('expiration_date')->orderBy('id');
    }

    public function stockStatus(): string
    {
        if ($this->stock <= 0) {
            return 'critical';
        }

        if ($this->min_stock > 0 && $this->stock <= $this->min_stock) {
            return 'low';
        }

        $margin = (int) Setting::get('alerta_estoque_acima_minimo', 30);

        if ($this->min_stock > 0 && $this->stock <= ceil($this->min_stock * (1 + $margin / 100))) {
            return 'warning';
        }

        return 'ok';
    }

    public function getQuantityToOrderAttribute(): int
    {
        if ($this->max_stock <= 0) {
            return 0;
        }

        return max(0, $this->max_stock - $this->stock);
    }
}
