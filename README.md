# RecepLink

Sistema web de transferência instantânea de pedidos médicos e documentos para recepção de clínicas por guichê, criado para substituir o uso de WhatsApp com foco estrito em **privacidade (LGPD)** e **zero retenção de arquivos no servidor**.

---

## Princípio Arquitetural (Zero-Storage / LGPD)

- **Nenhum arquivo ou pedaço de arquivo é gravado em disco (`storage/`) ou no banco de dados (`SQLite`).**
- O banco SQLite armazena apenas usuários, guichês e o controle da janela temporária de recebimento (`receiving_until`).
- No navegador do paciente, cada arquivo é fatiado em pedaços (*chunks*) de **128 KB**, enviados via `POST /api/guiche/{slug}/chunk` e retransmitidos imediatamente pelo backend usando **`ShouldBroadcastNow`** (sem passar pela fila de jobs) através do **Laravel Reverb** (codificados em Base64 URL-safe para evitar expansão de barras `/` no protocolo Pusher/Reverb).
- No navegador da atendente, os chunks são remontados exclusivamente na **memória RAM** (`Uint8Array` → `Blob` → `URL.createObjectURL`).
- Ao encerrar os **10 minutos**, ao clicar em **Desligar Recebimento** ou ao fechar/recarregar a aba, todos os objetos são descartados com `URL.revokeObjectURL()` e a memória é limpa.

---

## Stack Tecnológica

- **Backend:** Laravel 13 (PHP 8.3+)
- **Painel Admin e da Atendente:** Filament v5
- **Banco de Dados:** SQLite
- **Tempo Real / WebSockets:** Laravel Reverb + Laravel Echo (`pusher-js`)
- **Frontend Público (Mobile-First):** Blade + Alpine.js + Tailwind CSS v4 + Vite
- **QR Code:** `bacon/bacon-qr-code` (SVG vetorial inline, sem arquivos em disco)

---

## Funcionalidades

### 1. Administração (Perfil `admin` — Filament v5)
- **Gestão de Guichês (`/admin/guiches`):** cadastro com `name`, `slug`, `is_active`, atendente vinculada e status em tempo real da janela de recebimento.
- **QR Code por Guichê:** modal de visualização com link copiável para `/guiche/{slug}` e layout de impressão em tamanho físico real sobre folha A4 (**10 × 15 cm**, **12 × 17 cm** ou **A5**) pronto para display acrílico de balcão.
- **Gestão de Usuários (`/admin/users`):** controle de contas com perfis `admin` e `atendente`.

### 2. Painel da Atendente (`/admin/receber-arquivos`)
- Seleção do guichê de atendimento e botão **Ligar Recebimento (10 min)** com cronômetro regressivo visível (`10:00` → `00:00`).
- Escuta do canal privado autenticado `private-guiche.{id}` via Laravel Echo.
- Cards em tempo real com nome do paciente e barra de progresso de recebimento (`0%` a `100%`).
- Após remontagem em RAM:
  - **Visualizar na Tela:** modal com zoom (`50%` a `300%`) e rotação (`90°`) para imagens (`JPG`, `PNG`, `WEBP`) e visualizador integrado (`<iframe>`) para `PDF`.
  - **Baixar Arquivo:** download direto da memória RAM.
- **Desligar Recebimento e Limpar Memória:** fecha a janela no backend, bloqueia imediatamente a tela do paciente via Reverb e limpa a RAM da atendente.

### 3. Tela Pública do Paciente (`/guiche/{slug}`)
- Layout mobile-first com identificação do **RecepLink**, do guichê e da atendente responsável.
- Escuta automática do canal público `guiche-status.{slug}`: libera o formulário instantaneamente quando a atendente ativa os 10 minutos e bloqueia quando encerrado/expirado.
- **Nome do Paciente:** salvo em `localStorage` por **30 minutos** para facilitar envios consecutivos.
- **Upload Múltiplo e Câmera:** suporte a `PDF`, `JPG`, `PNG`, `WEBP` e `HEIC`, com botão dedicado para abrir a câmera traseira (`capture="environment"`).
- Compressão leve via `<canvas>` para imagens acima de 2 MB ou HEIC mantendo alta legibilidade de textos médicos.
- Barras de progresso por arquivo e geral, com **isolamento de erros por arquivo** (uma falha em um item não impede o envio dos demais do lote).

---

## Segurança e Validações

- `POST /api/guiche/{slug}/chunk`:
  - Valida se o guichê existe, está ativo e possui `receiving_until > now()` (retorna HTTP `423` caso fechado).
  - Whitelist estrita de MIME types: `application/pdf`, `image/jpeg`, `image/png`, `image/webp`.
  - Limite máximo de **256 KB** decodificados por chunk e **160 chunks** por arquivo (~20 MB).
  - Rate limiting calibrado (`guiche-chunks`: 600 req/min por IP + guichê) para rajadas legítimas de chunks.
- Canal privado `private-guiche.{id}` autorizado em `routes/channels.php` exclusivamente para a atendente logada vinculada àquele guichê.
- `REVERB_MAX_REQUEST_SIZE` e `REVERB_APP_MAX_MESSAGE_SIZE` configurados para **1 MB (`1048576`)**.

---

## Pré-requisitos

- PHP 8.3+ com extensões `pdo_sqlite`, `sqlite3`, `mbstring`, `intl`, `openssl`, `xml`, `curl`, `zip`
- Composer 2+
- Node.js 20+ e npm

---

## Instalação

```bash
# 1. Instalar dependências PHP e JS
composer install
npm install

# 2. Configurar ambiente (caso ainda não exista .env)
cp .env.example .env
php artisan key:generate

# 3. Criar banco SQLite, rodar migrations e popular dados iniciais
touch database/database.sqlite
php artisan migrate --seed

# 4. Compilar assets de frontend
npm run build
```

---

## Como Executar

Abra **dois terminais** na raiz do projeto:

### Terminal 1 — Servidor Laravel Reverb (WebSockets)
```bash
php artisan reverb:start --debug
```

### Terminal 2 — Servidor Web Laravel
```bash
php artisan serve --host=0.0.0.0 --port=8000
```

*(Opcional) Para desenvolvimento com hot-reload do Vite, execute `npm run dev` em um terceiro terminal.*

### Testando pelo celular na mesma rede Wi-Fi
Ao iniciar o servidor com `--host=0.0.0.0`, acesse o sistema usando o IP local da máquina (ex.: `http://192.168.0.10:8000`). O cliente Echo resolve automaticamente o host WebSocket para o mesmo `hostname` da página (`ws://192.168.0.10:8080`). Para que os QR Codes gerados já apontem para o IP da rede local, ajuste `APP_URL` no `.env`.

---

## Credenciais de Teste (Seeder)

| Perfil | E-mail | Senha | Acesso |
|---|---|---|---|
| **Administrador** | `admin@receplink.local` | `password` | `/admin/guiches`, `/admin/users` e `/admin/receber-arquivos` |
| **Atendente** | `atendente@receplink.local` | `password` | `/admin/receber-arquivos` (vinculada ao `Guichê 01`) |

Guichês criados pelo seeder:
- `Guichê 01` → `/guiche/guiche-01`
- `Guichê 02` → `/guiche/guiche-02`

---

## Testes Automatizados

Execute a suíte PHPUnit (valida `ShouldBroadcastNow`, zero gravação em disco/fila, whitelist MIME, limites de tamanho, Base64 URL-safe sem expansão de barras, permissões `admin`/`atendente`, página Livewire da atendente e autorização do canal privado `/broadcasting/auth`):

```bash
php artisan test
```

---

## Estrutura Principal do Projeto

```text
app/
├── Events/
│   ├── FileChunkSent.php              # Broadcast instantâneo de chunks (private-guiche.{id})
│   └── GuicheStatusChanged.php        # Status em tempo real do guichê (guiche-status.{slug})
├── Filament/
│   ├── Pages/
│   │   └── ReceberArquivos.php        # Painel da atendente (timer 10 min + sessão)
│   └── Resources/
│       ├── Guiches/                   # CRUD de Guichês + modal QR Code
│       └── Users/                     # CRUD de Usuários (admin / atendente)
├── Http/
│   ├── Controllers/
│   │   ├── Api/ChunkController.php    # Endpoint zero-storage POST /api/guiche/{slug}/chunk
│   │   ├── GuicheQrPrintController.php
│   │   └── PublicGuicheController.php
│   └── Requests/
│       └── StoreChunkRequest.php      # Validação estrita de MIME, tamanho e índice
├── Models/
│   ├── Guiche.php
│   └── User.php
└── Services/
    └── QrCodeService.php              # Gerador SVG inline
resources/
├── js/
│   ├── echo.js                        # Cliente Laravel Echo / Reverb
│   └── patient.js                     # Chunking 128KB, compressão canvas e fila resiliente
└── views/
    ├── filament/
    │   ├── guiches/qrcode-modal.blade.php
    │   └── pages/receber-arquivos.blade.php
    ├── guiche/public.blade.php        # Tela mobile-first do paciente
    └── guiches/qrcode-print.blade.php # Placa pronta para impressão (10×15, 12×17, A5)
routes/
├── api.php
├── channels.php
└── web.php
```
