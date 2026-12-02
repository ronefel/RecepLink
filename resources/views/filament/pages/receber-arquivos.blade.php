<x-filament-panels::page>
    <style>
        .rl-grid { display: grid; gap: 1.25rem; }
        .rl-control-bar {
            display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem;
        }
        .rl-select-wrap { flex: 1 1 260px; max-width: 380px; }
        .rl-label {
            display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.4rem;
            color: rgb(51 65 85);
        }
        .dark .rl-label { color: rgb(226 232 240); }
        .rl-select {
            width: 100%; border-radius: 0.65rem; border: 1px solid rgb(203 213 225);
            background: #ffffff; color: rgb(15 23 42); padding: 0.6rem 0.85rem; font-size: 0.9rem;
        }
        .dark .rl-select {
            border-color: rgb(71 85 105); background: rgb(15 23 42); color: rgb(248 250 252);
        }
        .rl-select:disabled { opacity: 0.6; cursor: not-allowed; }
        .rl-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem; }
        .rl-btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem;
            border-radius: 0.65rem; padding: 0.65rem 1.25rem; font-size: 0.9rem; font-weight: 600;
            cursor: pointer; border: none; transition: all 0.15s ease; text-decoration: none;
        }
        .rl-btn-start { background: #0d9488; color: #ffffff; }
        .rl-btn-start:hover { background: #0f766e; }
        .rl-btn-stop { background: #dc2626; color: #ffffff; }
        .rl-btn-stop:hover { background: #b91c1c; }
        .rl-btn-secondary {
            background: rgb(241 245 249); color: rgb(30 41 59); border: 1px solid rgb(203 213 225);
        }
        .dark .rl-btn-secondary {
            background: rgb(30 41 59); color: rgb(241 245 249); border-color: rgb(71 85 105);
        }
        .rl-btn-sm { padding: 0.45rem 0.85rem; font-size: 0.82rem; border-radius: 0.55rem; }

        .rl-status-banner {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem;
            padding: 1rem 1.25rem; border-radius: 0.85rem; border: 1px solid;
        }
        .rl-status-active {
            background: rgba(13, 148, 136, 0.08); border-color: rgba(13, 148, 136, 0.35);
        }
        .rl-status-idle {
            background: rgba(100, 116, 139, 0.08); border-color: rgba(100, 116, 139, 0.25);
        }
        .rl-timer-box {
            display: inline-flex; align-items: center; gap: 0.65rem;
            padding: 0.5rem 1rem; border-radius: 0.75rem;
            background: #0f766e; color: #ffffff; font-variant-numeric: tabular-nums;
            font-size: 1.5rem; font-weight: 800; letter-spacing: 0.04em;
        }
        .rl-timer-box.rl-timer-warn { background: #d97706; }
        .rl-timer-box.rl-timer-danger { background: #dc2626; }

        .rl-pill {
            display: inline-flex; align-items: center; gap: 0.4rem;
            padding: 0.25rem 0.65rem; border-radius: 999px; font-size: 0.75rem; font-weight: 600;
        }
        .rl-pill-green { background: rgba(16, 185, 129, 0.15); color: #047857; }
        .dark .rl-pill-green { color: #34d399; }
        .rl-pill-amber { background: rgba(245, 158, 11, 0.16); color: #b45309; }
        .dark .rl-pill-amber { color: #fbbf24; }
        .rl-pill-gray { background: rgba(100, 116, 139, 0.16); color: #475569; }
        .dark .rl-pill-gray { color: #cbd5e1; }
        .rl-dot { width: 8px; height: 8px; border-radius: 999px; display: inline-block; }

        .rl-files-grid {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(310px, 1fr)); gap: 1rem;
        }
        .rl-file-card {
            border-radius: 0.85rem; border: 1px solid rgb(226 232 240); background: #ffffff;
            padding: 1rem; display: flex; flex-direction: column; gap: 0.75rem;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
        }
        .dark .rl-file-card {
            border-color: rgb(51 65 85); background: rgb(15 23 42);
        }
        .rl-progress-track {
            width: 100%; height: 10px; border-radius: 999px; overflow: hidden;
            background: rgb(226 232 240);
        }
        .dark .rl-progress-track { background: rgb(51 65 85); }
        .rl-progress-fill {
            height: 100%; background: linear-gradient(90deg, #0d9488, #14b8a6);
            transition: width 0.12s linear;
        }
        .rl-empty {
            text-align: center; padding: 3rem 1.5rem; border-radius: 0.85rem;
            border: 2px dashed rgb(203 213 225); color: rgb(100 116 139);
        }
        .dark .rl-empty { border-color: rgb(51 65 85); color: rgb(148 163 184); }

        .rl-modal-backdrop {
            position: fixed; inset: 0; z-index: 9999; background: rgba(2, 6, 23, 0.82);
            display: flex; align-items: center; justify-content: center; padding: 1rem;
            backdrop-filter: blur(4px);
        }
        .rl-modal-panel {
            width: 100%; max-width: 1040px; height: 90vh; background: #ffffff;
            border-radius: 1rem; overflow: hidden; display: flex; flex-direction: column;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.45);
        }
        .dark .rl-modal-panel { background: rgb(15 23 42); color: rgb(248 250 252); }
        .rl-modal-header {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;
            padding: 0.85rem 1.25rem; border-bottom: 1px solid rgb(226 232 240);
        }
        .dark .rl-modal-header { border-color: rgb(51 65 85); }
        .rl-modal-body {
            flex: 1; overflow: auto; background: rgb(15 23 42);
            display: flex; align-items: center; justify-content: center; padding: 1rem;
        }
    </style>

    <div class="rl-grid">
        {{-- Painel de Controle do Guichê (Livewire) --}}
        <x-filament::section>
            <x-slot name="heading">
                Controle do Guichê e Janela de Recebimento
            </x-slot>
            <x-slot name="description">
                Zero retenção no servidor (LGPD): arquivos chegam em tempo real na memória RAM deste navegador e são apagados ao encerrar a sessão.
            </x-slot>

            <div class="rl-control-bar">
                <div class="rl-select-wrap">
                    <label for="rl-guiche-select" class="rl-label">Guichê de Atendimento</label>
                    <select
                        id="rl-guiche-select"
                        wire:model="selectedGuicheId"
                        @disabled($isReceiving)
                        class="rl-select"
                    >
                        <option value="">-- Selecione seu guichê --</option>
                        @foreach($this->availableGuiches as $guiche)
                            <option value="{{ $guiche->id }}">
                                {{ $guiche->name }}
                                @if($guiche->isReceiving() && $guiche->current_user_id !== auth()->id())
                                    (Em uso por {{ $guiche->currentUser?->name }})
                                @elseif($guiche->current_user_id === auth()->id())
                                    (Vinculado a você)
                                @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="rl-actions">
                    @if(! $isReceiving)
                        <button
                            type="button"
                            wire:click="startReceiving"
                            wire:loading.attr="disabled"
                            class="rl-btn rl-btn-start"
                        >
                            <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5.636 5.636a9 9 0 1012.728 0M12 3v9" />
                            </svg>
                            <span>Ligar Recebimento (10 min)</span>
                        </button>
                    @else
                        <button
                            type="button"
                            wire:click="stopReceiving"
                            wire:loading.attr="disabled"
                            class="rl-btn rl-btn-stop"
                        >
                            <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            <span>Desligar Recebimento e Limpar Memória</span>
                        </button>
                    @endif

                    @if($guichePublicUrl)
                        <a
                            href="{{ $guichePublicUrl }}"
                            target="_blank"
                            rel="noopener"
                            class="rl-btn rl-btn-secondary"
                        >
                            Abrir Tela do Paciente
                        </a>
                    @endif
                </div>
            </div>
        </x-filament::section>

        {{-- Área em Tempo Real / Memória RAM (Alpine.js isolada com wire:ignore) --}}
        <div
            wire:ignore
            x-data="recepLinkReceiver({
                initialGuicheId: @js($isReceiving ? $selectedGuicheId : null),
                initialGuicheName: @js($guicheName),
                initialReceivingUntil: @js($receivingUntilIso),
                initialIsReceiving: @js($isReceiving),
            })"
            x-init="init()"
            class="rl-grid"
        >
            {{-- Barra de Status + Cronômetro Regressivo --}}
            <div
                class="rl-status-banner"
                :class="isReceiving ? 'rl-status-active' : 'rl-status-idle'"
            >
                <div style="display:flex; flex-direction:column; gap:0.35rem;">
                    <div style="display:flex; align-items:center; gap:0.6rem; flex-wrap:wrap;">
                        <strong style="font-size:1.05rem;" x-text="isReceiving ? ('Recebendo arquivos em ' + (guicheName || 'Guichê')) : 'Recebimento desligado'"></strong>

                        <span
                            class="rl-pill"
                            :class="{
                                'rl-pill-green': isReceiving && wsStatus === 'connected',
                                'rl-pill-amber': isReceiving && wsStatus !== 'connected',
                                'rl-pill-gray': !isReceiving,
                            }"
                        >
                            <span
                                class="rl-dot"
                                :style="isReceiving && wsStatus === 'connected' ? 'background:#10b981' : (isReceiving ? 'background:#f59e0b' : 'background:#64748b')"
                            ></span>
                            <span x-text="statusLabel()"></span>
                        </span>
                    </div>

                    <p style="font-size:0.84rem; opacity:0.8;" x-show="isReceiving">
                        Canal privado autenticado: <code x-text="'private-guiche.' + activeGuicheId"></code> &bull;
                        Arquivos mantidos exclusivamente na memória RAM desta aba.
                    </p>
                    <p style="font-size:0.84rem; opacity:0.8;" x-show="!isReceiving">
                        Selecione seu guichê acima e clique em <strong>Ligar Recebimento (10 min)</strong> para liberar o envio aos pacientes.
                    </p>
                </div>

                <div style="display:flex; align-items:center; gap:0.75rem;">
                    <template x-if="isReceiving">
                        <div
                            class="rl-timer-box"
                            :class="{
                                'rl-timer-warn': remainingSeconds <= 120 && remainingSeconds > 30,
                                'rl-timer-danger': remainingSeconds <= 30,
                            }"
                            title="Tempo restante da janela de recebimento"
                        >
                            <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z" />
                            </svg>
                            <span x-text="formattedTimer()"></span>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Lista de Arquivos Recebidos em Memória RAM --}}
            <x-filament::section>
                <x-slot name="heading">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:1rem; width:100%;">
                        <span>Documentos Recebidos na Sessão Atual (RAM)</span>
                        <span class="rl-pill rl-pill-gray" x-text="files.length + (files.length === 1 ? ' arquivo' : ' arquivos')"></span>
                    </div>
                </x-slot>

                <template x-if="files.length === 0">
                    <div class="rl-empty">
                        <svg width="42" height="42" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" style="margin:0 auto 0.75rem; opacity:0.6;">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <p style="font-weight:600; font-size:0.95rem;" x-text="isReceiving ? 'Aguardando o paciente enviar o pedido médico...' : 'Nenhum arquivo na memória.'"></p>
                        <p style="font-size:0.82rem; margin-top:0.35rem;">
                            Quando o paciente enviar fotos ou PDFs pelo QR Code do guichê, o progresso aparecerá aqui instantaneamente.
                        </p>
                    </div>
                </template>

                <div class="rl-files-grid" x-show="files.length > 0">
                    <template x-for="file in files" :key="file.fileId">
                        <div class="rl-file-card">
                            <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:0.75rem;">
                                <div style="min-width:0;">
                                    <div style="font-size:0.75rem; font-weight:700; text-transform:uppercase; letter-spacing:0.04em; color:#0d9488;">
                                        Paciente
                                    </div>
                                    <div style="font-size:1.02rem; font-weight:700; word-break:break-word;" x-text="file.patientName"></div>
                                </div>
                                <span
                                    class="rl-pill"
                                    :class="file.status === 'ready' ? 'rl-pill-green' : 'rl-pill-amber'"
                                    x-text="file.status === 'ready' ? 'Pronto' : (file.progress + '%')"
                                ></span>
                            </div>

                            <div style="display:flex; align-items:center; gap:0.5rem; font-size:0.83rem; opacity:0.85;">
                                <span
                                    style="padding:0.15rem 0.45rem; border-radius:0.35rem; font-size:0.7rem; font-weight:700; background:rgba(13,148,136,0.14); color:#0f766e;"
                                    x-text="file.mimeType === 'application/pdf' ? 'PDF' : 'IMAGEM'"
                                ></span>
                                <span style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" :title="file.fileName" x-text="file.fileName"></span>
                            </div>

                            <div style="font-size:0.76rem; opacity:0.65; display:flex; justify-content:space-between;">
                                <span x-text="'Recebido às ' + file.receivedAt"></span>
                                <span x-text="formatBytes(file.fileSize)"></span>
                            </div>

                            {{-- Barra de Progresso em Tempo Real (0% a 100%) --}}
                            <template x-if="file.status !== 'ready'">
                                <div style="display:flex; flex-direction:column; gap:0.35rem;">
                                    <div class="rl-progress-track">
                                        <div class="rl-progress-fill" :style="'width: ' + file.progress + '%'"></div>
                                    </div>
                                    <div style="display:flex; justify-content:space-between; font-size:0.76rem; opacity:0.75;">
                                        <span x-text="'Recebendo pacote ' + file.receivedCount + ' de ' + file.totalChunks"></span>
                                        <strong x-text="file.progress + '%'"></strong>
                                    </div>
                                </div>
                            </template>

                            {{-- Ações após remontagem em RAM --}}
                            <template x-if="file.status === 'ready'">
                                <div style="display:flex; gap:0.5rem; padding-top:0.25rem;">
                                    <button
                                        type="button"
                                        @click="openPreview(file)"
                                        class="rl-btn rl-btn-start rl-btn-sm"
                                        style="flex:1;"
                                    >
                                        Visualizar na Tela
                                    </button>
                                    <button
                                        type="button"
                                        @click="downloadFile(file)"
                                        class="rl-btn rl-btn-secondary rl-btn-sm"
                                        style="flex:1;"
                                    >
                                        Baixar Arquivo
                                    </button>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </x-filament::section>

            {{-- Modal de Visualização em Tela (Zoom para imagens e iframe para PDF) --}}
            <template x-if="previewFile">
                <div
                    class="rl-modal-backdrop"
                    @click.self="closePreview()"
                    @keydown.escape.window="closePreview()"
                >
                    <div class="rl-modal-panel">
                        <div class="rl-modal-header">
                            <div style="min-width:0;">
                                <div style="font-size:0.75rem; font-weight:700; color:#0d9488; text-transform:uppercase;">
                                    Paciente: <span x-text="previewFile.patientName"></span>
                                </div>
                                <div style="font-size:0.95rem; font-weight:600;" x-text="previewFile.fileName"></div>
                            </div>

                            <div style="display:flex; align-items:center; gap:0.45rem; flex-wrap:wrap;">
                                <template x-if="previewFile.mimeType !== 'application/pdf'">
                                    <div style="display:flex; align-items:center; gap:0.35rem;">
                                        <button type="button" class="rl-btn rl-btn-secondary rl-btn-sm" @click="zoomOut()" title="Diminuir zoom">- Zoom</button>
                                        <span style="font-size:0.8rem; font-weight:700; min-width:44px; text-align:center;" x-text="Math.round(zoomLevel * 100) + '%'"></span>
                                        <button type="button" class="rl-btn rl-btn-secondary rl-btn-sm" @click="zoomIn()" title="Aumentar zoom">+ Zoom</button>
                                        <button type="button" class="rl-btn rl-btn-secondary rl-btn-sm" @click="rotateRight()" title="Girar 90 graus">Girar 90°</button>
                                        <button type="button" class="rl-btn rl-btn-secondary rl-btn-sm" @click="resetView()">100%</button>
                                    </div>
                                </template>

                                <button type="button" class="rl-btn rl-btn-start rl-btn-sm" @click="downloadFile(previewFile)">
                                    Baixar
                                </button>
                                <button type="button" class="rl-btn rl-btn-stop rl-btn-sm" @click="closePreview()">
                                    Fechar
                                </button>
                            </div>
                        </div>

                        <div class="rl-modal-body">
                            <template x-if="previewFile.mimeType === 'application/pdf'">
                                <iframe
                                    :src="previewFile.blobUrl"
                                    style="width:100%; height:100%; border:none; border-radius:0.5rem; background:#ffffff;"
                                    title="Visualização de PDF"
                                ></iframe>
                            </template>

                            <template x-if="previewFile.mimeType !== 'application/pdf'">
                                <div style="overflow:auto; width:100%; height:100%; display:flex; align-items:center; justify-content:center;">
                                    <img
                                        :src="previewFile.blobUrl"
                                        :alt="previewFile.fileName"
                                        :style="'transform: scale(' + zoomLevel + ') rotate(' + rotationDeg + 'deg); transform-origin: center center; transition: transform 0.15s ease; max-width: 100%; max-height: 100%; object-fit: contain; border-radius: 0.35rem;'"
                                    >
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <script>
        function recepLinkReceiver(config) {
            return {
                activeGuicheId: config.initialGuicheId,
                guicheName: config.initialGuicheName,
                isReceiving: Boolean(config.initialIsReceiving),
                receivingUntilMs: config.initialReceivingUntil ? Date.parse(config.initialReceivingUntil) : null,
                remainingSeconds: 0,
                countdownTimer: null,
                wsStatus: 'disconnected',
                files: [],
                chunkBuffers: new Map(),
                previewFile: null,
                zoomLevel: 1,
                rotationDeg: 0,
                stoppingOnExpiry: false,

                init() {
                    window.addEventListener('receplink-session-started', (event) => {
                        const detail = Array.isArray(event.detail) ? event.detail[0] : event.detail;
                        this.startSession(detail);
                    });

                    window.addEventListener('receplink-session-stopped', () => {
                        this.teardownSession();
                    });

                    window.addEventListener('beforeunload', () => {
                        this.clearMemoryAndFiles();
                    });

                    if (this.isReceiving && this.activeGuicheId && this.receivingUntilMs) {
                        this.startSession({
                            guicheId: this.activeGuicheId,
                            guicheName: this.guicheName,
                            receivingUntil: new Date(this.receivingUntilMs).toISOString(),
                        });
                    }
                },

                startSession(detail) {
                    this.stoppingOnExpiry = false;
                    this.leaveChannel();

                    this.activeGuicheId = detail.guicheId;
                    this.guicheName = detail.guicheName || this.guicheName;
                    this.receivingUntilMs = detail.receivingUntil ? Date.parse(detail.receivingUntil) : (Date.now() + 600000);
                    this.isReceiving = true;

                    this.startCountdown();
                    this.subscribeChannel(this.activeGuicheId);
                },

                teardownSession() {
                    this.stopCountdown();
                    this.leaveChannel();
                    this.clearMemoryAndFiles();
                    this.isReceiving = false;
                    this.receivingUntilMs = null;
                    this.remainingSeconds = 0;
                    this.wsStatus = 'disconnected';
                },

                startCountdown() {
                    this.stopCountdown();
                    const tick = () => {
                        if (!this.receivingUntilMs) {
                            this.remainingSeconds = 0;
                            return;
                        }
                        const diff = Math.max(0, Math.floor((this.receivingUntilMs - Date.now()) / 1000));
                        this.remainingSeconds = diff;

                        if (diff <= 0 && this.isReceiving && !this.stoppingOnExpiry) {
                            this.stoppingOnExpiry = true;
                            this.teardownSession();
                            this.$wire.stopReceiving(true);
                        }
                    };

                    tick();
                    this.countdownTimer = setInterval(tick, 1000);
                },

                stopCountdown() {
                    if (this.countdownTimer) {
                        clearInterval(this.countdownTimer);
                        this.countdownTimer = null;
                    }
                },

                subscribeChannel(guicheId) {
                    if (!guicheId) return;

                    const connect = () => {
                        if (!window.Echo) {
                            this.wsStatus = 'connecting';
                            setTimeout(connect, 250);
                            return;
                        }

                        const pusherConn = window.Echo.connector?.pusher?.connection;
                        if (pusherConn) {
                            this.wsStatus = pusherConn.state === 'connected' ? 'connected' : 'connecting';
                            pusherConn.bind('connected', () => { this.wsStatus = 'connected'; });
                            pusherConn.bind('connecting', () => { this.wsStatus = 'connecting'; });
                            pusherConn.bind('unavailable', () => { this.wsStatus = 'error'; });
                            pusherConn.bind('disconnected', () => { this.wsStatus = 'disconnected'; });
                        }

                        window.Echo.private('guiche.' + guicheId)
                            .subscribed(() => {
                                this.wsStatus = 'connected';
                            })
                            .error(() => {
                                this.wsStatus = 'error';
                            })
                            .listen('.file.chunk.sent', (payload) => {
                                this.handleIncomingChunk(payload);
                            });
                    };

                    connect();
                },

                leaveChannel() {
                    if (window.Echo && this.activeGuicheId) {
                        try {
                            window.Echo.leave('guiche.' + this.activeGuicheId);
                        } catch (e) {
                            // ignora se ainda não conectado
                        }
                    }
                },

                handleIncomingChunk(payload) {
                    if (!this.isReceiving || !payload?.file_id) {
                        return;
                    }

                    const fileId = payload.file_id;
                    const chunkIndex = Number(payload.chunk_index);
                    const totalChunks = Number(payload.total_chunks);

                    let fileEntry = this.files.find((f) => f.fileId === fileId);

                    if (!fileEntry) {
                        const now = new Date();
                        fileEntry = {
                            fileId,
                            fileName: payload.file_name || 'documento',
                            mimeType: payload.mime_type || 'application/octet-stream',
                            patientName: payload.patient_name || 'Paciente',
                            fileSize: payload.file_size || null,
                            totalChunks,
                            receivedCount: 0,
                            progress: 0,
                            status: 'receiving',
                            blobUrl: null,
                            receivedAt: now.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit', second: '2-digit' }),
                        };
                        this.files.unshift(fileEntry);
                        this.chunkBuffers.set(fileId, new Array(totalChunks));
                    }

                    const buffer = this.chunkBuffers.get(fileId);
                    if (!buffer || fileEntry.status === 'ready') {
                        return;
                    }

                    if (!buffer[chunkIndex]) {
                        buffer[chunkIndex] = this.base64ToUint8Array(payload.chunk_data);
                        fileEntry.receivedCount += 1;
                        fileEntry.progress = Math.min(100, Math.round((fileEntry.receivedCount / totalChunks) * 100));
                    }

                    if (fileEntry.receivedCount === totalChunks) {
                        const blob = new Blob(buffer, { type: fileEntry.mimeType });
                        fileEntry.blobUrl = URL.createObjectURL(blob);
                        fileEntry.fileSize = blob.size;
                        fileEntry.progress = 100;
                        fileEntry.status = 'ready';

                        // Libera os pedaços brutos imediatamente da RAM mantendo apenas o Blob final
                        this.chunkBuffers.delete(fileId);
                    }
                },

                base64ToUint8Array(base64) {
                    let normalized = base64.replace(/-/g, '+').replace(/_/g, '/');
                    const pad = normalized.length % 4;
                    if (pad) {
                        normalized += '='.repeat(4 - pad);
                    }
                    const binaryString = atob(normalized);
                    const len = binaryString.length;
                    const bytes = new Uint8Array(len);
                    for (let i = 0; i < len; i++) {
                        bytes[i] = binaryString.charCodeAt(i);
                    }
                    return bytes;
                },

                clearMemoryAndFiles() {
                    this.previewFile = null;
                    this.resetView();

                    for (const file of this.files) {
                        if (file.blobUrl) {
                            URL.revokeObjectURL(file.blobUrl);
                            file.blobUrl = null;
                        }
                    }

                    this.files = [];
                    this.chunkBuffers.clear();
                },

                openPreview(file) {
                    if (!file?.blobUrl) return;
                    this.resetView();
                    this.previewFile = file;
                },

                closePreview() {
                    this.previewFile = null;
                    this.resetView();
                },

                downloadFile(file) {
                    if (!file?.blobUrl) return;
                    const a = document.createElement('a');
                    a.href = file.blobUrl;
                    a.download = file.fileName;
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                },

                zoomIn() {
                    this.zoomLevel = Math.min(3, Number((this.zoomLevel + 0.25).toFixed(2)));
                },

                zoomOut() {
                    this.zoomLevel = Math.max(0.5, Number((this.zoomLevel - 0.25).toFixed(2)));
                },

                rotateRight() {
                    this.rotationDeg = (this.rotationDeg + 90) % 360;
                },

                resetView() {
                    this.zoomLevel = 1;
                    this.rotationDeg = 0;
                },

                formattedTimer() {
                    const mins = String(Math.floor(this.remainingSeconds / 60)).padStart(2, '0');
                    const secs = String(this.remainingSeconds % 60).padStart(2, '0');
                    return `${mins}:${secs}`;
                },

                statusLabel() {
                    if (!this.isReceiving) return 'Desligado';
                    if (this.wsStatus === 'connected') return 'WebSocket Conectado';
                    if (this.wsStatus === 'error') return 'Erro de Conexão Reverb';
                    return 'Conectando Reverb...';
                },

                formatBytes(bytes) {
                    if (!bytes) return '';
                    if (bytes < 1024) return bytes + ' B';
                    if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
                    return (bytes / 1048576).toFixed(2) + ' MB';
                },
            };
        }
    </script>
</x-filament-panels::page>
