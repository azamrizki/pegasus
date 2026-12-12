/**
 * define types
 */

/** one control of the EditorElement toolbar */
export type EditorTool =
    | 'bold'
    | 'italic'
    | 'underline'
    | 'strike'
    | 'code'
    | 'heading2'
    | 'heading3'
    | 'bulletList'
    | 'orderedList'
    | 'blockquote'
    | 'codeBlock'
    | 'link'
    | 'horizontalRule'
    | 'undo'
    | 'redo';

/** the toolbar of EditorElement: a preset or the tools to show (in any order; the toolbar keeps its own order) */
export type EditorToolbarOption = 'full' | 'basic' | EditorTool[];

/** what the toolbar shows of the editor, read after every transaction */
export interface EditorSnapshot {
    /** the tools whose mark or node is active at the selection */
    active: Partial<Record<EditorTool, boolean>>;
    /** the tools that can run at the selection */
    enabled: Partial<Record<EditorTool, boolean>>;
    /** the href of the link at the selection */
    href: string | null;
    /** characters of the document, as CharacterCount counts them */
    characters: number;
}
