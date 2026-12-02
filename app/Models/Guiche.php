<?php

namespace App\Models;

use App\Events\GuicheStatusChanged;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['name', 'slug', 'is_active', 'current_user_id', 'receiving_until'])]
class Guiche extends Model
{
    use HasFactory;

    public const DEFAULT_RECEIVING_MINUTES = 10;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'receiving_until' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Guiche $guiche): void {
            if (blank($guiche->slug)) {
                $guiche->slug = Str::slug($guiche->name);
            }
        });
    }

    public function currentUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_user_id');
    }

    public function isReceiving(): bool
    {
        return $this->is_active
            && $this->current_user_id !== null
            && $this->receiving_until !== null
            && $this->receiving_until->isFuture();
    }

    public function remainingSeconds(): int
    {
        if (! $this->isReceiving()) {
            return 0;
        }

        return max(0, (int) now()->diffInSeconds($this->receiving_until, false));
    }

    public function publicUrl(): string
    {
        return route('guiche.public', ['slug' => $this->slug]);
    }

    public function startReceiving(User $user, int $minutes = self::DEFAULT_RECEIVING_MINUTES): void
    {
        // Encerra recebimento em qualquer outro guichê previamente vinculado à atendente
        static::query()
            ->where('current_user_id', $user->id)
            ->whereKeyNot($this->getKey())
            ->get()
            ->each(function (Guiche $previous): void {
                $wasReceiving = $previous->isReceiving();
                $previous->forceFill([
                    'current_user_id' => null,
                    'receiving_until' => null,
                ])->save();

                if ($wasReceiving) {
                    $previous->broadcastStatus();
                }
            });

        $this->forceFill([
            'current_user_id' => $user->id,
            'receiving_until' => now()->addMinutes($minutes),
        ])->save();

        $this->load('currentUser');
        $this->broadcastStatus();
    }

    public function stopReceiving(): void
    {
        $this->forceFill([
            'receiving_until' => null,
        ])->save();

        $this->load('currentUser');
        $this->broadcastStatus();
    }

    public function broadcastStatus(): void
    {
        GuicheStatusChanged::dispatch(
            slug: $this->slug,
            guicheName: $this->name,
            isActive: (bool) $this->is_active,
            isReceiving: $this->isReceiving(),
            receivingUntil: $this->receiving_until?->toIso8601String(),
            attendantName: $this->currentUser?->name,
        );
    }
}
