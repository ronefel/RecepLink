<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>RecepLink — {{ $guiche->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/patient.js'])
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased selection:bg-teal-100 selection:text-teal-900">
    <div
        x-data="recepLinkPatient({
            slug: @js($guiche->slug),
            guicheName: @js($guiche->name),
            isActive: @js((bool) $guiche->is_active),
            isReceiving: @js($isReceiving),
            receivingUntil: @js($receivingUntil),
            attendantName: @js($attendantName),
            chunkEndpoint: @js($chunkEndpoint),
            statusEndpoint: @js($statusEndpoint),
        })"
        x-init="init()"
        class="mx-auto flex min-h-screen w-full max-w-lg flex-col px-4 py-5"
    >
        {{-- Cabeçalho limpo RecepLink + Guichê + Atendente --}}
        <header class="rounded-2xl bg-gradient-to-br from-teal-700 to-teal-600 p-5 text-white shadow-md">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 backdrop-blur-xs">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <div>
                        <h1 class="text-xl font-extrabold tracking-tight leading-none">RecepLink</h1>
                        <p class="mt-0.5 text-xs text-teal-100">Envio seguro de pedidos médicos</p>
                    </div>
                </div>

                <span
                    class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold"
                    :class="isReceiving ? 'bg-emerald-400/25 text-white ring-1 ring-emerald-200/50' : 'bg-slate-900/30 text-teal-100'"
                >
                    <span
                        class="h-2 w-2 rounded-full"
                        :class="isReceiving ? 'bg-emerald-300 animate-pulse' : 'bg-amber-300'"
                    ></span>
                    <span x-text="isReceiving ? 'Aberto' : 'Aguardando'"></span>
                </span>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white/12 px-3.5 py-2.5 text-sm">
                <div>
                    <div class="text-[11px] uppercase tracking-wider text-teal-100/90">Guichê de Atendimento</div>
                    <div class="font-bold text-base leading-tight" x-text="guicheName"></div>
                    <div class="text-xs text-teal-100 mt-0.5" x-show="attendantName">
                        Atendente: <span class="font-semibold text-white" x-text="attendantName"></span>
                    </div>
                </div>

                <div x-show="isReceiving" x-cloak class="text-right">
                    <div class="text-[10px] uppercase tracking-wider text-teal-100/90">Tempo restante</div>
                    <div class="font-mono text-lg font-extrabold tabular-nums" x-text="formattedTimer()"></div>
                </div>
            </div>
        </header>

        {{-- Conteúdo Principal --}}
        <main class="mt-4 flex-1">
            {{-- Estado 1: Guichê Fechado / Expirado --}}
            <section
                x-show="!isReceiving"
                x-cloak
                class="rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-xs"
            >
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-amber-50 text-amber-600">
                    <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008zM21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>

                <h2 class="mt-4 text-lg font-bold text-slate-900">
                    Envio temporariamente pausado
                </h2>

                <p class="mt-2 text-sm leading-relaxed text-slate-600">
                    O <strong x-text="guicheName"></strong> não está recebendo arquivos no momento.
                    Solicite à atendente para liberar o envio.
                </p>

                <div class="mt-5 inline-flex items-center gap-2 rounded-full bg-teal-50 px-4 py-2 text-xs font-semibold text-teal-700">
                    <span class="h-2 w-2 rounded-full bg-teal-500 animate-ping"></span>
                    <span>Esta tela será liberada automaticamente assim que a atendente ativar o guichê</span>
                </div>

                <div class="mt-4">
                    <button
                        type="button"
                        @click="refreshStatusFromServer()"
                        class="text-xs font-semibold text-slate-500 underline underline-offset-2 hover:text-teal-700"
                    >
                        Verificar status agora
                    </button>
                </div>
            </section>

            {{-- Estado 2: Janela Ativa (Formulário de Envio) --}}
            <section
                x-show="isReceiving"
                x-cloak
                class="space-y-4"
            >
                {{-- Alerta de Erro --}}
                <div
                    x-show="errorMessage"
                    x-cloak
                    class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
                >
                    <p class="font-semibold">Não foi possível concluir</p>
                    <p class="mt-0.5 text-xs" x-text="errorMessage"></p>
                </div>

                {{-- Alerta de Sucesso --}}
                <div
                    x-show="successMessage"
                    x-cloak
                    class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900"
                >
                    <div class="flex items-start gap-3">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <div class="flex-1">
                            <p class="font-bold text-sm">Envio concluído!</p>
                            <p class="mt-0.5 text-xs text-emerald-800" x-text="successMessage"></p>
                            <button
                                type="button"
                                @click="resetForMoreFiles()"
                                class="mt-3 inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700"
                            >
                                Enviar mais documentos
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Card do Formulário --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-5">
                    {{-- Campo Nome do Paciente (com localStorage 30 min) --}}
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <label for="patient_name" class="block text-sm font-bold text-slate-800">
                                Nome do Paciente <span class="text-red-500">*</span>
                            </label>
                            <button
                                type="button"
                                x-show="rememberedName && patientName && !isSending"
                                @click="clearSavedPatientName()"
                                class="text-xs font-medium text-teal-700 hover:underline"
                            >
                                Trocar nome
                            </button>
                        </div>

                        <input
                            id="patient_name"
                            type="text"
                            x-model="patientName"
                            :disabled="isSending"
                            autocomplete="name"
                            placeholder="Digite o nome completo do paciente"
                            class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/25 disabled:bg-slate-100"
                        >
                        <p class="mt-1 text-[11px] text-slate-500" x-show="rememberedName">
                            Nome preenchido automaticamente (salvo neste aparelho por 30 min).
                        </p>
                    </div>

                    {{-- Botões de Seleção de Arquivos / Câmera --}}
                    <div>
                        <p class="text-sm font-bold text-slate-800 mb-2">
                            Pedidos Médicos e Documentos
                        </p>

                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <label
                                class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border-2 border-dashed border-teal-400 bg-teal-50/70 px-4 py-3.5 text-sm font-bold text-teal-800 transition hover:bg-teal-50 active:scale-[0.99]"
                                :class="isSending ? 'pointer-events-none opacity-50' : ''"
                            >
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                                </svg>
                                <span>Galeria / PDF</span>
                                <input
                                    type="file"
                                    multiple
                                    accept="application/pdf,image/jpeg,image/png,image/webp,image/heic,image/heif,.pdf,.jpg,.jpeg,.png,.webp,.heic,.heif"
                                    @change="handleFilesSelected($event)"
                                    class="hidden"
                                >
                            </label>

                            <label
                                class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border-2 border-teal-600 bg-white px-4 py-3.5 text-sm font-bold text-teal-700 transition hover:bg-teal-50 active:scale-[0.99]"
                                :class="isSending ? 'pointer-events-none opacity-50' : ''"
                            >
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z" />
                                </svg>
                                <span>Fotografar Pedido</span>
                                <input
                                    type="file"
                                    accept="image/*"
                                    capture="environment"
                                    @change="handleFilesSelected($event)"
                                    class="hidden"
                                >
                            </label>
                        </div>

                        <p class="mt-2 text-center text-[11px] text-slate-500">
                            Aceita múltiplos arquivos: PDF, JPG, PNG, WEBP e HEIC (fotos grandes são otimizadas automaticamente).
                        </p>
                    </div>

                    {{-- Lista de Arquivos Selecionados + Progresso Individual --}}
                    <div x-show="queue.length > 0" x-cloak class="space-y-2.5">
                        <div class="flex items-center justify-between text-xs font-semibold text-slate-600">
                            <span x-text="queue.length + (queue.length === 1 ? ' arquivo selecionado' : ' arquivos selecionados')"></span>
                            <span x-show="isSending" x-text="'Geral: ' + overallProgress + '%'"></span>
                        </div>

                        {{-- Barra de Progresso Geral --}}
                        <div x-show="isSending || overallProgress > 0" class="h-2.5 w-full overflow-hidden rounded-full bg-slate-200">
                            <div
                                class="h-full rounded-full bg-teal-600 transition-all duration-150"
                                :style="'width: ' + overallProgress + '%'"
                            ></div>
                        </div>

                        <ul class="space-y-2">
                            <template x-for="item in queue" :key="item.localId">
                                <li class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-semibold text-slate-800" x-text="item.name"></p>
                                            <div class="mt-0.5 flex items-center gap-2 text-xs text-slate-500">
                                                <span x-text="formatBytes(item.size)"></span>
                                                <span>&bull;</span>
                                                <span
                                                    :class="{
                                                        'text-emerald-700 font-semibold': item.status === 'done',
                                                        'text-teal-700 font-semibold': item.status === 'sending' || item.status === 'preparing',
                                                        'text-red-600 font-semibold': item.status === 'error',
                                                    }"
                                                    x-text="item.statusText"
                                                ></span>
                                            </div>
                                        </div>

                                        <button
                                            type="button"
                                            x-show="!isSending && item.status !== 'done'"
                                            @click="removeQueuedFile(item.localId)"
                                            class="rounded-lg p-1 text-slate-400 hover:bg-slate-200 hover:text-slate-700"
                                            title="Remover arquivo"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                            </svg>
                                        </button>

                                        <span
                                            x-show="item.status === 'done'"
                                            class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-emerald-100 text-emerald-700"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </span>
                                    </div>

                                    {{-- Barra de Progresso do Arquivo --}}
                                    <div x-show="item.status === 'preparing' || item.status === 'sending'" class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-200">
                                        <div
                                            class="h-full rounded-full bg-teal-500 transition-all duration-150"
                                            :style="'width: ' + item.progress + '%'"
                                        ></div>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>

                    {{-- Botão Principal de Envio --}}
                    <button
                        type="button"
                        @click="sendAllFiles()"
                        :disabled="isSending || !hasPendingFiles() || patientName.trim().length < 2"
                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-teal-600 px-5 py-3.5 text-base font-bold text-white shadow-sm transition hover:bg-teal-700 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-500"
                    >
                        <svg x-show="isSending" class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span x-text="isSending ? ('Enviando documentos... ' + overallProgress + '%') : 'Enviar para o ' + guicheName"></span>
                    </button>
                </div>
            </section>
        </main>

        {{-- Rodapé LGPD --}}
        <footer class="mt-6 pb-2 text-center text-xs text-slate-500">
            <div class="inline-flex items-center gap-1.5 font-semibold text-teal-800">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                </svg>
                <span>Privacidade LGPD — Zero Retenção</span>
            </div>
            <p class="mt-1">
                Seus documentos vão direto para a tela da recepção e não ficam salvos no servidor nem em aplicativos de mensagem.
            </p>
        </footer>
    </div>
</body>
</html>
