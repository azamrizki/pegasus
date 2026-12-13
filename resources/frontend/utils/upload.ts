/**
 * define import
 */
import { xsrfHeaders } from '@/frontend/utils/echo';

import UploadController from '@/frontend/wayfinder/actions/App/Http/Controllers/UploadController';

/**
 * define types
 */

/**
 * why an upload failed: the server refused the file (422 / 413), the bucket is not configured (503), the network
 * dropped, the bucket refused the PUT, the caller aborted, or the server answered something else
 */
export type UploadErrorKind = 'invalid' | 'too-large' | 'unavailable' | 'network' | 'storage' | 'aborted' | 'server';

/** what POST /uploads/presign answers */
interface PresignResponse {
    url: string;
    headers: Record<string, string>;
    token: string;
}

/** progress and cancellation of one upload */
export interface UploadOptions {
    /** called with the share sent so far, 0 to 1 */
    onProgress?: (fraction: number) => void;
    signal?: AbortSignal;
}

/**
 * UploadError — a failed upload: its kind, the HTTP status when there was one, and in `detail` the server's
 * translated message when it sent one (empty otherwise).
 */
export class UploadError extends Error {
    readonly kind: UploadErrorKind;
    readonly status: number | null;
    readonly detail: string;

    constructor(kind: UploadErrorKind, detail = '', status: number | null = null) {
        super(detail || `upload ${kind}`);
        this.name = 'UploadError';
        this.kind = kind;
        this.status = status;
        this.detail = detail;
    }
}

/**
 * upload one file straight to the bucket: ask the server for a presigned PUT URL, send the file there with
 * progress, and resolve the token the form submits in place of the file
 *
 * ```ts
 * const token = await uploadFile(file, { onProgress: (f) => (progress = f), signal: controller.signal });
 * ```
 */
export async function uploadFile(file: File, options: UploadOptions = {}): Promise<string> {
    const presigned = await presign(file, options.signal);
    await put(file, presigned, options);
    return presigned.token;
}

/**
 * ask the server for the presigned URL of `file`
 */
async function presign(file: File, signal?: AbortSignal): Promise<PresignResponse> {
    let response: Response;
    try {
        response = await fetch(UploadController.presign.url(), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...xsrfHeaders(),
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                filename: file.name,
                mime: file.type || 'application/octet-stream',
                size: file.size,
            }),
            signal,
        });
    } catch (error) {
        throw signal?.aborted ? new UploadError('aborted') : new UploadError('network', String(error));
    }

    if (response.ok) return (await response.json()) as PresignResponse;

    const message = await serverMessage(response);
    if (response.status === 422) throw new UploadError('invalid', message, 422);
    if (response.status === 413) throw new UploadError('too-large', message, 413);
    if (response.status === 503) throw new UploadError('unavailable', message, 503);
    throw new UploadError('server', message, response.status);
}

/**
 * send `file` to the presigned URL with XMLHttpRequest, which reports upload progress (fetch does not)
 */
function put(file: File, presigned: PresignResponse, options: UploadOptions): Promise<void> {
    const { onProgress, signal } = options;

    return new Promise((resolve, reject) => {
        if (signal?.aborted) {
            reject(new UploadError('aborted'));
            return;
        }

        const request = new XMLHttpRequest();
        const abort = () => request.abort();

        request.open('PUT', presigned.url);
        for (const [name, value] of Object.entries(presigned.headers)) {
            request.setRequestHeader(name, value);
        }

        request.upload.onprogress = (event) => {
            if (event.lengthComputable && event.total > 0) onProgress?.(event.loaded / event.total);
        };
        request.onload = () => {
            signal?.removeEventListener('abort', abort);
            if (request.status >= 200 && request.status < 300) {
                onProgress?.(1);
                resolve();
                return;
            }
            reject(new UploadError(request.status === 413 ? 'too-large' : 'storage', '', request.status));
        };
        request.onerror = () => {
            signal?.removeEventListener('abort', abort);
            reject(new UploadError('network'));
        };
        request.onabort = () => {
            signal?.removeEventListener('abort', abort);
            reject(new UploadError('aborted'));
        };

        signal?.addEventListener('abort', abort, { once: true });
        request.send(file);
    });
}

/**
 * the first validation error or the `message` of a JSON error response, else empty
 */
async function serverMessage(response: Response): Promise<string> {
    try {
        const body = (await response.json()) as { message?: unknown; errors?: Record<string, unknown> };
        const first = body.errors ? Object.values(body.errors).flat()[0] : undefined;
        if (typeof first === 'string') return first;
        return typeof body.message === 'string' ? body.message : '';
    } catch {
        return '';
    }
}
