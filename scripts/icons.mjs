/**
 * icons — adds lucide icons to the project without a runtime dependency.
 * Run as `node scripts/icons.mjs ...` from anywhere (needs Node with npm, tar, network access).
 *
 * Usage: node icons.mjs <ReactNameOrKebab>...   e.g. ChevronDownIcon AlertCircle circle-check tabler:git-branch
 * Resolves lucide-react export names (including aliases such as AlertCircleIcon) to the canonical
 * kebab-case icon, then rewrites resources/frontend/lib/ui/icon/icons.ts with every icon
 * already there plus the requested ones, sorted. It also rewrites resources/frontend/lib/ui/icon/tabler.json with
 * every Tabler icon, which the browser loads only when an icon outside icons.ts is asked for.
 *
 * Names follow the latest lucide release, but each icon's artwork comes from lucide 0.474.0 when that
 * release has it (under its current name or one of its older aliases): ui.shadcn.com pins
 * lucide-react 0.474.0, and several icons (heart, bookmark, ...) were redrawn since.
 */
import { execFileSync } from 'node:child_process';
import { existsSync, mkdirSync, mkdtempSync, readFileSync, readdirSync, rmSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';

const root = join(import.meta.dirname, '..');
const target = join(root, 'resources/frontend/lib/ui/icon/icons.ts');
const tablerTarget = join(root, 'resources/frontend/lib/ui/icon/tabler.json');
const scratchRoot = join(root, '.cache/icons');
mkdirSync(scratchRoot, { recursive: true });
const work = mkdtempSync(join(scratchRoot, 'lucide-'));

try {
    for (const pkg of ['lucide-react', 'lucide-static', 'lucide-react@0.474.0', '@tabler/icons']) {
        execFileSync('npm', ['pack', pkg, '--silent'], { cwd: work });
    }
    for (const file of readdirSync(work).filter((f) => f.endsWith('.tgz'))) {
        const dir = join(
            work,
            file.includes('0.474.0')
                ? 'pinned'
                : file.startsWith('lucide-react')
                  ? 'react'
                  : file.startsWith('tabler')
                    ? 'tabler'
                    : 'static',
        );
        mkdirSync(dir, { recursive: true });
        execFileSync('tar', ['xzf', join(work, file), '-C', dir]);
    }

    /** tabler:<name> reads the @tabler/icons outline set, tabler:<name>-filled its filled set; anything else is lucide */
    const source = (name) =>
        name.startsWith('tabler:')
            ? name.endsWith('-filled')
                ? join(work, `tabler/package/icons/filled/${name.slice(7, -7)}.svg`)
                : join(work, `tabler/package/icons/outline/${name.slice(7)}.svg`)
            : join(work, `static/package/icons/${name}.svg`);

    /** export name → icon file, read from a lucide-react ESM index */
    const indexAliases = (file) => {
        const map = new Map();
        for (const m of readFileSync(file, 'utf8').matchAll(
            /export \{([^}]*)\} from '\.\/icons\/([a-z0-9-]+)\.m?js'/g,
        )) {
            for (const part of m[1].split(',')) {
                const name = part.trim().replace(/^default as /, '');
                if (name) map.set(name, m[2]);
            }
        }
        return map;
    };
    const aliases = indexAliases(join(work, 'react/package/dist/esm/lucide-react.mjs'));
    const pinnedIndex = ['lucide-react.js', 'lucide-react.mjs']
        .map((f) => join(work, 'pinned/package/dist/esm', f))
        .find((f) => existsSync(f));
    const pinnedAliases = pinnedIndex ? indexAliases(pinnedIndex) : new Map();

    /** lucide 0.474.0 artwork for a current name (same file, or one of its older export names), as SVG body markup */
    const pinned = (name) => {
        if (name.startsWith('tabler:')) return null;
        const files = [
            name,
            ...[...aliases].filter(([, kebab]) => kebab === name).map(([alias]) => pinnedAliases.get(alias)),
        ];
        const file = files
            .filter(Boolean)
            .map((f) => join(work, `pinned/package/dist/esm/icons/${f}.js`))
            .find((f) => existsSync(f));
        if (!file) return null;
        const literal = readFileSync(file, 'utf8').match(/const __iconNode = (\[[\s\S]*?\]);\n/)?.[1];
        if (!literal) return null;
        const nodes = JSON.parse(literal.replace(/([{,]\s*)([a-zA-Z][\w-]*)\s*:/g, '$1"$2":'));
        return nodes
            .map(
                ([tag, attrs]) =>
                    `<${tag} ${Object.entries(attrs)
                        .filter(([k]) => k !== 'key')
                        .map(([k, v]) => `${k}="${v}"`)
                        .join(' ')} />`,
            )
            .join('');
    };

    const existing = existsSync(target)
        ? [...readFileSync(target, 'utf8').matchAll(/^ {4}'([a-z0-9:-]+)':/gm)].map((m) => m[1])
        : [];
    const wanted = new Set(existing);
    for (const raw of process.argv.slice(2)) {
        let kebab = /^(tabler:)?[a-z0-9-]+$/.test(raw)
            ? raw
            : (aliases.get(raw) ?? aliases.get(raw.replace(/Icon$/, '')));
        /**
         * a React name that lucide later merged into another icon (Trash2 → trash) keeps its own 0.474.0
         * name when that release has a different icon under the current name
         */
        const pinnedName = pinnedAliases.get(raw) ?? pinnedAliases.get(raw.replace(/Icon$/, ''));
        const pinnedFile = (name) => join(work, `pinned/package/dist/esm/icons/${name}.js`);
        if (kebab && pinnedName && pinnedName !== kebab && existsSync(pinnedFile(kebab))) kebab = pinnedName;
        if (!kebab || !(existsSync(source(kebab)) || pinned(kebab))) {
            console.error(`unknown icon: ${raw}`);
            process.exitCode = 1;
            continue;
        }
        wanted.add(kebab);
    }

    const entries = [...wanted]
        .sort((a, b) => (a < b ? -1 : a > b ? 1 : 0))
        .map((name) => {
            const body =
                pinned(name) ??
                readFileSync(source(name), 'utf8')
                    .replace(/^[\s\S]*?<svg[^>]*>/, '')
                    .replace(/<\/svg>[\s\S]*$/, '')
                    .replace(/\s*\n\s*/g, '')
                    .trim();
            return `    '${name}': '${body.replace(/'/g, "\\'")}',`;
        });

    writeFileSync(
        target,
        `/**
 * define icons
 *
 * Lucide icon bodies (ISC license, https://lucide.dev) keyed by kebab-case name, plus a few
 * Tabler icons (MIT, https://tabler.io/icons) keyed as "tabler:<name>" where shadcn examples use them.
 * Generated by scripts/icons.mjs; add icons by re-running it.
 */
export const icons = {
${entries.join('\n')}
} as const;

export type IconName = keyof typeof icons;
`,
    );
    console.log(`${entries.length} icons in ${target}`);

    /**
     * every Tabler icon (outline as "<name>", filled as "<name>-filled"), loaded by the browser only when an icon
     * outside icons.ts is asked for (lib/ui/icon/tabler.svelte.ts): the icon picker, or a name saved in data
     */
    const all = {};
    for (const [folder, suffix] of [
        ['outline', ''],
        ['filled', '-filled'],
    ]) {
        const dir = join(work, `tabler/package/icons/${folder}`);
        for (const file of readdirSync(dir).filter((f) => f.endsWith('.svg'))) {
            all[file.slice(0, -4) + suffix] = readFileSync(join(dir, file), 'utf8')
                .replace(/^[\s\S]*?<svg[^>]*>/, '')
                .replace(/<\/svg>[\s\S]*$/, '')
                .replace(/\s*\n\s*/g, '')
                .trim();
        }
    }
    const sorted = Object.fromEntries(Object.entries(all).sort(([a], [b]) => (a < b ? -1 : a > b ? 1 : 0)));
    writeFileSync(tablerTarget, JSON.stringify(sorted));
    console.log(`${Object.keys(sorted).length} Tabler icons in ${tablerTarget}`);
} finally {
    rmSync(work, { recursive: true, force: true });
}
