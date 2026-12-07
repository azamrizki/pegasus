/**
 * define import
 */
import type { IconName } from '@/frontend/components/ui/icon';

/**
 * define types
 */
export interface Crumb {
    name: string;
    path: string;
}

export interface FolderItem {
    name: string;
    path: string;
}

export interface FileItem {
    name: string;
    path: string;
    size: number | null;
    extension: string;
    /** server-formatted, shown verbatim */
    last_modified: string | null;
    /** short-lived signed URL for thumbnails, previews and opening in a new tab */
    url: string;
}

export interface Listing {
    path: string;
    breadcrumb: Crumb[];
    folders: FolderItem[];
    files: FileItem[];
}

export interface ListResponse {
    success: boolean;
    data: Listing;
}

/** one row of the browser: a folder or a file, keyed by kind and path */
export type Entry = ({ kind: 'folder' } & FolderItem) | ({ kind: 'file' } & FileItem);

export interface UploadItem {
    id: number;
    name: string;
    progress: number;
    status: 'uploading' | 'done' | 'error';
    message: string;
}

export interface FileType {
    icon: IconName;
    tint: string;
}

/**
 * define variable
 */
const IMAGE_EXTENSIONS = ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'avif', 'bmp'];

const ARCHIVE: FileType = { icon: 'tabler:file-zip', tint: 'archive' };
const VIDEO: FileType = { icon: 'tabler:movie', tint: 'video' };
const AUDIO: FileType = { icon: 'tabler:music', tint: 'audio' };
const SHEET: FileType = { icon: 'tabler:file-spreadsheet', tint: 'sheet' };
const DOC: FileType = { icon: 'tabler:file-text', tint: 'doc' };

/** extension → icon and tint of the type badge */
const FILE_TYPES: Record<string, FileType> = {
    pdf: { icon: 'tabler:file-type-pdf', tint: 'pdf' },
    zip: ARCHIVE,
    rar: ARCHIVE,
    tar: ARCHIVE,
    gz: ARCHIVE,
    '7z': ARCHIVE,
    mp4: VIDEO,
    mov: VIDEO,
    avi: VIDEO,
    mkv: VIDEO,
    webm: VIDEO,
    mp3: AUDIO,
    wav: AUDIO,
    ogg: AUDIO,
    flac: AUDIO,
    csv: SHEET,
    xls: SHEET,
    xlsx: SHEET,
    doc: DOC,
    docx: DOC,
    txt: DOC,
    md: DOC,
};

/**
 * the stable key of an entry: a folder and a file may share a path on S3
 */
export function entryKey(entry: Entry): string {
    return `${entry.kind}:${entry.path}`;
}

/**
 * whether a file gets an image thumbnail and the preview dialog
 */
export function isImage(entry: Entry): boolean {
    return entry.kind === 'file' && IMAGE_EXTENSIONS.includes(entry.extension);
}

/**
 * icon and tint of an entry's type badge
 */
export function entryType(entry: Entry): FileType {
    if (entry.kind === 'folder') return { icon: 'tabler:folder', tint: 'folder' };
    return FILE_TYPES[entry.extension] ?? { icon: 'tabler:file', tint: 'default' };
}

/**
 * a byte count in the largest unit that keeps it above 1
 */
export function humanSize(bytes: number | null): string {
    if (bytes === null || !Number.isFinite(bytes)) return '—';
    const units = ['B', 'KB', 'MB', 'GB', 'TB'];
    let size = bytes;
    let unit = 0;
    while (size >= 1024 && unit < units.length - 1) {
        size /= 1024;
        unit++;
    }
    return `${unit === 0 ? size : size.toFixed(1)} ${units[unit]}`;
}
