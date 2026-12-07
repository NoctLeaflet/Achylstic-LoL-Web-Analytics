import { toCanvas } from 'html-to-image';

// "Simpan sebagai gambar" on the recap page: the card is drawn on a canvas in the browser, then saved
// as PNG, JPG or a short WebM clip. Nothing is sent to the server.
const BACKGROUND = '#020617';
const VIDEO_SECONDS = 4;
const VIDEO_FPS = 30;

function download(blob, name) {
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = name;
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(url), 10_000);
}

function canvasBlob(canvas, type, quality) {
    return new Promise((resolve, reject) => canvas.toBlob((blob) => (blob ? resolve(blob) : reject(new Error('empty'))), type, quality));
}

function pickVideoType() {
    if (typeof MediaRecorder === 'undefined') {
        return null;
    }

    return ['video/webm;codecs=vp9', 'video/webm;codecs=vp8', 'video/webm'].find((type) => MediaRecorder.isTypeSupported(type)) ?? null;
}

// The card slowly zooms in with a light sweep over it: the card itself is still, so this is the "motion".
async function recordClip(card, type) {
    const width = card.width - (card.width % 2);
    const height = card.height - (card.height % 2);
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const context = canvas.getContext('2d');

    const recorder = new MediaRecorder(canvas.captureStream(VIDEO_FPS), { mimeType: type, videoBitsPerSecond: 6_000_000 });
    const chunks = [];
    recorder.ondataavailable = (event) => event.data.size > 0 && chunks.push(event.data);
    const stopped = new Promise((resolve) => (recorder.onstop = resolve));

    const frames = VIDEO_SECONDS * VIDEO_FPS;
    recorder.start();

    for (let frame = 0; frame <= frames; frame++) {
        const t = frame / frames;
        const ease = 1 - Math.pow(1 - t, 3);
        const scale = 1 + 0.04 * ease;

        context.fillStyle = BACKGROUND;
        context.fillRect(0, 0, width, height);
        context.save();
        context.globalAlpha = Math.min(t * 6, 1);
        context.translate(width / 2, height / 2);
        context.scale(scale, scale);
        context.drawImage(card, -width / 2, -height / 2, width, height);
        context.restore();

        // Light sweep from left to right in the middle of the clip.
        const sweep = (t - 0.25) / 0.5;
        if (sweep > 0 && sweep < 1) {
            const x = -width * 0.3 + sweep * width * 1.6;
            const gradient = context.createLinearGradient(x, 0, x + width * 0.3, height * 0.3);
            gradient.addColorStop(0, 'rgba(255,255,255,0)');
            gradient.addColorStop(0.5, 'rgba(255,255,255,0.16)');
            gradient.addColorStop(1, 'rgba(255,255,255,0)');
            context.fillStyle = gradient;
            context.fillRect(0, 0, width, height);
        }

        await new Promise((resolve) => setTimeout(resolve, 1000 / VIDEO_FPS));
    }

    recorder.stop();
    await stopped;

    return new Blob(chunks, { type: 'video/webm' });
}

// All cards on one sheet: a title, then the cards in a grid of three columns.
function composeSheet(canvases, title, maxWidth) {
    const columns = Math.min(3, canvases.length);
    const cell = canvases[0].width;
    const gap = Math.round(cell * 0.04);
    const margin = gap * 2;
    const head = title ? Math.round(cell * 0.2) : 0;
    const rows = Math.ceil(canvases.length / columns);
    const rowHeights = Array.from({ length: rows }, (_, row) => Math.max(...canvases.slice(row * columns, row * columns + columns).map((c) => Math.round(c.height * (cell / c.width)))));

    let width = margin * 2 + columns * cell + (columns - 1) * gap;
    let height = margin * 2 + head + rowHeights.reduce((sum, h) => sum + h, 0) + (rows - 1) * gap;
    const scale = Math.min(1, maxWidth / width);
    width = Math.round((width * scale) / 2) * 2;
    height = Math.round((height * scale) / 2) * 2;

    const sheet = document.createElement('canvas');
    sheet.width = width;
    sheet.height = height;
    const context = sheet.getContext('2d');
    context.scale(scale, scale);

    context.fillStyle = BACKGROUND;
    context.fillRect(0, 0, width / scale, height / scale);

    if (title) {
        context.fillStyle = '#e2e8f0';
        context.textAlign = 'center';
        context.textBaseline = 'middle';
        context.font = `800 ${Math.round(cell * 0.07)}px sans-serif`;
        context.fillText(title, (width / scale) / 2, margin + head / 2);
    }

    let y = margin + head;
    canvases.forEach((canvas, index) => {
        const column = index % columns;
        const row = Math.floor(index / columns);

        if (column === 0 && row > 0) {
            y += rowHeights[row - 1] + gap;
        }

        context.drawImage(canvas, margin + column * (cell + gap), y, cell, Math.round(canvas.height * (cell / canvas.width)));
    });

    return sheet;
}
export function registerRecapExport(Alpine) {
    Alpine.data('recapExport', (name) => ({
        busy: null,
        error: '',
        videoType: pickVideoType(),

        // Saves one card (the element) or, without one, every card of the page ([data-save-card]).
        // Several cards become ONE file: a sheet with all the cards in a grid.
        async save(format, only = null) {
            if (this.busy) {
                return;
            }

            const elements = only ? [only] : [...this.$root.querySelectorAll('[data-save-card]')];
            this.busy = only ? `${format}:one` : format;
            this.error = '';

            try {
                const canvases = [];

                for (const element of elements) {
                    canvases.push(await toCanvas(element, {
                        pixelRatio: 2,
                        backgroundColor: BACKGROUND,
                        cacheBust: true,
                        filter: (node) => !(node instanceof HTMLElement && node.hasAttribute('data-save-ignore')),
                    }));
                }

                // A video of a huge sheet would be too heavy, so it is made smaller.
                const canvas = canvases.length > 1
                    ? composeSheet(canvases, this.$root.dataset.sheetTitle ?? '', format === 'webm' ? 1600 : 4000)
                    : canvases[0];

                if (format === 'webm') {
                    download(await recordClip(canvas, this.videoType), `${name}.webm`);
                } else if (format === 'jpg') {
                    download(await canvasBlob(canvas, 'image/jpeg', 0.92), `${name}.jpg`);
                } else {
                    download(await canvasBlob(canvas, 'image/png'), `${name}.png`);
                }
            } catch {
                this.error = 'Gambar gagal dibuat. Coba lagi, atau ambil screenshot kartunya.';
            } finally {
                this.busy = null;
            }
        },
    }));
}