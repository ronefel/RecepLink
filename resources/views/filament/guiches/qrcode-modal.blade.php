<style>
    .rl-qr-wrap {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 1rem;
        padding: 0.5rem 0;
    }
    .rl-qr-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.3rem 0.85rem;
        border-radius: 999px;
        background: rgba(13, 148, 136, 0.14);
        color: #0f766e;
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
    }
    .dark .rl-qr-badge {
        background: rgba(20, 184, 166, 0.18);
        color: #5eead4;
    }
    .rl-qr-box {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 1rem;
        background: #ffffff;
        border-radius: 1rem;
        border: 1px solid rgba(148, 163, 184, 0.35);
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.12);
    }
    .rl-qr-box svg {
        display: block;
        width: 240px;
        height: 240px;
    }
    .rl-qr-desc {
        margin: 0;
        font-size: 0.82rem;
        line-height: 1.45;
        color: #475569;
        max-width: 340px;
    }
    .dark .rl-qr-desc {
        color: #94a3b8;
    }
    .rl-qr-url {
        width: 100%;
        padding: 0.55rem 0.8rem;
        border-radius: 0.6rem;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        color: #334155;
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 0.78rem;
        word-break: break-all;
        user-select: all;
    }
    .dark .rl-qr-url {
        background: rgba(30, 41, 59, 0.85);
        border-color: rgba(71, 85, 105, 0.6);
        color: #e2e8f0;
    }
    .rl-qr-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: center;
        gap: 0.65rem;
        width: 100%;
        padding-top: 0.25rem;
    }
    .rl-qr-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        padding: 0.6rem 1rem;
        border-radius: 0.6rem;
        font-size: 0.85rem;
        font-weight: 600;
        text-decoration: none;
        transition: background 0.15s ease, border-color 0.15s ease;
        cursor: pointer;
    }
    .rl-qr-btn svg {
        width: 16px;
        height: 16px;
        flex-shrink: 0;
    }
    .rl-qr-btn-primary {
        background: #0d9488;
        color: #ffffff;
        border: 1px solid #0d9488;
    }
    .rl-qr-btn-primary:hover {
        background: #0f766e;
        border-color: #0f766e;
    }
    .rl-qr-btn-secondary {
        background: transparent;
        color: #334155;
        border: 1px solid #cbd5e1;
    }
    .rl-qr-btn-secondary:hover {
        background: #f8fafc;
    }
    .dark .rl-qr-btn-secondary {
        color: #e2e8f0;
        border-color: #475569;
    }
    .dark .rl-qr-btn-secondary:hover {
        background: rgba(51, 65, 85, 0.5);
    }
</style>

<div class="rl-qr-wrap">
    <div class="rl-qr-badge">
        <span>RecepLink</span>
        <span>&bull;</span>
        <span>{{ $guiche->name }}</span>
    </div>

    <div class="rl-qr-box">
        {!! $qrSvg !!}
    </div>

    <p class="rl-qr-desc">
        Aponte a câmera do celular para enviar pedidos médicos direto para este guichê (sem WhatsApp e sem retenção de arquivos).
    </p>

    <div class="rl-qr-url">
        {{ $publicUrl }}
    </div>

    <div class="rl-qr-actions">
        <a
            href="{{ $printUrl }}"
            target="_blank"
            rel="noopener"
            class="rl-qr-btn rl-qr-btn-primary"
        >
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2m-10 0h8v4H8v-4z" />
            </svg>
            <span>Imprimir Placa de Mesa</span>
        </a>

        <a
            href="{{ $publicUrl }}"
            target="_blank"
            rel="noopener"
            class="rl-qr-btn rl-qr-btn-secondary"
        >
            <span>Abrir Tela do Paciente</span>
        </a>
    </div>
</div>
