<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Imports\ProductsImport;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Maatwebsite\Excel\Facades\Excel;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('import_products')
                ->label('Import Products')
                ->icon(Heroicon::ArrowUpTray)
                ->color('gray')
                ->schema([
                    Placeholder::make('instructions')
                        ->content(new HtmlString(
                            '<div class="text-sm text-gray-600 dark:text-gray-400">'.
                            '<p class="font-medium mb-2">Excel file requirements:</p>'.
                            '<ul class="list-disc pl-4 space-y-1">'.
                            '<li><strong>Required columns:</strong> Item number, Precio venta, Name</li>'.
                            '<li><strong>Optional columns:</strong> Description, Quantity, Picture</li>'.
                            '<li>Quantity defaults to 0 if not provided</li>'.
                            '<li>Picture must be a valid URL</li>'.
                            '<li>Duplicate SKUs will update existing products</li>'.
                            '</ul></div>'
                        )),
                    FileUpload::make('file')
                        ->label('Excel File')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                            'text/csv',
                        ])
                        ->maxSize(10240) // 10MB
                        ->required()
                        ->disk('local')
                        ->directory('imports')
                        ->visibility('private'),
                ])
                ->action(function (array $data): void {
                    $filePath = storage_path('app/private/'.$data['file']);

                    if (! file_exists($filePath)) {
                        $filePath = storage_path('app/'.$data['file']);
                    }

                    Excel::queueImport(new ProductsImport, $filePath);

                    Notification::make()
                        ->title('Product import queued')
                        ->body('The import is being processed in the background. You can monitor progress in Horizon.')
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
