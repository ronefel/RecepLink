<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class FileChunkSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public readonly int $guicheId,
        public readonly string $fileId,
        public readonly string $fileName,
        public readonly string $mimeType,
        public readonly string $patientName,
        public readonly int $chunkIndex,
        public readonly int $totalChunks,
        public readonly string $chunkData,
        public readonly ?int $fileSize = null,
    ) {}

    /**
     * Canal privado: private-guiche.{id}
     *
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('guiche.'.$this->guicheId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'file.chunk.sent';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        // Usa Base64 URL-safe (+/ -> -_) para evitar que o duplo json_encode do protocolo
        // Pusher/Reverb escape barras '/' em '\\\/' (expansão de até 4x em páginas brancas).
        return [
            'file_id' => $this->fileId,
            'file_name' => $this->fileName,
            'mime_type' => $this->mimeType,
            'patient_name' => $this->patientName,
            'chunk_index' => $this->chunkIndex,
            'total_chunks' => $this->totalChunks,
            'chunk_data' => strtr($this->chunkData, '+/', '-_'),
            'file_size' => $this->fileSize,
            'sent_at' => now()->toIso8601String(),
        ];
    }
}
