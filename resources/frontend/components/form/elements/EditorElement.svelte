<!--
@component
EditorElement — a rich text field on Tiptap. The value is the document's HTML (`<p>Hello <strong>world</strong></p>`),
or '' when it holds no content. `toolbar` picks the tools ('full', 'basic' or a list); the editor only accepts the
formatting its toolbar offers. `maxlength` limits the characters and shows a counter. Tiptap loads in the browser
only; the server renders the frame and the toolbar. Clean the HTML on the server with `RichText::sanitize()` or the
`SanitizedHtml` cast: it is untrusted input.

```svelte
<EditorElement name="body" label={t('post.fields.body')} placeholder={t('post.placeholders.body')} maxlength={5000} />
<EditorElement name="notes" toolbar={['bold', 'italic', 'bulletList', 'link']} minHeight="6rem" />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Editor } from '@tiptap/core';
    import type { ElementProps } from '@/frontend/types/components/form';
    import type { EditorSnapshot, EditorToolbarOption } from '@/frontend/types/components/form/editor';

    import { untrack } from 'svelte';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useField } from '@/frontend/lib/form/core/useField.svelte';
    import { editorValue, readSnapshot, resolveToolGroups, starterKitOptions } from '@/frontend/lib/form/elements/editor/tools';

    import FormField from '../FormField.svelte';
    import { EditorToolbar } from './editor';

    /**
     * define types
     */
    interface Props extends ElementProps {
        placeholder?: string;
        /** the height of the empty text area, a CSS length */
        minHeight?: string;
        /** the most characters the text may hold; shows `used / maxlength` under the field */
        maxlength?: number;
        /** the tools of the toolbar: a preset or a list; read once when the editor is created */
        toolbar?: EditorToolbarOption;
        readonly?: boolean;
    }

    /**
     * define props
     */
    let {
        name,
        label,
        description,
        info,
        columns,
        horizontal,
        required,
        disabled = false,
        showIf,
        class: className,
        placeholder,
        minHeight = '10rem',
        maxlength,
        toolbar = 'full',
        readonly = false,
    }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define injection
     */
    const field = useField<string | null>(
        () => name,
        () => disabled,
    );

    /**
     * define variable
     *
     * `emitted` is the last value the editor and the form agreed on: what the editor wrote, or what was pushed into
     * it. A form value that differs from it came from outside (a reset, a fill) and replaces the document.
     */
    const toolGroups = $derived(resolveToolGroups(toolbar));
    const editable = $derived(!readonly && !field.disabled);
    let editor = $state.raw<Editor | null>(null);
    let snapshot = $state.raw<EditorSnapshot | null>(null);
    let emitted = '';

    /**
     * define effect
     *
     * Tiptap keeps its own state: these push value, editable state and ARIA attributes into it. None of them writes
     * Svelte state. A value pushed from outside stays out of the undo history.
     */
    $effect(() => {
        const next = field.value ?? '';
        if (!editor || next === emitted) return;
        emitted = next;
        editor.chain().setMeta('addToHistory', false).setContent(next, { emitUpdate: false }).run();
    });

    $effect(() => {
        editor?.setEditable(editable, false);
    });

    $effect(() => {
        const attributes = editorAttributes();
        editor?.setOptions({ editorProps: { attributes } });
    });

    /**
     * the ARIA attributes of the editable area
     */
    function editorAttributes(): Record<string, string> {
        return {
            'id': field.id,
            'class': 'form-editor-content',
            'role': 'textbox',
            'aria-multiline': 'true',
            'aria-label': label ?? t('form.editor.label'),
            'aria-invalid': field.error ? 'true' : 'false',
            'aria-readonly': readonly ? 'true' : 'false',
            'aria-required': required ? 'true' : 'false',
        };
    }

    /**
     * load Tiptap in the browser and create the editor in the node; destroy it when the node goes
     */
    function mountEditor(node: HTMLElement) {
        let instance: Editor | null = null;
        let cancelled = false;
        const tools = untrack(() => toolGroups.flat());

        void Promise.all([import('@tiptap/core'), import('@tiptap/starter-kit'), import('@tiptap/extensions')]).then(([core, starterKit, extensions]) => {
            if (cancelled) return;
            const content = untrack(() => field.value ?? '');

            instance = new core.Editor({
                element: node,
                content,
                editable: untrack(() => editable),
                extensions: [
                    starterKit.StarterKit.configure(starterKitOptions(new Set(tools))),
                    extensions.Placeholder.configure({ placeholder: () => placeholder ?? '' }),
                    extensions.CharacterCount.configure({ limit: untrack(() => maxlength) ?? null }),
                ],
                editorProps: { attributes: untrack(editorAttributes) },
                onTransaction: ({ editor: current }) => {
                    snapshot = readSnapshot(current, tools);
                },
                onUpdate: ({ editor: current }) => {
                    emitted = editorValue(current);
                    field.value = emitted;
                },
                onBlur: () => field.blur(),
            });

            emitted = content;
            snapshot = readSnapshot(instance, tools);
            editor = instance;
        });

        return () => {
            cancelled = true;
            instance?.destroy();
            editor = null;
            snapshot = null;
        };
    }
</script>

<FormField {label} {description} {info} error={field.error} {columns} {horizontal} {required} {showIf} class={className}>
    <div
        class="form-editor"
        data-disabled={field.disabled ? '' : undefined}
        data-readonly={readonly ? '' : undefined}
        data-invalid={field.error ? '' : undefined}
        style:--editor-min-height={minHeight}
    >
        {#if !readonly && toolGroups.length > 0}
            <EditorToolbar {editor} {snapshot} groups={toolGroups} controls={field.id} disabled={!editable} />
        {/if}
        <div class="form-editor-surface" {@attach mountEditor}></div>
        {#if maxlength && snapshot}
            <div class="form-editor-footer">
                <span class="form-editor-count" data-full={snapshot.characters >= maxlength ? '' : undefined}>{snapshot.characters} / {maxlength}</span>
            </div>
        {/if}
    </div>
</FormField>
