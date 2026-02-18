<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('confirm')
                ->label(OrderStatus::Confirmed->transitionLabel())
                ->icon(Heroicon::OutlinedCheck)
                ->color('info')
                ->requiresConfirmation()
                ->visible(fn (): bool => in_array(OrderStatus::Confirmed, $this->getRecord()->status->transitions()))
                ->action(function (): void {
                    $this->getRecord()->update(['status' => OrderStatus::Confirmed]);
                    Notification::make()->title('Orden confirmada')->success()->send();
                    $this->redirect(static::getResource()::getUrl('edit', ['record' => $this->getRecord()]));
                }),
            Action::make('ship')
                ->label(OrderStatus::Shipped->transitionLabel())
                ->icon(Heroicon::OutlinedTruck)
                ->color('primary')
                ->requiresConfirmation()
                ->visible(fn (): bool => in_array(OrderStatus::Shipped, $this->getRecord()->status->transitions()))
                ->action(function (): void {
                    $this->getRecord()->update(['status' => OrderStatus::Shipped]);
                    Notification::make()->title('Orden enviada')->success()->send();
                    $this->redirect(static::getResource()::getUrl('edit', ['record' => $this->getRecord()]));
                }),
            Action::make('deliver')
                ->label(OrderStatus::Delivered->transitionLabel())
                ->icon(Heroicon::OutlinedCheckBadge)
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (): bool => in_array(OrderStatus::Delivered, $this->getRecord()->status->transitions()))
                ->action(function (): void {
                    $this->getRecord()->update(['status' => OrderStatus::Delivered]);
                    Notification::make()->title('Orden entregada')->success()->send();
                    $this->redirect(static::getResource()::getUrl('edit', ['record' => $this->getRecord()]));
                }),
            Action::make('cancel')
                ->label(OrderStatus::Cancelled->transitionLabel())
                ->icon(Heroicon::OutlinedXMark)
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn (): bool => in_array(OrderStatus::Cancelled, $this->getRecord()->status->transitions()))
                ->action(function (): void {
                    $this->getRecord()->restoreStock();
                    $this->getRecord()->update(['status' => OrderStatus::Cancelled]);
                    Notification::make()->title('Orden cancelada')->success()->send();
                    $this->redirect(static::getResource()::getUrl('edit', ['record' => $this->getRecord()]));
                }),
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $total = collect($data['items'] ?? [])->sum('subtotal');
        $data['total'] = $total;

        return $data;
    }
}
