<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductResource;
use App\Models\Product;

class ProductController extends Controller
{
    public function showBySku(string $sku): ProductResource
    {
        $product = Product::where('sku', $sku)->firstOrFail();

        return ProductResource::make($product);
    }
}
