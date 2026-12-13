/**
 * define import
 */
import type { ChainedCommands, Editor } from '@tiptap/core';
import type { StarterKitOptions } from '@tiptap/starter-kit';
import type { IconName } from '@/frontend/components/ui/icon';
import type { EditorSnapshot, EditorTool, EditorToolbarOption } from '@/frontend/types/components/form/editor';

/**
 * define types
 */
interface ToolDefinition {
    icon: IconName;
    /** a mark or block the selection can be in (a toggle button); actions (undo, rule) are plain buttons */
    toggle: boolean;
    /** whether the selection is in this mark or block */
    isActive?: (editor: Editor) => boolean;
    /** the command, added to a chain so it can both run and be tested with `can()` */
    command: (chain: ChainedCommands) => ChainedCommands;
}

/**
 * define variable
 */

/** every tool of the toolbar; `link` opens a popover instead of running its command directly */
export const EDITOR_TOOLS: Record<EditorTool, ToolDefinition> = {
    bold: {
        icon: 'tabler:bold',
        toggle: true,
        isActive: (editor) => editor.isActive('bold'),
        command: (chain) => chain.toggleBold(),
    },
    italic: {
        icon: 'tabler:italic',
        toggle: true,
        isActive: (editor) => editor.isActive('italic'),
        command: (chain) => chain.toggleItalic(),
    },
    underline: {
        icon: 'tabler:underline',
        toggle: true,
        isActive: (editor) => editor.isActive('underline'),
        command: (chain) => chain.toggleUnderline(),
    },
    strike: {
        icon: 'tabler:strikethrough',
        toggle: true,
        isActive: (editor) => editor.isActive('strike'),
        command: (chain) => chain.toggleStrike(),
    },
    code: {
        icon: 'tabler:code',
        toggle: true,
        isActive: (editor) => editor.isActive('code'),
        command: (chain) => chain.toggleCode(),
    },
    heading2: {
        icon: 'tabler:h-2',
        toggle: true,
        isActive: (editor) => editor.isActive('heading', { level: 2 }),
        command: (chain) => chain.toggleHeading({ level: 2 }),
    },
    heading3: {
        icon: 'tabler:h-3',
        toggle: true,
        isActive: (editor) => editor.isActive('heading', { level: 3 }),
        command: (chain) => chain.toggleHeading({ level: 3 }),
    },
    bulletList: {
        icon: 'tabler:list',
        toggle: true,
        isActive: (editor) => editor.isActive('bulletList'),
        command: (chain) => chain.toggleBulletList(),
    },
    orderedList: {
        icon: 'tabler:list-numbers',
        toggle: true,
        isActive: (editor) => editor.isActive('orderedList'),
        command: (chain) => chain.toggleOrderedList(),
    },
    blockquote: {
        icon: 'tabler:blockquote',
        toggle: true,
        isActive: (editor) => editor.isActive('blockquote'),
        command: (chain) => chain.toggleBlockquote(),
    },
    codeBlock: {
        icon: 'tabler:source-code',
        toggle: true,
        isActive: (editor) => editor.isActive('codeBlock'),
        command: (chain) => chain.toggleCodeBlock(),
    },
    link: {
        icon: 'tabler:link',
        toggle: true,
        isActive: (editor) => editor.isActive('link'),
        command: (chain) => chain.extendMarkRange('link'),
    },
    horizontalRule: {
        icon: 'tabler:separator-horizontal',
        toggle: false,
        command: (chain) => chain.setHorizontalRule(),
    },
    undo: { icon: 'tabler:arrow-back-up', toggle: false, command: (chain) => chain.undo() },
    redo: { icon: 'tabler:arrow-forward-up', toggle: false, command: (chain) => chain.redo() },
};

/** the toolbar order, one group per separator-delimited block */
export const EDITOR_TOOL_GROUPS: EditorTool[][] = [
    ['bold', 'italic', 'underline', 'strike', 'code'],
    ['heading2', 'heading3'],
    ['bulletList', 'orderedList', 'blockquote', 'codeBlock'],
    ['link', 'horizontalRule'],
    ['undo', 'redo'],
];

/** the `basic` toolbar preset */
const BASIC_TOOLS: EditorTool[] = ['bold', 'italic', 'underline', 'bulletList', 'orderedList', 'link', 'undo', 'redo'];

/** a link may only point at the web or an email address (RichText on the server allows the same) */
const ALLOWED_LINK = /^(https?:\/\/|mailto:)/i;

/** any `scheme:` prefix */
const ANY_SCHEME = /^[a-z][a-z\d+.-]*:/i;

/** a bare email address */
const EMAIL = /^[^\s@/]+@[^\s@/]+\.[^\s@/]+$/;

/**
 * the toolbar groups for a toolbar option, in toolbar order, without empty groups
 */
export function resolveToolGroups(option: EditorToolbarOption): EditorTool[][] {
    const wanted = new Set<EditorTool>(
        option === 'full' ? EDITOR_TOOL_GROUPS.flat() : option === 'basic' ? BASIC_TOOLS : option,
    );
    return EDITOR_TOOL_GROUPS.map((group) => group.filter((tool) => wanted.has(tool))).filter(
        (group) => group.length > 0,
    );
}

/**
 * StarterKit with only the formatting the toolbar offers, so shortcuts, markdown rules and paste cannot add more;
 * paragraphs, hard breaks and undo / redo stay on
 */
export function starterKitOptions(tools: ReadonlySet<EditorTool>): Partial<StarterKitOptions> {
    const levels = ([2, 3] as const).filter((level) => tools.has(level === 2 ? 'heading2' : 'heading3'));
    const hasList = tools.has('bulletList') || tools.has('orderedList');

    return {
        bold: tools.has('bold') ? {} : false,
        italic: tools.has('italic') ? {} : false,
        underline: tools.has('underline') ? {} : false,
        strike: tools.has('strike') ? {} : false,
        code: tools.has('code') ? {} : false,
        heading: levels.length > 0 ? { levels } : false,
        bulletList: tools.has('bulletList') ? {} : false,
        orderedList: tools.has('orderedList') ? {} : false,
        listItem: hasList ? {} : false,
        listKeymap: hasList ? {} : false,
        blockquote: tools.has('blockquote') ? {} : false,
        codeBlock: tools.has('codeBlock') ? {} : false,
        horizontalRule: tools.has('horizontalRule') ? {} : false,
        link: tools.has('link')
            ? {
                  openOnClick: false,
                  autolink: true,
                  defaultProtocol: 'https',
                  HTMLAttributes: { rel: 'noopener noreferrer', target: null },
                  isAllowedUri: (url) => ALLOWED_LINK.test(url),
              }
            : false,
    };
}

/**
 * the form value of the editor: its HTML, or '' when the document holds nothing
 */
export function editorValue(editor: Editor): string {
    return editor.isEmpty ? '' : editor.getHTML();
}

/**
 * read what the toolbar shows: active and runnable tools, the link at the selection, the character count
 */
export function readSnapshot(editor: Editor, tools: readonly EditorTool[]): EditorSnapshot {
    const active: EditorSnapshot['active'] = {};
    const enabled: EditorSnapshot['enabled'] = {};

    for (const tool of tools) {
        const definition = EDITOR_TOOLS[tool];
        active[tool] = definition.isActive?.(editor) ?? false;
        enabled[tool] = tool === 'link' || definition.command(editor.can().chain()).run();
    }

    const href: unknown = editor.getAttributes('link').href;

    return {
        active,
        enabled,
        href: typeof href === 'string' ? href : null,
        characters: editor.storage.characterCount.characters(),
    };
}

/**
 * turn what was typed in the link field into an allowed URL: `example.com` → `https://example.com`, an email
 * address → `mailto:`; null for an empty value or another scheme (`javascript:`, `ftp:`)
 */
export function normalizeLinkUrl(input: string): string | null {
    const url = input.trim();
    if (url === '') return null;
    if (ALLOWED_LINK.test(url)) return url;
    if (ANY_SCHEME.test(url) && !/^[^:]+:\d/.test(url)) return null;
    if (EMAIL.test(url)) return `mailto:${url}`;
    return `https://${url}`;
}
