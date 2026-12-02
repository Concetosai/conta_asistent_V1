<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Actions\UpdateEmisorAction;
use App\Data\EmisorData;
use App\Models\Emisor;
use App\Models\RegimenFiscal;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Override;
use UnitEnum;

final class EmisorSettings extends Page implements HasForms
{
    use InteractsWithForms;

    /** @var array<string, mixed> */
    public ?array $data = [];

    #[Override]
    protected string $view = 'filament.pages.emisor-settings';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office';

    #[Override]
    protected static string|UnitEnum|null $navigationGroup = 'Settings Empresarial';

    #[Override]
    protected static bool $shouldRegisterNavigation = false;

    #[Override]
    protected static ?string $navigationLabel = 'Empresa';

    #[Override]
    protected static ?string $title = 'Empresa';

    public function mount(): void
    {
        $emisor = Emisor::query()->first() ?? Emisor::query()->create([
            'rfc' => '',
            'razon_social' => '',
            'domicilio_fiscal_cp' => '',
        ]);

        $this->data = $emisor->only(['rfc', 'razon_social', 'domicilio_fiscal_cp', 'logo_path']);
        $this->data['regimenes'] = $emisor->regimenesFiscales()->pluck('clave')->all();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Datos Fiscales del Emisor')
                    ->schema([
                        TextInput::make('rfc')
                            ->label('RFC del Emisor')
                            ->required()
                            ->maxLength(13)
                            ->minLength(12)
                            ->extraInputAttributes(['style' => 'text-transform: uppercase'])
                            ->dehydrateStateUsing(fn (?string $state): ?string => $state !== null ? mb_strtoupper(mb_trim($state)) : null),
                        TextInput::make('razon_social')
                            ->label('Razón Social')
                            ->required()
                            ->maxLength(300),
                        TextInput::make('domicilio_fiscal_cp')
                            ->label('Código Postal del Domicilio Fiscal')
                            ->required()
                            ->maxLength(5)
                            ->minLength(5)
                            ->numeric(),
                        Select::make('regimenes')
                            ->label('Regímenes Fiscales')
                            ->options(fn (): array => RegimenFiscal::query()
                                ->orderBy('clave')
                                ->pluck('descripcion', 'clave')
                                ->map(fn (string $descripcion, string $clave): string => $clave.' — '.$descripcion)
                                ->all())
                            ->multiple()
                            ->required()
                            ->searchable(),
                        FileUpload::make('logo_path')
                            ->label('Logo (opcional)')
                            ->image()
                            ->directory('emisor')
                            ->maxSize(2048)
                            ->nullable(),
                    ])
                    ->footer([
                        Action::make('save')
                            ->label('Guardar')
                            ->icon('heroicon-o-check')
                            ->action('save'),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = EmisorData::from($this->getForm('form')?->getState() ?? []);

        resolve(UpdateEmisorAction::class)($data);

        Notification::make()
            ->title('Datos del emisor guardados')
            ->success()
            ->send();
    }
}
