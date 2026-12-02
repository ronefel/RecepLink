<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class GuicheStatusChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public readonly string $slug,
        public readonly string $guicheName,
        public readonly bool $isActive,
        public readonly bool $isReceiving,
        public readonly ?string $receivingUntil,
        public readonly ?string $attendantName,
    ) {}

    /**
     * Canal público de status do guichê: guiche-status.{slug}
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('guiche-status.'.$this->slug),
        ];
    }

    public function broadcastAs(): string
    {
        return 'guiche.status.changed';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'slug' => $this->slug,
            'guiche_name' => $this->guicheName,
            'is_active' => $this->isActive,
            'is_receiving' => $this->isReceiving,
            'receiving_until' => $this->receivingUntil,
            'attendant_name' => $this->attendantName,
        ];
    }
}
