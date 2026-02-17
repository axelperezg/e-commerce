<?php

namespace App\Filament\Resources\Orders;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Order;
use App\Models\Product;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static string|\UnitEnum|null $navigationGroup = 'Órdenes';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(3)
                    ->schema([
                        Select::make('customer_id')
                            ->label('Cliente')
                            ->relationship('customer', 'name')
                            ->searchable(['name', 'phone_number'])
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->required()
                                    ->maxLength(255),
                                TextInput::make('phone_number')
                                    ->required()
                                    ->unique()
                                    ->maxLength(255),
                            ])
                            ->required()
                            ->columnSpan(2),
                        TextInput::make('status')
                            ->label('Estado')
                            ->disabled()
                            ->dehydrated(false)
                            ->formatStateUsing(function (mixed $state): string {
                                if ($state instanceof OrderStatus) {
                                    return $state->label();
                                }

                                return (OrderStatus::tryFrom((string) $state) ?? OrderStatus::Pending)->label();
                            })
                            ->columnSpan(1),
                    ])
                    ->columnSpanFull(),

                Section::make('Dirección de entrega')
                    ->schema([
                        TextInput::make('street_address')
                            ->label('Calle y número')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('neighborhood')
                            ->label('Colonia')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('postal_code')
                            ->label('Código postal')
                            ->required()
                            ->maxLength(255),
                        Textarea::make('location_reference')
                            ->label('Referencia')
                            ->nullable()
                            ->rows(2),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Productos')
                    ->schema([
                        Repeater::make('items')
                            ->label('')
                            ->relationship()
                            ->schema([
                                Select::make('product_id')
                                    ->label('Producto')
                                    ->options(Product::query()->pluck('name', 'id'))
                                    ->searchable()
                                    ->required()
                                    ->reactive()
                                    ->columnSpan(3)
                                    ->afterStateUpdated(function (Get $get, Set $set): void {
                                        $product = Product::find($get('product_id'));
                                        if ($product) {
                                            $set('unit_price', $product->price);
                                            $quantity = (int) ($get('quantity') ?: 1);
                                            $set('subtotal', round($product->price * $quantity, 2));
                                        }
                                    }),
                                TextInput::make('quantity')
                                    ->label('Cantidad')
                                    ->integer()
                                    ->default(1)
                                    ->minValue(1)
                                    ->required()
                                    ->reactive()
                                    ->columnSpan(1)
                                    ->afterStateUpdated(function (Get $get, Set $set): void {
                                        $unitPrice = (float) ($get('unit_price') ?: 0);
                                        $quantity = (int) ($get('quantity') ?: 1);
                                        $set('subtotal', round($unitPrice * $quantity, 2));
                                    }),
                                TextInput::make('unit_price')
                                    ->label('Precio unit.')
                                    ->numeric()
                                    ->prefix('$')
                                    ->disabled()
                                    ->dehydrated()
                                    ->columnSpan(1),
                                TextInput::make('subtotal')
                                    ->numeric()
                                    ->prefix('$')
                                    ->disabled()
                                    ->dehydrated()
                                    ->columnSpan(1),
                            ])
                            ->columns(6)
                            ->defaultItems(1)
                            ->minItems(1)
                            ->required(),
                        TextInput::make('total')
                            ->numeric()
                            ->prefix('$')
                            ->disabled()
                            ->dehydrated()
                            ->default(0),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('# Orden')
                    ->sortable(),
                TextColumn::make('customer.name')
                    ->label('Cliente')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (OrderStatus $state): string => $state->label())
                    ->color(fn (OrderStatus $state): string => $state->color()),
                TextColumn::make('total')
                    ->money('MXN')
                    ->sortable(),
                TextColumn::make('items_count')
                    ->counts('items')
                    ->label('Productos'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([])
            ->recordActions([
                Action::make('confirm')
                    ->label(OrderStatus::Confirmed->transitionLabel())
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading('Confirmar orden')
                    ->modalDescription('¿Estás seguro de que deseas confirmar esta orden?')
                    ->modalSubmitActionLabel('Sí, confirmar')
                    ->visible(fn (Order $record): bool => in_array(OrderStatus::Confirmed, $record->status->transitions()))
                    ->action(function (Order $record): void {
                        $record->update(['status' => OrderStatus::Confirmed]);
                        Notification::make()->title('Orden confirmada')->success()->send();
                    }),
                Action::make('ship')
                    ->label(OrderStatus::Shipped->transitionLabel())
                    ->icon(Heroicon::OutlinedTruck)
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalHeading('Marcar como enviada')
                    ->modalDescription('¿Estás seguro de que deseas marcar esta orden como enviada?')
                    ->modalSubmitActionLabel('Sí, enviar')
                    ->visible(fn (Order $record): bool => in_array(OrderStatus::Shipped, $record->status->transitions()))
                    ->action(function (Order $record): void {
                        $record->update(['status' => OrderStatus::Shipped]);
                        Notification::make()->title('Orden enviada')->success()->send();
                    }),
                Action::make('deliver')
                    ->label(OrderStatus::Delivered->transitionLabel())
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Marcar como entregada')
                    ->modalDescription('¿Estás seguro de que deseas marcar esta orden como entregada?')
                    ->modalSubmitActionLabel('Sí, entregar')
                    ->visible(fn (Order $record): bool => in_array(OrderStatus::Delivered, $record->status->transitions()))
                    ->action(function (Order $record): void {
                        $record->update(['status' => OrderStatus::Delivered]);
                        Notification::make()->title('Orden entregada')->success()->send();
                    }),
                Action::make('cancel')
                    ->label(OrderStatus::Cancelled->transitionLabel())
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Cancelar orden')
                    ->modalDescription('¿Estás seguro de que deseas cancelar esta orden? Esta acción no se puede deshacer.')
                    ->modalSubmitActionLabel('Sí, cancelar')
                    ->visible(fn (Order $record): bool => in_array(OrderStatus::Cancelled, $record->status->transitions()))
                    ->action(function (Order $record): void {
                        $record->restoreStock();
                        $record->update(['status' => OrderStatus::Cancelled]);
                        Notification::make()->title('Orden cancelada')->success()->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'create' => CreateOrder::route('/create'),
            'edit' => EditOrder::route('/{record}/edit'),
        ];
    }
}
