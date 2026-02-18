<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Order extends Model
{
    /** @use HasFactory<\Database\Factories\OrderFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'customer_id',
        'street_address',
        'neighborhood',
        'postal_code',
        'location_reference',
        'status',
        'total',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'total' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function restoreStock(): void
    {
        Log::info('Initiating stock restoration for cancelled order', [
            'order_id' => $this->id,
        ]);
        DB::transaction(function (): void {
            Log::info('Restoring stock for cancelled order', [
                'order_id' => $this->id,
                'total_items' => $this->items()->count(),
            ]);

            $this->items()->with('product')->get()->each(function (OrderItem $item): void {
                $beforeStock = $item->product->stock;
                $item->product->addStock($item->quantity);
                $afterStock = $item->product->stock;

                Log::info('Stock restored', [
                    'order_id' => $this->id,
                    'product_id' => $item->product_id,
                    'product_name' => $item->product->name,
                    'quantity_restored' => $item->quantity,
                    'stock_before' => $beforeStock,
                    'stock_after' => $afterStock,
                ]);
            });
        });
    }
}
