<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'pendiente' => Tab::make('Pendiente')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', [
                    OrderStatus::Pending->value,
                    OrderStatus::Confirmed->value,
                    OrderStatus::Shipped->value,
                ]))
                ->badge(Order::query()->whereIn('status', [
                    OrderStatus::Pending->value,
                    OrderStatus::Confirmed->value,
                    OrderStatus::Shipped->value,
                ])->count())
                ->badgeColor('warning'),

            'entregada' => Tab::make('Entregada')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', OrderStatus::Delivered->value))
                ->badge(Order::query()->where('status', OrderStatus::Delivered->value)->count())
                ->badgeColor('success'),

            'cancelada' => Tab::make('Cancelada')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', OrderStatus::Cancelled->value))
                ->badge(Order::query()->where('status', OrderStatus::Cancelled->value)->count())
                ->badgeColor('danger'),
        ];
    }

    public function getDefaultActiveTab(): string
    {
        return 'pendiente';
    }
}
