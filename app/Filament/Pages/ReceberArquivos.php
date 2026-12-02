<?php

namespace App\Filament\Pages;

use App\Models\Guiche;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

class ReceberArquivos extends Page
{
    protected string $view = 'filament.pages.receber-arquivos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?string $navigationLabel = 'Receber Arquivos';

    protected static ?string $title = 'RecepLink — Receber Arquivos';

    protected static ?string $slug = 'receber-arquivos';

    protected static ?int $navigationSort = 1;

    public ?int $selectedGuicheId = null;

    public bool $isReceiving = false;

    public ?string $receivingUntilIso = null;

    public ?string $guicheName = null;

    public ?string $guicheSlug = null;

    public ?string $guichePublicUrl = null;

    public function mount(): void
    {
        $user = auth()->user();

        $linkedGuiche = Guiche::query()
            ->where('is_active', true)
            ->where('current_user_id', $user?->id)
            ->first();

        if ($linkedGuiche) {
            $this->selectedGuicheId = $linkedGuiche->id;

            // Se a janela já expirou enquanto a atendente estava fora, zera no banco
            if ($linkedGuiche->receiving_until !== null && $linkedGuiche->receiving_until->isPast()) {
                $linkedGuiche->stopReceiving();
            }

            $this->syncFromGuiche($linkedGuiche->fresh());
        }
    }

    /**
     * @return Collection<int, Guiche>
     */
    public function getAvailableGuichesProperty(): Collection
    {
        return Guiche::query()
            ->with('currentUser:id,name')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    public function startReceiving(): void
    {
        $user = auth()->user();

        if (! $user) {
            return;
        }

        if (! $this->selectedGuicheId) {
            Notification::make()
                ->title('Selecione um guichê')
                ->body('Escolha em qual guichê você está atendendo antes de ligar o recebimento.')
                ->warning()
                ->send();

            return;
        }

        $guiche = Guiche::query()
            ->with('currentUser:id,name')
            ->whereKey($this->selectedGuicheId)
            ->where('is_active', true)
            ->first();

        if (! $guiche) {
            Notification::make()
                ->title('Guichê indisponível')
                ->body('O guichê selecionado não existe ou está inativo.')
                ->danger()
                ->send();

            return;
        }

        if ($guiche->isReceiving() && (int) $guiche->current_user_id !== (int) $user->id && ! $user->isAdmin()) {
            Notification::make()
                ->title('Guichê em uso')
                ->body("O {$guiche->name} está em recebimento ativo por {$guiche->currentUser?->name}.")
                ->warning()
                ->send();

            return;
        }

        $guiche->startReceiving($user, Guiche::DEFAULT_RECEIVING_MINUTES);
        $this->syncFromGuiche($guiche->fresh());

        $this->dispatch(
            'receplink-session-started',
            guicheId: $guiche->id,
            guicheName: $guiche->name,
            guicheSlug: $guiche->slug,
            receivingUntil: $this->receivingUntilIso,
        );

        Notification::make()
            ->title('Recebimento ligado (10 min)')
            ->body("{$guiche->name} liberado para receber documentos em tempo real.")
            ->success()
            ->send();
    }

    public function stopReceiving(bool $expired = false): void
    {
        $user = auth()->user();

        if (! $user) {
            return;
        }

        $guiche = $this->selectedGuicheId
            ? Guiche::query()->whereKey($this->selectedGuicheId)->first()
            : Guiche::query()->where('current_user_id', $user->id)->first();

        if ($guiche && ((int) $guiche->current_user_id === (int) $user->id || $user->isAdmin())) {
            $guiche->stopReceiving();
            $this->syncFromGuiche($guiche->fresh());
        } else {
            $this->isReceiving = false;
            $this->receivingUntilIso = null;
        }

        $this->dispatch(
            'receplink-session-stopped',
            expired: $expired,
        );

        if ($expired) {
            Notification::make()
                ->title('Tempo encerrado (10 min)')
                ->body('Janela fechada e todos os arquivos foram apagados da memória RAM (LGPD).')
                ->warning()
                ->send();
        } else {
            Notification::make()
                ->title('Recebimento desligado')
                ->body('Novos envios bloqueados e memória RAM limpa com segurança (LGPD).')
                ->info()
                ->send();
        }
    }

    private function syncFromGuiche(?Guiche $guiche): void
    {
        if (! $guiche) {
            $this->isReceiving = false;
            $this->receivingUntilIso = null;
            $this->guicheName = null;
            $this->guicheSlug = null;
            $this->guichePublicUrl = null;

            return;
        }

        $this->selectedGuicheId = $guiche->id;
        $this->guicheName = $guiche->name;
        $this->guicheSlug = $guiche->slug;
        $this->guichePublicUrl = $guiche->publicUrl();
        $this->isReceiving = $guiche->isReceiving();
        $this->receivingUntilIso = $this->isReceiving
            ? $guiche->receiving_until?->toIso8601String()
            : null;
    }
}
