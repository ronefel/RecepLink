<?php

namespace Tests\Feature;

use App\Events\FileChunkSent;
use App\Events\GuicheStatusChanged;
use App\Filament\Pages\ReceberArquivos;
use App\Models\Guiche;
use App\Models\User;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class RecepLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_events_implement_should_broadcast_now(): void
    {
        $this->assertTrue(is_subclass_of(FileChunkSent::class, ShouldBroadcastNow::class));
        $this->assertTrue(is_subclass_of(GuicheStatusChanged::class, ShouldBroadcastNow::class));
    }

    public function test_public_guiche_screen_renders_closed_and_open_states(): void
    {
        $atendente = User::factory()->create([
            'name' => 'Maria Oliveira',
            'role' => User::ROLE_ATENDENTE,
        ]);
        $guiche = Guiche::create([
            'name' => 'Guichê 01',
            'slug' => 'guiche-01',
            'is_active' => true,
            'current_user_id' => $atendente->id,
            'receiving_until' => null,
        ]);

        $this->get('/guiche/guiche-01')
            ->assertOk()
            ->assertSee('RecepLink')
            ->assertSee('Guichê 01')
            ->assertSee('não está recebendo arquivos no momento');

        $guiche->update(['receiving_until' => now()->addMinutes(10)]);

        $this->get('/guiche/guiche-01')
            ->assertOk()
            ->assertSee('Nome do Paciente')
            ->assertSee($atendente->name);
    }

    public function test_chunk_endpoint_blocks_when_guiche_is_closed_or_expired(): void
    {
        $atendente = User::factory()->create([
            'name' => 'Maria Oliveira',
            'role' => User::ROLE_ATENDENTE,
        ]);
        $guiche = Guiche::create([
            'name' => 'Guichê 01',
            'slug' => 'guiche-01',
            'is_active' => true,
            'current_user_id' => $atendente->id,
            'receiving_until' => null,
        ]);

        $payload = [
            'file_id' => (string) Str::uuid(),
            'file_name' => 'pedido.pdf',
            'mime_type' => 'application/pdf',
            'patient_name' => 'João da Silva',
            'chunk_index' => 0,
            'total_chunks' => 1,
            'chunk_data' => base64_encode('%PDF-1.4 fake content'),
        ];

        $this->postJson('/api/guiche/guiche-01/chunk', $payload)
            ->assertStatus(423)
            ->assertJsonPath('code', 'GUICHE_CLOSED');

        $guiche->update(['receiving_until' => now()->subSecond()]);

        $this->postJson('/api/guiche/guiche-01/chunk', $payload)
            ->assertStatus(423)
            ->assertJsonPath('code', 'GUICHE_CLOSED');
    }

    public function test_chunk_endpoint_enforces_mime_whitelist_and_size_and_chunk_limits(): void
    {
        $atendente = User::factory()->create([
            'name' => 'Maria Oliveira',
            'role' => User::ROLE_ATENDENTE,
        ]);
        Guiche::create([
            'name' => 'Guichê 01',
            'slug' => 'guiche-01',
            'is_active' => true,
            'current_user_id' => $atendente->id,
            'receiving_until' => now()->addMinutes(10),
        ]);

        // MIME fora da whitelist
        $this->postJson('/api/guiche/guiche-01/chunk', [
            'file_id' => (string) Str::uuid(),
            'file_name' => 'malware.html',
            'mime_type' => 'text/html',
            'patient_name' => 'Maria Souza',
            'chunk_index' => 0,
            'total_chunks' => 1,
            'chunk_data' => base64_encode('<script>alert(1)</script>'),
        ])->assertStatus(422)->assertJsonValidationErrors('mime_type');

        // Total de chunks acima de 160 (~20MB)
        $this->postJson('/api/guiche/guiche-01/chunk', [
            'file_id' => (string) Str::uuid(),
            'file_name' => 'enorme.pdf',
            'mime_type' => 'application/pdf',
            'patient_name' => 'Maria Souza',
            'chunk_index' => 0,
            'total_chunks' => 161,
            'chunk_data' => base64_encode('abc'),
        ])->assertStatus(422)->assertJsonValidationErrors('total_chunks');

        // Chunk maior que 256KB em bytes brutos
        $oversized = base64_encode(str_repeat('A', 262_145));
        $this->postJson('/api/guiche/guiche-01/chunk', [
            'file_id' => (string) Str::uuid(),
            'file_name' => 'grande.jpg',
            'mime_type' => 'image/jpeg',
            'patient_name' => 'Maria Souza',
            'chunk_index' => 0,
            'total_chunks' => 1,
            'chunk_data' => $oversized,
        ])->assertStatus(422)->assertJsonValidationErrors('chunk_data');
    }

    public function test_valid_chunk_broadcasts_now_with_zero_storage_and_zero_jobs(): void
    {
        Event::fake([FileChunkSent::class]);
        Storage::fake('local');

        $atendente = User::factory()->create([
            'name' => 'Maria Oliveira',
            'role' => User::ROLE_ATENDENTE,
        ]);
        $guiche = Guiche::create([
            'name' => 'Guichê 01',
            'slug' => 'guiche-01',
            'is_active' => true,
            'current_user_id' => $atendente->id,
            'receiving_until' => now()->addMinutes(10),
        ]);

        $fileId = (string) Str::uuid();
        $chunkBase64 = base64_encode('conteudo-do-pedido-medico');

        $this->postJson('/api/guiche/guiche-01/chunk', [
            'file_id' => $fileId,
            'file_name' => '../pedido medico.pdf',
            'mime_type' => 'application/pdf',
            'patient_name' => 'Carlos Pereira',
            'chunk_index' => 0,
            'total_chunks' => 2,
            'chunk_data' => $chunkBase64,
            'file_size' => 256000,
        ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'file_id' => $fileId,
                'chunk_index' => 0,
                'total_chunks' => 2,
            ]);

        Event::assertDispatched(FileChunkSent::class, function (FileChunkSent $event) use ($guiche, $fileId, $chunkBase64): bool {
            $channels = $event->broadcastOn();

            return $event->guicheId === $guiche->id
                && $event->fileId === $fileId
                && $event->fileName === 'pedido medico.pdf'
                && $event->patientName === 'Carlos Pereira'
                && $event->chunkData === $chunkBase64
                && count($channels) === 1
                && $channels[0]->name === 'private-guiche.'.$guiche->id;
        });

        // Garantia LGPD: zero arquivos no storage e zero jobs na fila SQLite
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame(0, DB::table('jobs')->count());
    }

    public function test_attendant_can_start_and_stop_receiving_via_filament_page(): void
    {
        Event::fake([GuicheStatusChanged::class]);

        $atendente = User::factory()->create([
            'name' => 'Maria Oliveira',
            'role' => User::ROLE_ATENDENTE,
        ]);
        $guiche = Guiche::create([
            'name' => 'Guichê 01',
            'slug' => 'guiche-01',
            'is_active' => true,
            'current_user_id' => null,
            'receiving_until' => null,
        ]);

        $this->actingAs($atendente);

        Livewire::test(ReceberArquivos::class)
            ->set('selectedGuicheId', $guiche->id)
            ->call('startReceiving')
            ->assertSet('isReceiving', true)
            ->assertDispatched('receplink-session-started');

        $guiche->refresh();
        $this->assertSame($atendente->id, $guiche->current_user_id);
        $this->assertTrue($guiche->isReceiving());

        Event::assertDispatched(GuicheStatusChanged::class, function (GuicheStatusChanged $event): bool {
            return $event->slug === 'guiche-01' && $event->isReceiving === true;
        });

        Livewire::test(ReceberArquivos::class)
            ->call('stopReceiving')
            ->assertSet('isReceiving', false)
            ->assertDispatched('receplink-session-stopped');

        $guiche->refresh();
        $this->assertNull($guiche->receiving_until);
        $this->assertFalse($guiche->isReceiving());
    }

    public function test_role_permissions_and_qr_code_print_layout(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $atendente = User::factory()->create([
            'name' => 'Maria Oliveira',
            'role' => User::ROLE_ATENDENTE,
        ]);
        $guiche = Guiche::create([
            'name' => 'Guichê 01',
            'slug' => 'guiche-01',
            'is_active' => true,
        ]);

        // Atendente acessa Receber Arquivos, mas não gerencia guichês/usuários
        $this->actingAs($atendente)
            ->get('/admin/receber-arquivos')
            ->assertOk()
            ->assertSee('RecepLink');

        $this->actingAs($atendente)
            ->get('/admin/guiches')
            ->assertForbidden();

        $this->actingAs($atendente)
            ->get('/admin/users')
            ->assertForbidden();

        // Admin acessa tudo + impressão do QR Code
        $this->actingAs($admin)
            ->get('/admin/guiches')
            ->assertOk()
            ->assertSee('Guichê 01');

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('guiche.qrcode.print', $guiche))
            ->assertOk()
            ->assertSee('RecepLink')
            ->assertSee('Guichê 01')
            ->assertSee('<svg', false);
    }

    public function test_white_heavy_chunk_broadcasts_as_url_safe_base64_without_slash_expansion(): void
    {
        $whiteBytes = str_repeat("\xFF", 128 * 1024);
        $standardBase64 = base64_encode($whiteBytes);

        $event = new FileChunkSent(
            guicheId: 1,
            fileId: (string) Str::uuid(),
            fileName: 'pagina-branca.pdf',
            mimeType: 'application/pdf',
            patientName: 'Ana Paula',
            chunkIndex: 0,
            totalChunks: 1,
            chunkData: $standardBase64,
            fileSize: strlen($whiteBytes),
        );

        $payload = $event->broadcastWith();
        $this->assertStringNotContainsString('/', $payload['chunk_data']);
        $this->assertStringNotContainsString('+', $payload['chunk_data']);

        // Garante round-trip fiel ao voltar de Base64 URL-safe para binário original
        $restored = base64_decode(strtr($payload['chunk_data'], '-_', '+/'), true);
        $this->assertSame($whiteBytes, $restored);

        // Garante que o duplo json_encode do protocolo Pusher/Reverb não explode o tamanho
        $outerBody = json_encode([
            'name' => $event->broadcastAs(),
            'data' => json_encode($payload, JSON_THROW_ON_ERROR),
            'channels' => ['private-guiche.1'],
        ], JSON_THROW_ON_ERROR);

        $this->assertLessThan(200_000, strlen($outerBody));
    }

    public function test_private_broadcast_channel_authorizes_only_linked_attendant(): void
    {
        $atendente1 = User::factory()->create(['role' => User::ROLE_ATENDENTE]);
        $atendente2 = User::factory()->create(['role' => User::ROLE_ATENDENTE]);
        $guiche = Guiche::create([
            'name' => 'Guichê 01',
            'slug' => 'guiche-01',
            'is_active' => true,
            'current_user_id' => $atendente1->id,
            'receiving_until' => now()->addMinutes(10),
        ]);

        // Configura driver reverb para validar resposta real de /broadcasting/auth
        config()->set('broadcasting.default', 'reverb');
        config()->set('broadcasting.connections.reverb.key', 'test-key');
        config()->set('broadcasting.connections.reverb.secret', 'test-secret');
        config()->set('broadcasting.connections.reverb.app_id', '123456');
        Broadcast::purge('reverb');
        require base_path('routes/channels.php');

        $this->actingAs($atendente1)
            ->post('/broadcasting/auth', [
                'socket_id' => '12345.67890',
                'channel_name' => 'private-guiche.'.$guiche->id,
            ])
            ->assertOk()
            ->assertJsonStructure(['auth']);

        $this->actingAs($atendente2)
            ->post('/broadcasting/auth', [
                'socket_id' => '12345.67890',
                'channel_name' => 'private-guiche.'.$guiche->id,
            ])
            ->assertForbidden();
    }
}
