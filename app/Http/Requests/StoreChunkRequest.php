<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreChunkRequest extends FormRequest
{
    /**
     * Whitelist estrita de MIME types aceitos (LGPD / Segurança).
     *
     * @var array<int, string>
     */
    public const ALLOWED_MIME_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    /**
     * Máximo de bytes brutos por chunk (256 KB).
     */
    public const MAX_CHUNK_BYTES = 262_144;

    /**
     * Máximo de chunks por arquivo (~20 MB em chunks de 128 KB).
     */
    public const MAX_TOTAL_CHUNKS = 160;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // 256KB em Base64 equivale a no máximo ~350.000 caracteres
        return [
            'file_id' => ['required', 'uuid'],
            'file_name' => ['required', 'string', 'min:1', 'max:255'],
            'mime_type' => ['required', 'string', 'in:'.implode(',', self::ALLOWED_MIME_TYPES)],
            'patient_name' => ['required', 'string', 'min:2', 'max:120'],
            'chunk_index' => ['required', 'integer', 'min:0', 'max:'.(self::MAX_TOTAL_CHUNKS - 1)],
            'total_chunks' => ['required', 'integer', 'min:1', 'max:'.self::MAX_TOTAL_CHUNKS],
            'chunk_data' => ['required', 'string', 'max:350000'],
            'file_size' => ['nullable', 'integer', 'min:1', 'max:20971520'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mime_type.in' => 'Formato de arquivo não permitido. Envie apenas PDF, JPG, PNG ou WEBP.',
            'total_chunks.max' => 'Arquivo muito grande. O limite máximo é de aproximadamente 20 MB por arquivo.',
            'chunk_data.max' => 'O tamanho do pacote (chunk) excede o limite de 256 KB.',
            'patient_name.required' => 'Informe o nome do paciente.',
            'patient_name.min' => 'Informe o nome completo do paciente.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $chunkIndex = (int) $this->input('chunk_index');
            $totalChunks = (int) $this->input('total_chunks');

            if ($chunkIndex >= $totalChunks) {
                $validator->errors()->add('chunk_index', 'O índice do chunk deve ser menor que o total de chunks.');
            }

            $rawChunk = (string) $this->input('chunk_data');
            $decoded = base64_decode($rawChunk, true);

            if ($decoded === false || $decoded === '') {
                $validator->errors()->add('chunk_data', 'Conteúdo do chunk inválido (Base64 corrompido).');

                return;
            }

            if (strlen($decoded) > self::MAX_CHUNK_BYTES) {
                $validator->errors()->add('chunk_data', 'O chunk excede o tamanho máximo permitido de 256 KB.');
            }
        });
    }
}
