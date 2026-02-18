<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Jobs\SyncProductToWhatsApp;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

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
        DB::transaction(function (): void {
            $this->items()->with('product')->get()->each(function (OrderItem $item): void {
                $item->product->addStock($item->quantity);

                if ($item->product->whatsapp_product_id) {
                    SyncProductToWhatsApp::dispatch($item->product, isUpdate: true)
                        ->delay(now()->addSeconds(3));
                }
            });
        });
    }
}
