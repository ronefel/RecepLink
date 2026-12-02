<?php

namespace App\Filament\Resources\Guiches\Tables;

use App\Models\Guiche;
use App\Services\QrCodeService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;

class GuichesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Guichê')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),

                TextColumn::make('slug')
                    ->label('Rota Pública')
                    ->formatStateUsing(fn (string $state): string => '/guiche/'.$state)
                    ->copyable()
                    ->copyableState(fn (Guiche $record): string => $record->publicUrl())
                    ->copyMessage('Link do guichê copiado!')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('currentUser.name')
                    ->label('Atendente Atual')
                    ->placeholder('Não vinculada')
                    ->searchable(),

                TextColumn::make('status_recebimento')
                    ->label('Recebimento')
                    ->state(function (Guiche $record): string {
                        if (! $record->is_active) {
                            return 'Inativo';
                        }

                        return $record->isReceiving() ? 'Recebendo agora' : 'Desligado';
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Recebendo agora' => 'success',
                        'Inativo' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('receiving_until')
                    ->label('Aberto até')
                    ->dateTime('d/m/Y H:i:s')
                    ->placeholder('—')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean()
                    ->alignCenter(),
            ])
            ->filters([])
            ->recordActions([
                Action::make('qrcode')
                    ->label('QR Code')
                    ->icon(Heroicon::OutlinedQrCode)
                    ->color('primary')
                    ->modalHeading(fn (Guiche $record): string => "QR Code — {$record->name}")
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Fechar')
                    ->modalWidth('md')
                    ->modalContent(fn (Guiche $record, QrCodeService $qrCodeService): View => view(
                        'filament.guiches.qrcode-modal',
                        [
                            'guiche' => $record,
                            'publicUrl' => $record->publicUrl(),
                            'qrSvg' => $qrCodeService->toSvg($record->publicUrl(), 260),
                            'printUrl' => route('guiche.qrcode.print', $record),
                        ],
                    )),

                Action::make('open_public')
                    ->label('Abrir Tela')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(fn (Guiche $record): string => $record->publicUrl())
                    ->openUrlInNewTab(),

                EditAction::make()
                    ->label('Editar'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name');
    }
}
