<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use Filament\Resources\Pages\CreateRecord;

class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $total = collect($data['items'] ?? [])->sum('subtotal');
        $data['total'] = $total;
        $data['status'] = OrderStatus::Pending->value;

        return $data;
    }
}
