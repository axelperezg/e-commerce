<?php

namespace App\Models;

use App\Exceptions\InsufficientStockException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Product extends Model implements HasMedia
{
    /** @use HasFactory<\Database\Factories\ProductFactory> */
    use HasFactory;

    use InteractsWithMedia;

    protected $fillable = [
        'name',
        'description',
        'price',
        'sku',
        'stock',
        'whatsapp_product_id',
        'last_synced_at',
        'sync_status',
        'sync_error_message',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock' => 'integer',
            'last_synced_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('products')
            ->useDisk('public')
            ->singleFile();
    }

    public function getStock(): int
    {
        return (int) $this->stock;
    }

    public function addStock(int $quantity): self
    {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Quantity must be greater than zero.');
        }

        $this->increment('stock', $quantity);

        return $this->refresh();
    }

    /**
     * @throws InsufficientStockException
     */
    public function reduceStock(int $quantity): self
    {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Quantity must be greater than zero.');
        }

        if (! $this->hasStock($quantity)) {
            throw new InsufficientStockException(
                currentStock: $this->getStock(),
                requestedQuantity: $quantity,
            );
        }

        $this->decrement('stock', $quantity);

        return $this->refresh();
    }

    public function inStock(): bool
    {
        return $this->getStock() > 0;
    }

    public function hasStock(int $quantity): bool
    {
        if ($quantity <= 0) {
            return false;
        }

        return $this->getStock() >= $quantity;
    }
}
