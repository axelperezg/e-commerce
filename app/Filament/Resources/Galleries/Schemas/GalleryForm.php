<?php

namespace App\Filament\Resources\Galleries\Schemas;

use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class GalleryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                SpatieMediaLibraryFileUpload::make('excel_file')
                    ->collection('gallery_files')
                    ->acceptedFileTypes([
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'application/vnd.ms-excel',
                        'text/csv',
                    ])
                    ->visibility('public')
                    ->preserveFilenames()
                    ->label('Excel / CSV File'),
                SpatieMediaLibraryFileUpload::make('images')
                    ->collection('gallery_images')
                    ->image()
                    ->multiple()
                    ->visibility('public')
                    ->reorderable()
                    ->label('Gallery Images'),
            ]);
    }
}
