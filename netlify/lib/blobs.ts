import crypto from 'node:crypto';
import { getStore } from '@netlify/blobs';

const MAX_BYTES = 2 * 1024 * 1024; // 2 MB

export interface ValidatedPhoto {
    buffer: ArrayBuffer;
    ext: 'jpg' | 'png';
    mime: 'image/jpeg' | 'image/png';
}

/**
 * Validate uploaded image file: max 2 MB, JPG/PNG by MIME and magic bytes.
 */
export async function validatePhotoFile(file: File): Promise<{ ok: true; data: ValidatedPhoto } | { ok: false; error: string }> {
    if (file.size === 0) {
        return { ok: false, error: 'File foto kosong.' };
    }
    if (file.size > MAX_BYTES) {
        return { ok: false, error: 'Ukuran setiap foto maksimal 2 MB.' };
    }
    if (!['image/jpeg', 'image/png'].includes(file.type)) {
        return { ok: false, error: 'Format foto harus JPG atau PNG.' };
    }

    const buffer = await file.arrayBuffer();
    const bytes = new Uint8Array(buffer.slice(0, 8));

    const isJpeg = bytes[0] === 0xff && bytes[1] === 0xd8 && bytes[2] === 0xff;
    const isPng = bytes[0] === 0x89 && bytes[1] === 0x50 && bytes[2] === 0x4e && bytes[3] === 0x47;

    if (!isJpeg && !isPng) {
        return { ok: false, error: 'Tipe MIME/isi file foto tidak valid (harus JPG atau PNG).' };
    }

    return {
        ok: true,
        data: {
            buffer,
            ext: isJpeg ? 'jpg' : 'png',
            mime: isJpeg ? 'image/jpeg' : 'image/png',
        },
    };
}

export async function savePhotoBlob(reportId: number, photo: ValidatedPhoto): Promise<string> {
    const key = `reports/${reportId}/${crypto.randomUUID()}.${photo.ext}`;
    const store = getStore('report-photos');
    await store.set(key, photo.buffer, {
        metadata: { contentType: photo.mime },
    });
    return key;
}

export async function readPhotoBlob(key: string): Promise<{ data: ArrayBuffer; contentType: string } | null> {
    const store = getStore('report-photos');
    const entry = await store.getWithMetadata(key, { type: 'arrayBuffer' });
    if (!entry) return null;
    const contentType = (entry.metadata?.contentType as string | undefined) || (key.endsWith('.png') ? 'image/png' : 'image/jpeg');
    return { data: entry.data as ArrayBuffer, contentType };
}
