<?php

namespace App\Filament\Resources\Guiches\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class GuicheForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Dados do Guichê')
                    ->description('Configure a identificação e a rota pública de QR Code deste guichê.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nome do Guichê')
                            ->placeholder('Ex: Guichê 01')
                            ->required()
                            ->maxLength(120)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, Set $set, string $operation): void {
                                if ($operation === 'create' && filled($state)) {
                                    $set('slug', Str::slug($state));
                                }
                            }),

                        TextInput::make('slug')
                            ->label('Identificador (URL / QR Code)')
                            ->placeholder('guiche-01')
                            ->prefix('/guiche/')
                            ->required()
                            ->alphaDash()
                            ->maxLength(120)
                            ->unique(ignoreRecord: true),

                        Select::make('current_user_id')
                            ->label('Atendente Vinculada')
                            ->relationship('currentUser', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->placeholder('Nenhuma atendente vinculada'),

                        DateTimePicker::make('receiving_until')
                            ->label('Janela de Recebimento Até')
                            ->seconds(true)
                            ->nullable()
                            ->helperText('Gerenciado automaticamente pela atendente (janela de 10 minutos).'),

                        Toggle::make('is_active')
                            ->label('Guichê Ativo')
                            ->default(true)
                            ->helperText('Guichês inativos não aceitam envio de arquivos.')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
