<?php

namespace App\Filament\Resources\Products;

use App\Exceptions\InsufficientStockException;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Jobs\SyncProductsToWhatsApp;
use App\Models\Product;
use App\Models\Setting;
use App\Services\Exceptions\WhatsAppApiException;
use App\Services\WhatsAppCatalogService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                Textarea::make('description')
                    ->nullable(),
                TextInput::make('price')
                    ->numeric()
                    ->prefix('$')
                    ->required(),
                TextInput::make('sku')
                    ->required()
                    ->unique(ignoreRecord: true),
                TextInput::make('stock')
                    ->integer()
                    ->default(0)
                    ->required(),
                SpatieMediaLibraryFileUpload::make('image')
                    ->collection('products')
                    ->image()
                    ->nullable(),
                Section::make('WhatsApp Sync')
                    ->schema([
                        TextInput::make('whatsapp_product_id')
                            ->label('WhatsApp Product ID')
                            ->disabled()
                            ->visible(fn (?Product $record): bool => ! empty($record?->whatsapp_product_id)),
                        TextInput::make('sync_status')
                            ->label('Sync Status')
                            ->disabled()
                            ->formatStateUsing(fn (?string $state): string => $state ? ucfirst($state) : 'Not synced')
                            ->suffixIcon(fn (?string $state): Heroicon => match ($state) {
                                'synced' => Heroicon::CheckCircle,
                                'pending' => Heroicon::Clock,
                                'failed' => Heroicon::ExclamationCircle,
                                default => Heroicon::OutlinedMinusCircle,
                            })
                            ->suffixIconColor(fn (?string $state): string => match ($state) {
                                'synced' => 'success',
                                'pending' => 'warning',
                                'failed' => 'danger',
                                default => 'gray',
                            })
                            ->visible(fn (?Product $record): bool => ! empty($record?->sync_status)),
                        TextInput::make('last_synced_at')
                            ->label('Last Synced')
                            ->disabled()
                            ->visible(fn (?Product $record): bool => ! empty($record?->last_synced_at)),
                        Textarea::make('sync_error_message')
                            ->label('Sync Error')
                            ->disabled()
                            ->visible(fn (?Product $record): bool => ! empty($record?->sync_error_message)),
                    ])
                    ->visible(fn (?Product $record): bool => $record !== null),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                SpatieMediaLibraryImageColumn::make('image')
                    ->collection('products')
                    ->circular(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('price')
                    ->money(),
                TextColumn::make('stock')
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state === 0 => 'danger',
                        $state <= 5 => 'warning',
                        default => 'success',
                    }),
                IconColumn::make('sync_status')
                    ->label('WhatsApp')
                    ->icon(fn (?string $state): Heroicon => match ($state) {
                        'synced' => Heroicon::CheckCircle,
                        'pending' => Heroicon::Clock,
                        'failed' => Heroicon::ExclamationCircle,
                        default => Heroicon::OutlinedMinusCircle,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'synced' => 'success',
                        'pending' => 'warning',
                        'failed' => 'danger',
                        default => 'gray',
                    })
                    ->tooltip(fn (?string $state): string => match ($state) {
                        'synced' => 'Synced',
                        'pending' => 'Pending sync',
                        'failed' => 'Sync failed',
                        default => 'Not synced',
                    }),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('add_stock')
                    ->label('Add Stock')
                    ->icon(Heroicon::Plus)
                    ->color('success')
                    ->schema([
                        TextInput::make('quantity')
                            ->integer()
                            ->minValue(1)
                            ->required(),
                    ])
                    ->action(function (Product $record, array $data): void {
                        $record->addStock((int) $data['quantity']);

                        Notification::make()
                            ->title('Stock updated')
                            ->body("New stock: {$record->getStock()}")
                            ->success()
                            ->send();
                    }),
                Action::make('reduce_stock')
                    ->label('Reduce Stock')
                    ->icon(Heroicon::Minus)
                    ->color('warning')
                    ->schema([
                        TextInput::make('quantity')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(fn (Product $record): int => $record->getStock())
                            ->required(),
                    ])
                    ->action(function (Product $record, array $data): void {
                        try {
                            $record->reduceStock((int) $data['quantity']);

                            Notification::make()
                                ->title('Stock updated')
                                ->body("New stock: {$record->getStock()}")
                                ->success()
                                ->send();
                        } catch (InsufficientStockException $e) {
                            Notification::make()
                                ->title('Unable to reduce stock')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('sync_whatsapp')
                    ->label('Sync to WhatsApp')
                    ->icon(Heroicon::ArrowPath)
                    ->color('primary')
                    ->visible(function (Product $record): bool {
                        if ($record->sync_status === 'synced') {
                            return false;
                        }

                        $setting = Setting::query()->first();

                        return $setting && ! empty($setting->access_token);
                    })
                    ->action(function (Product $record): void {
                        try {
                            $service = new WhatsAppCatalogService(Setting::instance());

                            if (empty($record->whatsapp_product_id)) {
                                $response = $service->createProduct($record);
                                $record->update([
                                    'whatsapp_product_id' => $response['id'],
                                    'sync_status' => 'synced',
                                    'last_synced_at' => now(),
                                    'sync_error_message' => null,
                                ]);
                            } else {
                                $service->updateProduct($record->whatsapp_product_id, $record);
                                $record->update([
                                    'sync_status' => 'synced',
                                    'last_synced_at' => now(),
                                    'sync_error_message' => null,
                                ]);
                            }

                            Notification::make()
                                ->title('Product synced to WhatsApp')
                                ->success()
                                ->send();
                        } catch (WhatsAppApiException $e) {
                            $record->update([
                                'sync_status' => 'failed',
                                'sync_error_message' => $e->getMessage(),
                            ]);

                            Notification::make()
                                ->title('Failed to sync product')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_add_stock')
                        ->label('Add Stock')
                        ->icon(Heroicon::Plus)
                        ->color('success')
                        ->schema([
                            TextInput::make('quantity')
                                ->integer()
                                ->minValue(1)
                                ->required(),
                        ])
                        ->action(function ($records, array $data): void {
                            $quantity = (int) $data['quantity'];

                            $records->each(function (Product $product) use ($quantity): void {
                                $product->addStock($quantity);
                            });

                            Notification::make()
                                ->title('Stock updated')
                                ->body("Added {$quantity} units to {$records->count()} product(s).")
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('sync_all_whatsapp')
                        ->label('Sync to WhatsApp')
                        ->icon(Heroicon::ArrowPath)
                        ->color('primary')
                        ->requiresConfirmation()
                        ->modalHeading('Sync Products to WhatsApp')
                        ->modalDescription(fn ($records): string => "Are you sure you want to sync {$records->count()} product(s) to WhatsApp? This will be processed in the background.")
                        ->visible(function (): bool {
                            $setting = Setting::query()->first();

                            return $setting && ! empty($setting->access_token);
                        })
                        ->action(function ($records): void {
                            $productIds = $records->pluck('id');

                            SyncProductsToWhatsApp::dispatch($productIds);

                            Notification::make()
                                ->title('WhatsApp sync queued')
                                ->body("{$productIds->count()} product(s) are being synced in the background.")
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }
}
