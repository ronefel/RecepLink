<?php

namespace App\Filament\Resources\Guiches;

use App\Filament\Resources\Guiches\Pages\CreateGuiche;
use App\Filament\Resources\Guiches\Pages\EditGuiche;
use App\Filament\Resources\Guiches\Pages\ListGuiches;
use App\Filament\Resources\Guiches\Schemas\GuicheForm;
use App\Filament\Resources\Guiches\Tables\GuichesTable;
use App\Models\Guiche;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class GuicheResource extends Resource
{
    protected static ?string $model = Guiche::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedComputerDesktop;

    protected static ?string $navigationLabel = 'Guichês';

    protected static ?string $modelLabel = 'Guichê';

    protected static ?string $pluralModelLabel = 'Guichês';

    protected static string|UnitEnum|null $navigationGroup = 'Administração';

    protected static ?int $navigationSort = 10;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return GuicheForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GuichesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGuiches::route('/'),
            'create' => CreateGuiche::route('/create'),
            'edit' => EditGuiche::route('/{record}/edit'),
        ];
    }
}
