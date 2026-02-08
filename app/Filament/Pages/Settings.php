<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * @property-read Schema $form
 */
class Settings extends Page
{
    protected string $view = 'filament.pages.settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 1;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill($this->getRecord()?->attributesToArray() ?? []);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([
                    TextInput::make('company_name')
                        ->required()
                        ->maxLength(255),
                    Section::make('WhatsApp Configuration')
                        ->columns(2)
                        ->schema([
                            TextInput::make('waba_id')
                                ->label('WABA ID')
                                ->maxLength(255),
                            TextInput::make('access_token')
                                ->label('Access Token')
                                ->password()
                                ->revealable()
                                ->maxLength(500),
                            TextInput::make('catalog_id')
                                ->label('Catalog ID')
                                ->maxLength(255),
                            TextInput::make('phone_number_id')
                                ->label('Phone Number ID')
                                ->maxLength(255),
                        ]),
                    Select::make('currency')
                        ->label('Currency')
                        ->options([
                            'MXN' => 'MXN - Peso Mexicano',
                            'USD' => 'USD - Dólar Estadounidense',
                        ])
                        ->default('MXN')
                        ->required(),
                ])
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->submit('save')
                                ->keyBindings(['mod+s']),
                        ]),
                    ]),
            ])
            ->record($this->getRecord())
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $record = $this->getRecord();

        if (! $record) {
            $record = new Setting;
        }

        $record->fill($data);
        $record->save();

        Notification::make()
            ->success()
            ->title('Settings saved')
            ->send();
    }

    public function getRecord(): ?Setting
    {
        return Setting::query()->first();
    }
}
