<?php

namespace App\Filament\Resources\Galleries\Tables;

use App\Jobs\NotifyGalleryWebhookJob;
use App\Models\Gallery;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class GalleriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('gallery_files_count')
                    ->label('Excel File')
                    ->state(function (Gallery $record): string {
                        return $record->getExcelFile()?->file_name ?? '—';
                    }),
                TextColumn::make('gallery_images_count')
                    ->label('Images')
                    ->state(function (Gallery $record): int {
                        return $record->getImages()->count();
                    }),
                TextColumn::make('created_at')
                    ->since(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('send_to_n8n')
                    ->label('Send to n8n')
                    ->icon(Heroicon::PaperAirplane)
                    ->color('primary')
                    ->requiresConfirmation()
                    ->action(function (Gallery $record): void {
                        try {
                            NotifyGalleryWebhookJob::dispatch($record);

                            Notification::make()
                                ->title('Gallery queued for n8n')
                                ->success()
                                ->send();
                        } catch (\Throwable $throwable) {
                            Notification::make()
                                ->title('Unable to queue gallery for n8n')
                                ->body($throwable->getMessage())
                                ->danger()
                                ->send();
                        }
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
}
