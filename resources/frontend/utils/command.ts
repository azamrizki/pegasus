/**
 * define import
 */
import type { CommandPage, CommandSegment, MenuGroup, MenuItem } from '@/frontend/types';

/**
 * define variable
 *
 * The paths the operator opened, newest first, shared by every tab (localStorage). The palette's "Recent" group
 * shows the menu pages they belong to.
 */
export const RECENT_KEY = 'pegasus.command.recent';
const RECENT_MAX = 20;

/**
 * the menu pages with a link, depth first, each with its place in the menu (`Group › Parent`)
 */
export function flattenPages(groups: MenuGroup[]): CommandPage[] {
    const pages: CommandPage[] = [];

    /** add the linked items of one level, then their children one level deeper in the trail */
    const walk = (items: MenuItem[], trail: string[]) => {
        for (const item of items) {
            if (item.href) {
                pages.push({
                    id: item.id,
                    label: item.label,
                    icon: item.icon,
                    href: item.href,
                    external: item.external,
                    path: trail.join(' › '),
                });
            }
            walk(item.children, [...trail, item.label]);
        }
    };

    for (const group of groups) walk(group.items, [group.label]);
    return pages;
}

/**
 * how well `text` matches the typed term, 0 when it does not: the term at the start 1, at a word start 0.9,
 * anywhere else 0.7; an empty term matches everything. Letters scattered through the text do not match ("op"
 * must not find "Module Groups").
 */
export function matchScore(text: string, term: string): number {
    const needle = term.trim().toLowerCase();
    if (!needle) return 1;
    const haystack = text.toLowerCase();
    const at = haystack.indexOf(needle);
    if (at === 0) return 1;
    if (at > 0) return /[\p{L}\p{N}]/u.test(haystack[at - 1]) ? 0.7 : 0.9;
    return 0;
}

/**
 * split `text` into the part the term matched (its first occurrence) and the rest; unmatched text comes back as
 * one segment
 */
export function highlight(text: string, term: string): CommandSegment[] {
    const needle = term.trim().toLowerCase();
    const haystack = text.toLowerCase();
    if (!needle) return [{ at: 0, text, match: false }];

    const at = haystack.indexOf(needle);
    if (at < 0) return [{ at: 0, text, match: false }];

    const set = new Set(Array.from({ length: needle.length }, (_, index) => at + index));
    const segments: CommandSegment[] = [];
    for (let index = 0; index < text.length; index++) {
        const match = set.has(index);
        const last = segments[segments.length - 1];
        if (last && last.match === match) last.text += text[index];
        else segments.push({ at: index, text: text[index], match });
    }
    return segments;
}

/**
 * the remembered paths, newest first (empty when storage is unavailable)
 */
export function readRecent(): string[] {
    try {
        const value: unknown = JSON.parse(localStorage.getItem(RECENT_KEY) ?? '[]');
        return Array.isArray(value) ? value.filter((path): path is string => typeof path === 'string') : [];
    } catch {
        return [];
    }
}

/**
 * remember an opened path (its query left out) at the front of the list
 */
export function rememberVisit(url: string): void {
    const path = url.split(/[?#]/)[0] || '/';
    try {
        const next = [path, ...readRecent().filter((item) => item !== path)].slice(0, RECENT_MAX);
        localStorage.setItem(RECENT_KEY, JSON.stringify(next));
    } catch {
        /** storage unavailable: the palette simply shows no recent pages */
    }
}

/**
 * the menu pages of the remembered paths, newest first, without repeats: a path belongs to the page whose link is
 * the path itself or its longest prefix (`/operator/5/edit` → Operators); pages the operator no longer sees drop out
 */
export function recentPages(paths: string[], pages: CommandPage[], limit: number): CommandPage[] {
    const found: CommandPage[] = [];
    const internal = pages.filter((page) => !page.external);

    for (const path of paths) {
        const page = internal
            .filter((item) => item.href === path || (item.href !== '/' && path.startsWith(`${item.href}/`)))
            .sort((a, b) => b.href.length - a.href.length)[0];
        if (page && !found.includes(page)) found.push(page);
        if (found.length === limit) break;
    }
    return found;
}
