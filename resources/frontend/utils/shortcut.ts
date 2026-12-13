/**
 * define types
 *
 * A shortcut is written once, platform-free, as `+`-joined tokens: modifiers then one key, e.g. `mod+enter`,
 * `mod+s`, `mod+shift+p`, `alt+k`. `mod` is the platform's command key: ⌘ on Apple, Ctrl on Windows and Linux. Use
 * `ctrl` only for a shortcut that is Ctrl on every platform (rare). Keys: a letter or digit, a symbol (`/`, `[`),
 * or a name (`enter`, `escape`, `backspace`, `delete`, `tab`, `space`, `up`, `down`, `left`, `right`).
 */
export type Platform = 'apple' | 'other';

/**
 * define variable
 */
const MODIFIERS = ['mod', 'ctrl', 'alt', 'shift'] as const;
type Modifier = (typeof MODIFIERS)[number];

/** the order modifiers are written in: ⌃⌥⇧⌘ on Apple, Ctrl+Alt+Shift elsewhere */
const ORDER: Record<Platform, Modifier[]> = {
    apple: ['ctrl', 'alt', 'shift', 'mod'],
    other: ['mod', 'ctrl', 'alt', 'shift'],
};

const LABELS: Record<Platform, Record<string, string>> = {
    apple: {
        mod: '⌘',
        ctrl: '⌃',
        alt: '⌥',
        shift: '⇧',
        enter: '↵',
        escape: 'Esc',
        backspace: '⌫',
        delete: '⌦',
        tab: '⇥',
        space: 'Space',
        up: '↑',
        down: '↓',
        left: '←',
        right: '→',
    },
    other: {
        mod: 'Ctrl',
        ctrl: 'Ctrl',
        alt: 'Alt',
        shift: 'Shift',
        enter: 'Enter',
        escape: 'Esc',
        backspace: 'Backspace',
        delete: 'Del',
        tab: 'Tab',
        space: 'Space',
        up: '↑',
        down: '↓',
        left: '←',
        right: '→',
    },
};

/** KeyboardEvent.key of the named keys */
const EVENT_KEYS: Record<string, string> = {
    enter: 'enter',
    escape: 'escape',
    esc: 'escape',
    backspace: 'backspace',
    delete: 'delete',
    tab: 'tab',
    space: ' ',
    up: 'arrowup',
    down: 'arrowdown',
    left: 'arrowleft',
    right: 'arrowright',
};

/**
 * split a shortcut into its modifiers and its key (`mod+shift+p` → mod, shift / p)
 */
function parse(shortcut: string): { modifiers: Set<Modifier>; key: string } {
    const tokens = shortcut
        .toLowerCase()
        .split('+')
        .map((token) => token.trim())
        .filter(Boolean);
    const modifiers = new Set<Modifier>();
    let key = '';
    for (const token of tokens) {
        if ((MODIFIERS as readonly string[]).includes(token)) modifiers.add(token as Modifier);
        else key = token === 'esc' ? 'escape' : token;
    }
    return { modifiers, key };
}

/**
 * the platform the browser runs on, read from the browser (Inertia pages read the shared `platform` prop instead,
 * which the server render knows too)
 */
export function detectPlatform(): Platform {
    if (typeof navigator === 'undefined') return 'other';
    const nav = navigator as Navigator & { userAgentData?: { platform?: string } };
    const name = nav.userAgentData?.platform || nav.platform || nav.userAgent;
    return /mac|iphone|ipad|ipod/i.test(name) ? 'apple' : 'other';
}

/**
 * the keys of a shortcut as the platform writes them, modifiers first: `mod+enter` → ['⌘', '↵'] or ['Ctrl', 'Enter']
 */
export function shortcutKeys(shortcut: string, platform: Platform): string[] {
    const { modifiers, key } = parse(shortcut);
    const labels = LABELS[platform];
    const keys = ORDER[platform].filter((modifier) => modifiers.has(modifier)).map((modifier) => labels[modifier]);
    const unique = [...new Set(keys)];
    if (key) unique.push(labels[key] ?? (key.length === 1 ? key.toUpperCase() : key[0].toUpperCase() + key.slice(1)));
    return unique;
}

/**
 * a shortcut as one string: `⇧⌘P` on Apple, `Ctrl+Shift+P` elsewhere
 */
export function formatShortcut(shortcut: string, platform: Platform): string {
    return shortcutKeys(shortcut, platform).join(platform === 'apple' ? '' : '+');
}

/**
 * whether a keydown is the shortcut on this platform: the exact modifiers (`mod` = ⌘ on Apple, Ctrl elsewhere),
 * and the key (letters and digits also by physical key, so ⌥ or a keyboard layout cannot change them)
 */
export function matchShortcut(event: KeyboardEvent, shortcut: string, platform: Platform): boolean {
    const { modifiers, key } = parse(shortcut);
    const command = modifiers.has('mod');
    const wantMeta = platform === 'apple' && command;
    const wantCtrl = modifiers.has('ctrl') || (platform !== 'apple' && command);
    if (event.metaKey !== wantMeta || event.ctrlKey !== wantCtrl) return false;
    if (event.altKey !== modifiers.has('alt') || event.shiftKey !== modifiers.has('shift')) return false;

    const pressed = event.key.toLowerCase();
    if (pressed === (EVENT_KEYS[key] ?? key)) return true;
    if (/^[a-z]$/.test(key)) return event.code === `Key${key.toUpperCase()}`;
    if (/^[0-9]$/.test(key)) return event.code === `Digit${key}`;
    return false;
}

/**
 * whether a click or key event holds the platform's command key (⌘ on Apple, Ctrl elsewhere), e.g. ⌘-click
 * to add to a selection
 */
export function hasCommandKey(event: MouseEvent | KeyboardEvent, platform: Platform): boolean {
    return platform === 'apple' ? event.metaKey : event.ctrlKey;
}
