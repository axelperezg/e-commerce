<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function store(StoreOrderRequest $request): OrderResource|JsonResponse
    {
        $validated = $request->validated();

        $skus = array_column($validated['items'], 'sku');
        $products = Product::query()->whereIn('sku', $skus)->get()->keyBy('sku');

        $stockErrors = [];

        foreach ($validated['items'] as $index => $item) {
            $product = $products->get($item['sku']);

            if ($product && ! $product->hasStock($item['quantity'])) {
                $stockErrors["items.{$index}.quantity"] = [
                    "El producto '{$item['sku']}' solo tiene {$product->getStock()} unidades disponibles, se solicitaron {$item['quantity']}.",
                ];
            }
        }

        if (! empty($stockErrors)) {
            return response()->json([
                'message' => 'Stock insuficiente para uno o más productos.',
                'errors' => $stockErrors,
            ], 422);
        }

        $order = DB::transaction(function () use ($validated, $products): Order {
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
                $product = $products->get($item['sku']);
                $product->reduceStock($item['quantity']);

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
