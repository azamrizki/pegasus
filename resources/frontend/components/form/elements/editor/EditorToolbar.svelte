<!--
@component
EditorToolbar — the formatting toolbar of EditorElement: one Toggle per mark or block (aria-pressed follows the
selection), plain buttons for actions (rule, undo, redo) and a popover to set or remove a link. The editor keeps
focus while a button is pressed with the mouse; arrow keys move between the buttons.

```svelte
<EditorToolbar {editor} {snapshot} groups={resolveToolGroups('basic')} controls={id} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Editor } from '@tiptap/core';
    import type { EditorSnapshot, EditorTool } from '@/frontend/types/components/form/editor';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { EDITOR_TOOLS, normalizeLinkUrl } from '@/frontend/lib/form/elements/editor/tools';

    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/form/controls/input';
    import { Label } from '@/frontend/components/form/controls/label';
    import { Popover, PopoverContent, PopoverTrigger } from '@/frontend/components/ui/popover';
    import { Separator } from '@/frontend/components/ui/separator';
    import { Toggle } from '@/frontend/components/ui/toggle';
    import { Tooltip, TooltipContent, TooltipTrigger } from '@/frontend/components/ui/tooltip';

    /**
     * define types
     */
    interface Props {
        /** null until Tiptap has loaded in the browser: the toolbar renders disabled */
        editor: Editor | null;
        snapshot: EditorSnapshot | null;
        /** the tools to show, one group per block between separators */
        groups: EditorTool[][];
        /** the id of the editable area the toolbar formats */
        controls?: string;
        disabled?: boolean;
    }

    type ButtonEvent = MouseEvent & { currentTarget: EventTarget & HTMLButtonElement };

    /**
     * define props
     */
    let { editor, snapshot, groups, controls, disabled = false }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const linkInputId = $props.id();
    const inactive = $derived(disabled || !editor || !snapshot);
    const active = $derived(snapshot?.active ?? {});
    const enabled = $derived(snapshot?.enabled ?? {});
    let linkOpen = $state(false);
    let linkUrl = $state('');
    let linkInvalid = $state(false);

    /**
     * run a tool's command on the editor; stop the Toggle from flipping on its own, the selection decides
     */
    function run(tool: EditorTool, event: ButtonEvent) {
        event.preventDefault();
        if (editor) EDITOR_TOOLS[tool].command(editor.chain().focus()).run();
    }

    /**
     * open or close the link popover, filled with the link at the selection
     */
    function toggleLink(event: ButtonEvent) {
        event.preventDefault();
        if (!linkOpen) {
            linkUrl = snapshot?.href ?? '';
            linkInvalid = false;
        }
        linkOpen = !linkOpen;
    }

    /**
     * link the selection, or insert the URL as linked text when nothing is selected (typing goes on unlinked)
     */
    function applyLink() {
        const href = normalizeLinkUrl(linkUrl);
        if (!editor) return;
        if (href === null) {
            linkInvalid = true;
            return;
        }

        const chain = editor.chain().focus();
        if (editor.state.selection.empty && !editor.isActive('link')) {
            const text = href.replace(/^mailto:/i, '');
            chain
                .insertContent({ type: 'text', text, marks: [{ type: 'link', attrs: { href } }] })
                .unsetMark('link')
                .run();
        } else {
            chain.extendMarkRange('link').setLink({ href }).run();
        }
        linkOpen = false;
    }

    /**
     * remove the link at the selection
     */
    function removeLink() {
        editor?.chain().focus().extendMarkRange('link').unsetLink().run();
        linkOpen = false;
    }

    /**
     * Enter in the URL field applies the link
     */
    function onLinkKeydown(event: KeyboardEvent) {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        applyLink();
    }

    /**
     * give focus back to the text when the popover closes, not to the toolbar button
     */
    function onLinkCloseAutoFocus(event: Event) {
        event.preventDefault();
        editor?.commands.focus();
    }

    /**
     * keep the editor focused (and its selection) when a button is pressed with the mouse
     */
    function keepEditorFocus(event: MouseEvent) {
        event.preventDefault();
    }

    /**
     * arrow keys, Home and End move between the toolbar buttons
     */
    function onToolbarKeydown(event: KeyboardEvent & { currentTarget: HTMLElement }) {
        const keys = ['ArrowLeft', 'ArrowRight', 'Home', 'End'];
        if (!keys.includes(event.key)) return;

        const buttons = [...event.currentTarget.querySelectorAll<HTMLButtonElement>('button:not(:disabled)')];
        const current = buttons.indexOf(document.activeElement as HTMLButtonElement);
        if (buttons.length === 0 || current === -1) return;

        event.preventDefault();
        const last = buttons.length - 1;
        const next = { ArrowLeft: current === 0 ? last : current - 1, ArrowRight: current === last ? 0 : current + 1, Home: 0, End: last }[event.key] ?? current;
        buttons[next].focus();
    }
</script>

{#snippet tool(name: EditorTool)}
    {@const label = t(`form.editor.${name}`)}
    {@const definition = EDITOR_TOOLS[name]}
    {@const isDisabled = inactive || !enabled[name]}
    <Tooltip>
        {#if definition.toggle}
            {@const pressed = active[name] ?? false}
            <TooltipTrigger onclick={(event) => run(name, event)}>
                {#snippet child({ props })}
                    <Toggle {...props} size="sm" class="form-editor-tool" {pressed} data-state={pressed ? 'on' : 'off'} disabled={isDisabled} aria-label={label}>
                        <Icon name={definition.icon} />
                    </Toggle>
                {/snippet}
            </TooltipTrigger>
        {:else}
            <TooltipTrigger onclick={(event) => run(name, event)}>
                {#snippet child({ props })}
                    <Button {...props} variant="ghost" size="icon-sm" class="form-editor-tool" disabled={isDisabled} aria-label={label}>
                        <Icon name={definition.icon} />
                    </Button>
                {/snippet}
            </TooltipTrigger>
        {/if}
        <TooltipContent>{label}</TooltipContent>
    </Tooltip>
{/snippet}

{#snippet link()}
    {@const label = t('form.editor.link')}
    {@const pressed = active.link ?? false}
    <Popover bind:open={linkOpen}>
        <Tooltip>
            <TooltipTrigger onclick={toggleLink}>
                {#snippet child({ props: tooltipProps })}
                    <PopoverTrigger {...tooltipProps}>
                        {#snippet child({ props })}
                            <Toggle
                                {...props}
                                size="sm"
                                class="form-editor-tool"
                                {pressed}
                                data-state={pressed ? 'on' : 'off'}
                                disabled={inactive || !enabled.link}
                                aria-label={label}
                            >
                                <Icon name={EDITOR_TOOLS.link.icon} />
                            </Toggle>
                        {/snippet}
                    </PopoverTrigger>
                {/snippet}
            </TooltipTrigger>
            <TooltipContent>{label}</TooltipContent>
        </Tooltip>
        <PopoverContent class="form-editor-link" align="start" onCloseAutoFocus={onLinkCloseAutoFocus}>
            <div class="form-editor-link-field">
                <Label for={linkInputId}>{t('form.editor.linkUrl')}</Label>
                <Input
                    id={linkInputId}
                    type="url"
                    inputmode="url"
                    bind:value={linkUrl}
                    placeholder={t('form.editor.linkPlaceholder')}
                    aria-invalid={linkInvalid ? true : undefined}
                    aria-describedby={linkInvalid ? `${linkInputId}-error` : undefined}
                    oninput={() => (linkInvalid = false)}
                    onkeydown={onLinkKeydown}
                />
                {#if linkInvalid}
                    <p id="{linkInputId}-error" class="form-editor-link-error">{t('form.editor.linkInvalid')}</p>
                {/if}
            </div>
            <div class="form-editor-link-actions">
                {#if active.link}
                    <Button variant="ghost" size="sm" onclick={removeLink}>
                        <Icon name="tabler:unlink" />
                        {t('form.editor.unlink')}
                    </Button>
                {/if}
                <Button size="sm" onclick={applyLink}>{t('form.editor.linkApply')}</Button>
            </div>
        </PopoverContent>
    </Popover>
{/snippet}

<div class="form-editor-toolbar" role="toolbar" aria-label={t('form.editor.toolbar')} aria-controls={controls} tabindex="-1" onmousedown={keepEditorFocus} onkeydown={onToolbarKeydown}>
    {#each groups as group, index (group.join())}
        {#if index > 0}<Separator orientation="vertical" class="form-editor-separator" />{/if}
        {#each group as name (name)}
            {#if name === 'link'}
                {@render link()}
            {:else}
                {@render tool(name)}
            {/if}
        {/each}
    {/each}
</div>
