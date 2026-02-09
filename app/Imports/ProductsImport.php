<?php

namespace App\Imports;

use App\Jobs\ProcessProductImage;
use App\Models\Product;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Validators\Failure;

class ProductsImport implements ShouldQueue, SkipsOnFailure, ToModel, WithChunkReading, WithHeadingRow, WithValidation
{
    /**
     * Map an Excel row to a Product model.
     *
     * @param  array<string, mixed>  $row
     */
    public function model(array $row): ?Product
    {
        $product = Product::updateOrCreate(
            ['sku' => $row['item_number']],
            [
                'name' => $row['name'],
                'description' => $row['description'] ?? null,
                'price' => (float) $row['precio_venta'],
                'stock' => (int) ($row['quantity'] ?? 0),
            ]
        );

        if (! empty($row['picture'])) {
            ProcessProductImage::dispatch($product, $row['picture']);
        }

        return null;
    }

    /**
     * Validation rules for each row.
     *
     * @return array<string, string|array<int, string>>
     */
    public function rules(): array
    {
        return [
            'item_number' => ['required', 'string'],
            'precio_venta' => ['required', 'numeric', 'min:0'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'quantity' => ['nullable', 'integer', 'min:0'],
            'picture' => ['nullable', 'string'],
        ];
    }

    /**
     * Custom validation messages.
     *
     * @return array<string, string>
     */
    public function customValidationMessages(): array
    {
        return [
            'item_number.required' => 'The item number (SKU) is required.',
            'precio_venta.required' => 'The price (Precio venta) is required.',
            'precio_venta.numeric' => 'The price must be a valid number.',
            'precio_venta.min' => 'The price must be at least 0.',
            'name.required' => 'The product name is required.',
            'name.max' => 'The product name must not exceed 255 characters.',
            'quantity.integer' => 'The quantity must be a whole number.',
            'quantity.min' => 'The quantity must be at least 0.',
        ];
    }

    public function chunkSize(): int
    {
        return 100;
    }

    /**
     * Handle a failed row validation.
     *
     * @param  Failure[]  $failures
     */
    public function onFailure(Failure ...$failures): void
    {
        foreach ($failures as $failure) {
            Log::warning('Product import row validation failed', [
                'row' => $failure->row(),
                'attribute' => $failure->attribute(),
                'errors' => $failure->errors(),
                'values' => $failure->values(),
            ]);
        }
    }
}
