<!--
@component
DataTableFilters — the filter panel of the table card, opened and closed by the toolbar's Filter button. It sits under
the toolbar; while the toolbar is stuck it floats over the rows instead (`floating`). The page's filter elements are in
a FieldScope grid over the draft (`table.filters`), each marked with a dot while it differs from the applied filters.
The footer holds the hint (such as the defaults), the changes not applied yet, "Reset to defaults" and "Apply filters".
Like a form, Enter applies: in a text field, and also on a closed select or picker trigger, a checkbox, switch or radio
(which would open or toggle otherwise); `mod+enter` (⌘↵ / Ctrl+Enter) applies from any field.
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Table } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';

    import { ButtonElement, FieldScope } from '@/frontend/components/form';
    import { KbdShortcut } from '@/frontend/components/ui/kbd';

    /**
     * define types
     */
    interface Props {
        table: Table<TRow>;
        fields: Snippet<[Table<TRow>]>;
        /** the panel id (the Filter button's aria-controls) */
        id: string;
        /** a short note in the footer, such as the defaults ("Defaults: today · accepted") */
        hint?: string;
        /** float over the rows (the toolbar is stuck) */
        floating?: boolean;
        /** after the filters were applied */
        onapplied?: () => void;
    }

    /**
     * define props
     */
    let { table, fields, id, hint, floating = false, onapplied }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const scope = $derived(`${id}-fields`);
    /** controls that take Enter for themselves (open a menu, toggle) where a form would submit */
    const CONTROLS = '[aria-haspopup], [role="combobox"], [role="checkbox"], [role="switch"], [role="radio"]';
    const TEXT = 'input, textarea, [contenteditable="true"]';

    /**
     * apply the draft
     */
    function submit(event: SubmitEvent) {
        event.preventDefault();
        table.applyFilters();
        onapplied?.();
    }

    /**
     * Enter on a closed select / picker trigger or a checkbox, switch or radio, and `mod+enter` anywhere in the panel,
     * submit the panel instead of reaching the control (caught before it, so a select does not open). Enter in a text
     * field is left to the browser's own form submit (and to fields that use Enter, such as tags).
     */
    function onKeydownCapture(event: KeyboardEvent) {
        if (event.key !== 'Enter' || event.isComposing || event.shiftKey || event.altKey) return;
        const target = event.target instanceof Element ? event.target : null;
        const form = event.currentTarget instanceof HTMLFormElement ? event.currentTarget : null;
        if (!target || !form) return;
        const mod = event.metaKey || event.ctrlKey;
        if (!mod) {
            const control = target.closest(CONTROLS);
            if (!control || target.closest(TEXT) || control.getAttribute('aria-expanded') === 'true') return;
        }
        event.preventDefault();
        event.stopPropagation();
        form.requestSubmit();
    }

    /**
     * Put `data-dirty` on the fields whose filter differs from the applied one (the dot after their label). A field is
     * found by its control id (`<scope>-<name>`), else by a control named after the filter. Runs again when the
     * changed keys do.
     */
    function markDirty(node: HTMLElement) {
        const keys = table.dirtyKeys;
        for (const field of node.querySelectorAll('.form-field[data-dirty]')) field.removeAttribute('data-dirty');
        for (const key of keys) {
            const control = node.querySelector(`#${CSS.escape(`${scope}-${key.replace(/[^\w-]+/g, '-')}`)}`) ?? node.querySelector(`[name="${CSS.escape(key)}"]`);
            control?.closest('.form-field')?.setAttribute('data-dirty', '');
        }
    }
</script>

<form {id} class="data-table-filters" data-floating={floating || undefined} aria-label={t('table.filters')} onsubmit={submit} onkeydowncapture={onKeydownCapture} {@attach markDirty}>
    <FieldScope value={table.filters} layout="grid" id={scope} class="data-table-filters-grid">
        {@render fields(table)}
    </FieldScope>
    <div class="data-table-filters-foot">
        <div class="data-table-filters-status">
            {#if hint}
                <span class="data-table-filters-hint">{hint}</span>
            {/if}
            {#if table.dirty}
                <span class="data-table-pending">
                    <span class="data-table-dirty"></span>
                    {t('table.pending', { count: table.dirtyKeys.length })}
                </span>
            {/if}
        </div>
        <div class="data-table-filters-actions">
            <ButtonElement variant="ghost" size="sm" icon="rotate-ccw" label={t('table.resetDefaults')} onclick={table.resetFilters} />
            <ButtonElement submit size="sm" label={t('table.applyFilters')}>
                <KbdShortcut keys="mod+enter" class="data-table-kbd-inverse" />
            </ButtonElement>
        </div>
    </div>
</form>
