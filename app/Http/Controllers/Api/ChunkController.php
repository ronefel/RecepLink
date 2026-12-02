<?php

namespace App\Http\Controllers\Api;

use App\Events\FileChunkSent;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreChunkRequest;
use App\Models\Guiche;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ChunkController extends Controller
{
    /**
     * Recebe um chunk em Base64 e transmite imediatamente via Reverb (ShouldBroadcastNow).
     * ZERO gravação em disco (storage/) e ZERO gravação em banco (SQLite).
     */
    public function store(StoreChunkRequest $request, string $slug): JsonResponse
    {
        $guiche = Guiche::query()
            ->where('slug', $slug)
            ->first();

        if (! $guiche) {
            return response()->json([
                'message' => 'Guichê não encontrado.',
            ], 404);
        }

        if (! $guiche->isReceiving()) {
            return response()->json([
                'message' => "O {$guiche->name} não está recebendo arquivos no momento. Solicite à atendente para liberar o envio.",
                'code' => 'GUICHE_CLOSED',
            ], 423);
        }

        $validated = $request->validated();

        $sanitizedFileName = $this->sanitizeFileName($validated['file_name']);
        $sanitizedPatientName = trim((string) preg_replace('/[\r\n\t]+/', ' ', $validated['patient_name']));

        try {
            FileChunkSent::dispatch(
                guicheId: (int) $guiche->id,
                fileId: $validated['file_id'],
                fileName: $sanitizedFileName,
                mimeType: $validated['mime_type'],
                patientName: $sanitizedPatientName,
                chunkIndex: (int) $validated['chunk_index'],
                totalChunks: (int) $validated['total_chunks'],
                chunkData: $validated['chunk_data'],
                fileSize: isset($validated['file_size']) ? (int) $validated['file_size'] : null,
            );
        } catch (BroadcastException $exception) {
            Log::error('Falha ao transmitir chunk via Reverb.', [
                'guiche_id' => $guiche->id,
                'file_id' => $validated['file_id'],
                'chunk_index' => (int) $validated['chunk_index'],
                'total_chunks' => (int) $validated['total_chunks'],
                'chunk_base64_bytes' => strlen($validated['chunk_data']),
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'Falha ao transmitir parte do arquivo pelo servidor em tempo real. Tente reenviar este arquivo.',
                'code' => 'BROADCAST_FAILED',
            ], 502);
        }

        return response()->json([
            'ok' => true,
            'file_id' => $validated['file_id'],
            'chunk_index' => (int) $validated['chunk_index'],
            'total_chunks' => (int) $validated['total_chunks'],
        ]);
    }

    /**
     * Consulta leve do status atual da janela de recebimento do guichê.
     */
    public function status(string $slug): JsonResponse
    {
        $guiche = Guiche::query()
            ->with('currentUser:id,name')
            ->where('slug', $slug)
            ->firstOrFail();

        return response()->json([
            'slug' => $guiche->slug,
            'guiche_name' => $guiche->name,
            'is_active' => (bool) $guiche->is_active,
            'is_receiving' => $guiche->isReceiving(),
            'receiving_until' => $guiche->receiving_until?->toIso8601String(),
            'remaining_seconds' => $guiche->remainingSeconds(),
            'attendant_name' => $guiche->currentUser?->name,
        ]);
    }

    private function sanitizeFileName(string $name): string
    {
        $base = basename(str_replace('\\', '/', $name));
        $cleaned = preg_replace('/[^\pL\pN\s._-]/u', '_', $base) ?? 'documento';
        $cleaned = trim($cleaned);

        return $cleaned !== '' ? Str::limit($cleaned, 180, '') : 'documento';
    }
}
