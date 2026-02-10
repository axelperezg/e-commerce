<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function store(StoreOrderRequest $request): OrderResource
    {
        $validated = $request->validated();

        $order = DB::transaction(function () use ($validated): Order {
            $customer = Customer::updateOrCreate(
                ['phone_number' => $validated['customer']['phone_number']],
                ['name' => $validated['customer']['name']],
            );

            $order = $customer->orders()->create([
                'street_address' => $validated['street_address'],
                'neighborhood' => $validated['neighborhood'],
                'postal_code' => $validated['postal_code'],
                'location_reference' => $validated['location_reference'] ?? null,
            ]);

            $total = 0;

            foreach ($validated['items'] as $item) {
                $product = Product::where('sku', $item['sku'])->firstOrFail();
                $unitPrice = $product->price;
                $subtotal = round($unitPrice * $item['quantity'], 2);

                $order->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ]);

                $total += $subtotal;
            }

            $order->update(['total' => $total]);

            return $order;
        });

        $order->load(['customer', 'items.product']);

        return new OrderResource($order);
    }
}
