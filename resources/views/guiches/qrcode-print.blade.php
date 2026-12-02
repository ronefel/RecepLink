<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QR Code — {{ $guiche->name }} | RecepLink</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            padding: 24px 16px;
        }
        .toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 20px;
            background: #ffffff;
            padding: 10px 14px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
        }
        .size-label {
            font-size: 13px;
            font-weight: 600;
            color: #334155;
        }
        .size-select {
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #0f172a;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 16px;
            border-radius: 9px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            border: none;
            transition: background 0.15s ease;
        }
        .btn-primary {
            background: #0d9488;
            color: #ffffff;
        }
        .btn-primary:hover {
            background: #0f766e;
        }
        .btn-secondary {
            background: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
        }

        /* Tamanhos físicos reais para impressão em folha A4 */
        .print-guide {
            display: inline-block;
            padding: 3mm;
            border: 1px dashed #cbd5e1;
            border-radius: 4mm;
            background: #ffffff;
        }

        .card {
            background: #ffffff;
            border: 1.5px solid #0d9488;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.1);
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        /* Padrão: 10 x 15 cm (Display acrílico de mesa A6) */
        .card.size-sm {
            width: 100mm;
            min-height: 145mm;
        }
        .card.size-sm .card-header { padding: 14px 12px 12px; }
        .card.size-sm .brand { font-size: 19px; gap: 6px; }
        .card.size-sm .brand svg { width: 20px; height: 20px; }
        .card.size-sm .subtitle { font-size: 10px; margin-top: 3px; }
        .card.size-sm .guiche-badge { margin-top: 8px; padding: 4px 14px; font-size: 14px; }
        .card.size-sm .card-body { padding: 14px 14px 12px; }
        .card.size-sm .cta { font-size: 12.5px; margin-bottom: 10px; }
        .card.size-sm .qr-box { padding: 8px; border-radius: 12px; }
        .card.size-sm .qr-box svg { width: 46mm; height: 46mm; }
        .card.size-sm .steps { margin-top: 10px; padding: 8px 10px; font-size: 9.8px; line-height: 1.45; border-radius: 9px; }
        .card.size-sm .url-text { margin-top: 8px; font-size: 8.5px; }
        .card.size-sm .lgpd-footer { margin-top: 9px; padding-top: 8px; font-size: 8.8px; }

        /* Médio: 12 x 17 cm */
        .card.size-md {
            width: 120mm;
            min-height: 170mm;
        }
        .card.size-md .card-header { padding: 18px 16px 15px; }
        .card.size-md .brand { font-size: 22px; gap: 8px; }
        .card.size-md .brand svg { width: 24px; height: 24px; }
        .card.size-md .subtitle { font-size: 11px; margin-top: 4px; }
        .card.size-md .guiche-badge { margin-top: 10px; padding: 5px 18px; font-size: 16px; }
        .card.size-md .card-body { padding: 18px 18px 14px; }
        .card.size-md .cta { font-size: 14.5px; margin-bottom: 12px; }
        .card.size-md .qr-box { padding: 10px; border-radius: 14px; }
        .card.size-md .qr-box svg { width: 56mm; height: 56mm; }
        .card.size-md .steps { margin-top: 14px; padding: 10px 12px; font-size: 11px; line-height: 1.5; border-radius: 10px; }
        .card.size-md .url-text { margin-top: 10px; font-size: 9.5px; }
        .card.size-md .lgpd-footer { margin-top: 10px; padding-top: 10px; font-size: 9.5px; }

        /* Grande: A5 (14,8 x 21 cm) */
        .card.size-lg {
            width: 148mm;
            min-height: 205mm;
        }
        .card.size-lg .card-header { padding: 22px 20px 18px; }
        .card.size-lg .brand { font-size: 26px; gap: 9px; }
        .card.size-lg .brand svg { width: 28px; height: 28px; }
        .card.size-lg .subtitle { font-size: 12.5px; margin-top: 5px; }
        .card.size-lg .guiche-badge { margin-top: 12px; padding: 6px 20px; font-size: 18px; }
        .card.size-lg .card-body { padding: 22px 22px 18px; }
        .card.size-lg .cta { font-size: 16.5px; margin-bottom: 14px; }
        .card.size-lg .qr-box { padding: 12px; border-radius: 16px; }
        .card.size-lg .qr-box svg { width: 68mm; height: 68mm; }
        .card.size-lg .steps { margin-top: 16px; padding: 12px 14px; font-size: 12.5px; line-height: 1.55; border-radius: 12px; }
        .card.size-lg .url-text { margin-top: 12px; font-size: 10.5px; }
        .card.size-lg .lgpd-footer { margin-top: 12px; padding-top: 12px; font-size: 10.5px; }

        .card-header {
            background: linear-gradient(135deg, #0f766e 0%, #0d9488 100%);
            color: #ffffff;
        }
        .brand {
            display: inline-flex;
            align-items: center;
            font-weight: 800;
            letter-spacing: -0.02em;
        }
        .subtitle {
            opacity: 0.92;
        }
        .guiche-badge {
            display: inline-block;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.18);
            border: 1px solid rgba(255, 255, 255, 0.35);
            font-weight: 700;
            letter-spacing: 0.02em;
        }
        .card-body {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
        }
        .cta {
            font-weight: 700;
            color: #0f172a;
        }
        .qr-box {
            display: inline-flex;
            border: 1.5px dashed #5eead4;
            background: #ffffff;
        }
        .qr-box svg {
            display: block;
        }
        .steps {
            width: 100%;
            text-align: left;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #334155;
        }
        .steps strong {
            color: #0f766e;
        }
        .url-text {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            color: #64748b;
            word-break: break-all;
        }
        .lgpd-footer {
            width: 100%;
            border-top: 1px solid #e2e8f0;
            color: #0f766e;
            font-weight: 600;
        }
        @media print {
            @page {
                size: A4 portrait;
                margin: 12mm;
            }
            body {
                background: #ffffff;
                padding: 0;
                min-height: auto;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .toolbar {
                display: none !important;
            }
            .print-guide {
                border-color: #cbd5e1;
            }
            .card {
                box-shadow: none;
                page-break-inside: avoid;
                break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <label for="card-size" class="size-label">Tamanho da Placa:</label>
        <select id="card-size" class="size-select" onchange="document.getElementById('qr-card').className = 'card ' + this.value">
            <option value="size-sm" selected>10 × 15 cm (Display de Mesa — Padrão)</option>
            <option value="size-md">12 × 17 cm (Médio)</option>
            <option value="size-lg">A5 — 14,8 × 21 cm (Grande)</option>
        </select>

        <button type="button" class="btn btn-primary" onclick="window.print()">
            Imprimir Placa
        </button>
        <button type="button" class="btn btn-secondary" onclick="window.close()">
            Fechar
        </button>
    </div>

    <div class="print-guide">
        <main id="qr-card" class="card size-sm">
            <header class="card-header">
                <div class="brand">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>RecepLink</span>
                </div>
                <p class="subtitle">Envio instantâneo de pedidos médicos</p>
                <div class="guiche-badge">{{ $guiche->name }}</div>
            </header>

            <section class="card-body">
                <h1 class="cta">Aponte a câmera do celular para enviar seu pedido médico</h1>

                <div class="qr-box">
                    {!! $qrSvg !!}
                </div>

                <div class="steps">
                    <div><strong>1.</strong> Escaneie o QR Code com a câmera do celular.</div>
                    <div><strong>2.</strong> Informe seu nome e escolha o PDF ou tire foto.</div>
                    <div><strong>3.</strong> O documento chega na hora na recepção.</div>
                </div>

                <div class="url-text">{{ $publicUrl }}</div>

                <div class="lgpd-footer">
                    LGPD: envio direto sem WhatsApp e zero retenção no servidor.
                </div>
            </section>
        </main>
    </div>
</body>
</html>
