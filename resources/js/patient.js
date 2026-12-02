import Alpine from 'alpinejs';
import { createRecepLinkEcho } from './echo';

const CHUNK_SIZE_BYTES = 128 * 1024; // 128 KB
const MAX_CHUNKS_PER_FILE = 160; // ~20 MB
const COMPRESS_THRESHOLD_BYTES = 2 * 1024 * 1024; // 2 MB
const PATIENT_NAME_STORAGE_KEY = 'receplink_patient_name_v1';
const PATIENT_NAME_TTL_MS = 30 * 60 * 1000; // 30 minutos
const ALLOWED_MIME_TYPES = new Set([
    'application/pdf',
    'image/jpeg',
    'image/png',
    'image/webp',
]);

function generateUuidV4() {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return crypto.randomUUID();
    }

    const bytes = new Uint8Array(16);
    if (typeof crypto !== 'undefined' && typeof crypto.getRandomValues === 'function') {
        crypto.getRandomValues(bytes);
    } else {
        for (let i = 0; i < 16; i++) {
            bytes[i] = Math.floor(Math.random() * 256);
        }
    }

    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;

    const hex = Array.from(bytes, (b) => b.toString(16).padStart(2, '0')).join('');
    return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
}

function uint8ArrayToBase64(uint8Array) {
    let binary = '';
    const blockSize = 0x8000;
    for (let i = 0; i < uint8Array.length; i += blockSize) {
        const sub = uint8Array.subarray(i, i + blockSize);
        binary += String.fromCharCode.apply(null, sub);
    }
    return btoa(binary);
}

function inferMimeType(file) {
    if (file.type) {
        return file.type.toLowerCase();
    }
    const lower = (file.name || '').toLowerCase();
    if (lower.endsWith('.pdf')) return 'application/pdf';
    if (lower.endsWith('.jpg') || lower.endsWith('.jpeg')) return 'image/jpeg';
    if (lower.endsWith('.png')) return 'image/png';
    if (lower.endsWith('.webp')) return 'image/webp';
    if (lower.endsWith('.heic') || lower.endsWith('.heif')) return 'image/heic';
    return '';
}

function loadImageFromFile(file) {
    return new Promise((resolve, reject) => {
        const objectUrl = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => {
            URL.revokeObjectURL(objectUrl);
            resolve(img);
        };
        img.onerror = () => {
            URL.revokeObjectURL(objectUrl);
            reject(new Error('Não foi possível decodificar a imagem no navegador.'));
        };
        img.src = objectUrl;
    });
}

async function prepareFileForTransmission(file) {
    const mime = inferMimeType(file);
    const isPdf = mime === 'application/pdf';
    const isHeic = mime === 'image/heic' || mime === 'image/heif' || /\.(heic|heif)$/i.test(file.name || '');
    const isImage = mime.startsWith('image/') || isHeic;

    if (isPdf) {
        return {
            blob: file,
            fileName: file.name,
            mimeType: 'application/pdf',
            wasCompressed: false,
        };
    }

    if (!isImage) {
        throw new Error(`Formato não suportado (${file.name}). Envie PDF, JPG, PNG, WEBP ou foto da câmera.`);
    }

    // Imagens pesadas (> 2MB) ou HEIC/HEIF passam por conversão/compressão leve no canvas mantendo alta legibilidade médica
    if (file.size > COMPRESS_THRESHOLD_BYTES || isHeic || !ALLOWED_MIME_TYPES.has(mime)) {
        try {
            const img = await loadImageFromFile(file);
            const maxDimension = 2200;
            let width = img.naturalWidth || img.width;
            let height = img.naturalHeight || img.height;

            if (width > maxDimension || height > maxDimension) {
                const ratio = Math.min(maxDimension / width, maxDimension / height);
                width = Math.round(width * ratio);
                height = Math.round(height * ratio);
            }

            const canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;
            const ctx = canvas.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, width, height);
            ctx.drawImage(img, 0, 0, width, height);

            const compressedBlob = await new Promise((resolve, reject) => {
                canvas.toBlob(
                    (blob) => (blob ? resolve(blob) : reject(new Error('Falha ao comprimir imagem.'))),
                    'image/jpeg',
                    0.86,
                );
            });

            const cleanBase = (file.name || 'documento').replace(/\.[^.]+$/, '');
            return {
                blob: compressedBlob,
                fileName: `${cleanBase}.jpg`,
                mimeType: 'image/jpeg',
                wasCompressed: true,
            };
        } catch (err) {
            if (isHeic || !ALLOWED_MIME_TYPES.has(mime)) {
                throw new Error(
                    `Seu navegador não conseguiu converter a imagem HEIC (${file.name}). Tire a foto usando o botão "Fotografar Pedido" ou salve como JPG/PDF.`,
                );
            }
            // Se era JPG/PNG/WEBP > 2MB e o canvas falhou, envia fatiado diretamente
            return {
                blob: file,
                fileName: file.name,
                mimeType: mime,
                wasCompressed: false,
            };
        }
    }

    return {
        blob: file,
        fileName: file.name,
        mimeType: mime,
        wasCompressed: false,
    };
}

function recepLinkPatient(config) {
    return {
        slug: config.slug,
        guicheName: config.guicheName,
        isActive: Boolean(config.isActive),
        isReceiving: Boolean(config.isReceiving),
        receivingUntilMs: config.receivingUntil ? Date.parse(config.receivingUntil) : null,
        attendantName: config.attendantName || null,
        chunkEndpoint: config.chunkEndpoint,
        statusEndpoint: config.statusEndpoint,

        patientName: '',
        rememberedName: false,
        queue: [],
        isSending: false,
        overallProgress: 0,
        completedCount: 0,
        errorMessage: '',
        successMessage: '',
        remainingSeconds: 0,
        timerId: null,
        wsConnected: false,

        init() {
            this.loadSavedPatientName();
            this.startCountdown();
            this.listenGuicheStatus();

            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') {
                    this.refreshStatusFromServer();
                }
            });
        },

        loadSavedPatientName() {
            try {
                const raw = localStorage.getItem(PATIENT_NAME_STORAGE_KEY);
                if (!raw) return;
                const parsed = JSON.parse(raw);
                if (parsed?.name && parsed?.expiresAt && Date.now() < parsed.expiresAt) {
                    this.patientName = parsed.name;
                    this.rememberedName = true;
                } else {
                    localStorage.removeItem(PATIENT_NAME_STORAGE_KEY);
                }
            } catch {
                // localStorage indisponível (modo privado restrito)
            }
        },

        savePatientName(name) {
            try {
                localStorage.setItem(
                    PATIENT_NAME_STORAGE_KEY,
                    JSON.stringify({
                        name: name.trim(),
                        expiresAt: Date.now() + PATIENT_NAME_TTL_MS,
                    }),
                );
                this.rememberedName = true;
            } catch {
                // ignora erro de quota/storage
            }
        },

        clearSavedPatientName() {
            this.patientName = '';
            this.rememberedName = false;
            try {
                localStorage.removeItem(PATIENT_NAME_STORAGE_KEY);
            } catch {
                // ignora
            }
        },

        listenGuicheStatus() {
            const echo = createRecepLinkEcho();

            const pusherConn = echo.connector?.pusher?.connection;
            if (pusherConn) {
                this.wsConnected = pusherConn.state === 'connected';
                pusherConn.bind('connected', () => {
                    this.wsConnected = true;
                });
                pusherConn.bind('disconnected', () => {
                    this.wsConnected = false;
                });
            }

            echo.channel(`guiche-status.${this.slug}`).listen('.guiche.status.changed', (payload) => {
                this.applyStatusPayload(payload);
            });
        },

        async refreshStatusFromServer() {
            try {
                const res = await fetch(this.statusEndpoint, {
                    headers: { Accept: 'application/json' },
                });
                if (!res.ok) return;
                const data = await res.json();
                this.applyStatusPayload(data);
            } catch {
                // silencioso em queda momentânea de rede
            }
        },

        applyStatusPayload(payload) {
            if (!payload) return;
            this.guicheName = payload.guiche_name || this.guicheName;
            this.isActive = Boolean(payload.is_active);
            this.isReceiving = Boolean(payload.is_receiving);
            this.attendantName = payload.attendant_name || null;
            this.receivingUntilMs = payload.receiving_until ? Date.parse(payload.receiving_until) : null;

            if (this.isReceiving) {
                this.errorMessage = '';
            }
            this.updateRemainingSeconds();
        },

        startCountdown() {
            if (this.timerId) clearInterval(this.timerId);
            this.updateRemainingSeconds();
            this.timerId = setInterval(() => {
                this.updateRemainingSeconds();
            }, 1000);
        },

        updateRemainingSeconds() {
            if (!this.isReceiving || !this.receivingUntilMs) {
                this.remainingSeconds = 0;
                return;
            }
            const diff = Math.max(0, Math.floor((this.receivingUntilMs - Date.now()) / 1000));
            this.remainingSeconds = diff;
            if (diff <= 0) {
                this.isReceiving = false;
                this.receivingUntilMs = null;
            }
        },

        formattedTimer() {
            const mins = String(Math.floor(this.remainingSeconds / 60)).padStart(2, '0');
            const secs = String(this.remainingSeconds % 60).padStart(2, '0');
            return `${mins}:${secs}`;
        },

        handleFilesSelected(event) {
            this.errorMessage = '';
            this.successMessage = '';

            const selected = Array.from(event.target.files || []);
            if (!selected.length) return;

            for (const file of selected) {
                this.queue.push({
                    localId: generateUuidV4(),
                    rawFile: file,
                    name: file.name || 'foto-pedido.jpg',
                    size: file.size,
                    progress: 0,
                    status: 'pending', // pending | preparing | sending | done | error
                    statusText: 'Pronto para enviar',
                });
            }

            event.target.value = '';
        },

        removeQueuedFile(localId) {
            if (this.isSending) return;
            this.queue = this.queue.filter((item) => item.localId !== localId);
        },

        async sendAllFiles() {
            this.errorMessage = '';
            this.successMessage = '';

            const trimmedName = this.patientName.trim();
            if (trimmedName.length < 2) {
                this.errorMessage = 'Por favor, informe o nome do paciente antes de enviar.';
                return;
            }

            const pendingItems = this.queue.filter((item) => item.status === 'pending' || item.status === 'error');
            if (pendingItems.length === 0) {
                this.errorMessage = 'Selecione ao menos um arquivo ou tire uma foto do pedido médico.';
                return;
            }

            if (!this.isReceiving) {
                this.errorMessage = `O ${this.guicheName} não está recebendo arquivos no momento.`;
                return;
            }

            // Salva nome do paciente no localStorage por 30 minutos
            this.savePatientName(trimmedName);

            this.isSending = true;
            this.overallProgress = 0;
            this.completedCount = 0;

            let sentFilesInBatch = 0;
            const failedFiles = [];
            let guicheClosedDuringBatch = false;

            try {
                for (let idx = 0; idx < pendingItems.length; idx++) {
                    const item = pendingItems[idx];

                    try {
                        item.status = 'preparing';
                        item.statusText = 'Preparando arquivo...';
                        item.progress = 2;

                        const prepared = await prepareFileForTransmission(item.rawFile);
                        const totalSize = prepared.blob.size;
                        const totalChunks = Math.max(1, Math.ceil(totalSize / CHUNK_SIZE_BYTES));

                        if (totalChunks > MAX_CHUNKS_PER_FILE) {
                            throw new Error(`O arquivo "${item.name}" excede o limite máximo de 20 MB.`);
                        }

                        const fileId = generateUuidV4();
                        item.name = prepared.fileName;
                        item.size = totalSize;
                        item.status = 'sending';
                        item.statusText = prepared.wasCompressed
                            ? 'Otimizado — enviando...'
                            : 'Enviando...';

                        for (let chunkIndex = 0; chunkIndex < totalChunks; chunkIndex++) {
                            const start = chunkIndex * CHUNK_SIZE_BYTES;
                            const end = Math.min(totalSize, start + CHUNK_SIZE_BYTES);
                            const slice = prepared.blob.slice(start, end);
                            const arrayBuffer = await slice.arrayBuffer();
                            const chunkBase64 = uint8ArrayToBase64(new Uint8Array(arrayBuffer));

                            await this.postChunkWithRetry({
                                file_id: fileId,
                                file_name: prepared.fileName,
                                mime_type: prepared.mimeType,
                                patient_name: trimmedName,
                                chunk_index: chunkIndex,
                                total_chunks: totalChunks,
                                chunk_data: chunkBase64,
                                file_size: totalSize,
                            });

                            const filePct = Math.round(((chunkIndex + 1) / totalChunks) * 100);
                            item.progress = filePct;
                            item.statusText = `Enviando ${chunkIndex + 1}/${totalChunks} (${filePct}%)`;

                            const batchPct = Math.round(
                                ((idx + (chunkIndex + 1) / totalChunks) / pendingItems.length) * 100,
                            );
                            this.overallProgress = Math.min(100, batchPct);
                        }

                        item.status = 'done';
                        item.progress = 100;
                        item.statusText = 'Recebido pela atendente!';
                        sentFilesInBatch += 1;
                        this.completedCount = sentFilesInBatch;
                    } catch (fileErr) {
                        item.status = 'error';
                        item.statusText = fileErr?.message || 'Falha no envio';
                        failedFiles.push({
                            name: item.name,
                            reason: item.statusText,
                        });

                        const batchPct = Math.round(((idx + 1) / pendingItems.length) * 100);
                        this.overallProgress = Math.min(100, batchPct);

                        if (fileErr?.code === 'GUICHE_CLOSED') {
                            guicheClosedDuringBatch = true;
                            this.errorMessage = fileErr.message;
                            break;
                        }
                    }
                }

                if (sentFilesInBatch > 0 && failedFiles.length === 0) {
                    this.overallProgress = 100;
                    this.successMessage =
                        sentFilesInBatch === 1
                            ? 'Documento enviado com sucesso! A atendente já pode visualizar na tela dela.'
                            : `${sentFilesInBatch} documentos enviados com sucesso para o ${this.guicheName}!`;
                } else if (sentFilesInBatch > 0 && failedFiles.length > 0) {
                    this.successMessage =
                        sentFilesInBatch === 1
                            ? `1 documento foi enviado com sucesso para o ${this.guicheName}.`
                            : `${sentFilesInBatch} documentos foram enviados com sucesso para o ${this.guicheName}.`;

                    if (!guicheClosedDuringBatch) {
                        const failedNames = failedFiles.map((f) => f.name).join(', ');
                        this.errorMessage =
                            failedFiles.length === 1
                                ? `Não foi possível enviar "${failedNames}": ${failedFiles[0].reason}`
                                : `Não foi possível enviar ${failedFiles.length} arquivos (${failedNames}). Você pode tentar reenviar apenas os que falharam.`;
                    }
                } else if (failedFiles.length > 0 && !guicheClosedDuringBatch) {
                    this.errorMessage =
                        failedFiles.length === 1
                            ? failedFiles[0].reason
                            : `Falha ao enviar ${failedFiles.length} arquivos. Verifique os detalhes em cada item e tente novamente.`;
                }
            } finally {
                this.isSending = false;
            }
        },

        async postChunkWithRetry(payload, attempt = 0) {
            const response = await fetch(this.chunkEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: JSON.stringify(payload),
            });

            if (response.ok) {
                return response.json();
            }

            let data = null;
            try {
                data = await response.json();
            } catch {
                // resposta não-JSON
            }

            if (response.status === 423) {
                this.isReceiving = false;
                this.receivingUntilMs = null;
                const closedError = new Error(data?.message || `O ${this.guicheName} encerrou o recebimento.`);
                closedError.code = 'GUICHE_CLOSED';
                throw closedError;
            }

            if (response.status === 422) {
                const firstError = data?.errors ? Object.values(data.errors)[0]?.[0] : null;
                throw new Error(firstError || data?.message || 'Arquivo rejeitado pela validação de segurança.');
            }

            if ((response.status === 429 || response.status >= 500) && attempt < 2) {
                await new Promise((r) => setTimeout(r, 400 * (attempt + 1)));
                return this.postChunkWithRetry(payload, attempt + 1);
            }

            throw new Error(data?.message || `Falha na transmissão (HTTP ${response.status}).`);
        },

        resetForMoreFiles() {
            this.queue = [];
            this.overallProgress = 0;
            this.completedCount = 0;
            this.successMessage = '';
            this.errorMessage = '';
        },

        hasPendingFiles() {
            return this.queue.some((i) => i.status === 'pending' || i.status === 'error');
        },

        allDone() {
            return this.queue.length > 0 && this.queue.every((i) => i.status === 'done');
        },

        formatBytes(bytes) {
            if (!bytes) return '';
            if (bytes < 1024) return `${bytes} B`;
            if (bytes < 1048576) return `${(bytes / 1024).toFixed(1)} KB`;
            return `${(bytes / 1048576).toFixed(2)} MB`;
        },
    };
}

window.recepLinkPatient = recepLinkPatient;
window.Alpine = Alpine;
Alpine.start();
