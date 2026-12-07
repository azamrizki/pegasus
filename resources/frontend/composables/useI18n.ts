/**
 * define import
 */
import type { Messages } from '@/frontend/types';

import { page } from '@inertiajs/svelte';

/**
 * define types
 */
export type TranslateParams = Record<string, string | number>;

export interface I18n {
    /** translate a dotted key of the `messages` catalog; unknown keys come back as the key itself */
    t: (key: string, params?: TranslateParams) => string;
    /** the active locale (`id`, `en`) */
    readonly locale: string;
    /** every supported locale */
    readonly locales: string[];
}

/**
 * walk the catalog along a dotted key and return the string leaf, if any
 */
function lookup(messages: Messages | undefined, key: string): string | null {
    let node: string | Messages | undefined = messages;
    for (const segment of key.split('.')) {
        if (!node || typeof node === 'string') return null;
        node = node[segment];
    }
    return typeof node === 'string' ? node : null;
}

/**
 * pick the plural form vue-i18n would: `one | many` by count 1, `zero | one | many` by 0, 1, more
 */
function plural(message: string, count: number): string {
    const forms = message.split(' | ');
    if (forms.length === 1) return message;
    const index = forms.length === 2 ? (count === 1 ? 0 : 1) : Math.min(Math.abs(count), forms.length - 1);
    return forms[index];
}

/**
 * translate `key` against a catalog: plural form by `params.count`, then `{name}` placeholders
 */
export function translate(messages: Messages | undefined, key: string, params?: TranslateParams): string {
    const message = lookup(messages, key);
    if (message === null) return key;
    const chosen = typeof params?.count === 'number' ? plural(message, params.count) : message;
    if (!params) return chosen;
    return chosen.replace(/\{(\w+)\}/g, (match, name: string) => (name in params ? String(params[name]) : match));
}

/**
 * useI18n — translations from the `translations` once prop that HandleInertiaRequests shares for the active
 * locale. Everything is read from the Inertia page at call time, never cached in module state, so SSR requests
 * stay apart and the strings follow a locale change on the next visit.
 *
 * ```ts
 * const { t } = useI18n();
 * t('auth.heading');
 * t('footer.copyright', { year: 2026, app: 'Kit' });
 * t('fileManager.summary.files', { count: 3 });
 * ```
 */
export function useI18n(): I18n {
    return {
        t: (key, params) => translate(page.props.translations, key, params),
        get locale() {
            return page.props.locale;
        },
        get locales() {
            return page.props.locales;
        },
    };
}
