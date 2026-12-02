<?php

namespace App\Filament\Resources\Guiches\Pages;

use App\Filament\Resources\Guiches\GuicheResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGuiches extends ListRecords
{
    protected static string $resource = GuicheResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
