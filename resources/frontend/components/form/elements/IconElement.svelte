<!--
@component
IconElement — an icon name (`tabler:users`) typed in the field, or picked from a searchable grid that the button at its
end opens, like an emoji picker: every Tabler icon (fetched once on first open, lib/ui/icon/tabler.svelte.ts) plus the
registered ones (components/ui/icon). The search box takes the focus, the arrow keys move through the grid, Enter or a
click picks and closes; only the rows in view are drawn. The preview in front of the input shows the
typed icon; an unknown or empty name previews `fallback`, and `tone` colours it (a notification type, a status). The
value is the typed or picked name (a string).

```svelte
<IconElement name="icon" label={t('module.fields.icon')} placeholder="tabler:users" />
<IconElement name="icon" label={t('notifications.fields.icon')} fallback="tabler:alert-triangle" tone="destructive" />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { IconName } from '@/frontend/components/ui/icon';
    import type { FocusOutsideEvent, PointerDownOutsideEvent } from '@/frontend/lib/core/composables/useDismissableLayer.svelte';
    import type { ElementProps } from '@/frontend/types/components/form';

    import { tick } from 'svelte';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { toIconName } from '@/frontend/utils/icon';
    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { icons } from '@/frontend/lib/ui/icon/icons';
    import { tablerSet } from '@/frontend/lib/ui/icon/tabler.svelte';
    import { Popover, PopoverAnchor, PopoverContent, PopoverTrigger } from '@/frontend/components/ui/popover';
    import { InputGroup, InputGroupAddon, InputGroupButton, InputGroupInput } from '@/frontend/components/form/controls/input-group';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    interface Props extends ElementProps {
        placeholder?: string;
        /** the preview while the name is empty or unknown */
        fallback?: IconName;
        /** colour of the preview */
        tone?: 'muted' | 'primary' | 'destructive';
        /** offer the icons whose name starts with this prefix in the picker (all of Tabler by default); `false` leaves only the field */
        suggestions?: string | false;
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
        fallback = 'tabler:point',
        tone = 'muted',
        suggestions = 'tabler:',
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
     * `active` is the grid cell the arrow keys are on (-1: none), `hovered` the one under the pointer; `fromInput`
     * keeps the focus in the field when a click on it opened the picker. The grid draws only the rows between
     * `scrollTop` and the bottom of its `viewHeight` (plus `OVERSCAN` rows each side), `rowHeight` apart.
     */
    const COLUMNS = 8;
    const OVERSCAN = 3;
    let open = $state(false);
    let query = $state('');
    let active = $state(-1);
    let hovered = $state<IconName | null>(null);
    let anchor = $state<HTMLDivElement | null>(null);
    let search = $state<HTMLInputElement | null>(null);
    let grid = $state<HTMLDivElement | null>(null);
    let scrollTop = $state(0);
    let viewHeight = $state(288);
    let rowHeight = $state(40);
    let fromInput = false;
    const text = $derived(field.value ?? '');
    const preview = $derived(toIconName(text.trim(), fallback));
    const offered = $derived(suggestions === false ? [] : collect(suggestions, tablerSet.icons));
    const known = $derived(new Set<string>(offered));
    const chosen = $derived(known.has(text.trim()) ? (text.trim() as IconName) : null);
    const matches = $derived(filter(offered, query));
    const shown = $derived(hovered ?? matches[active] ?? chosen);
    const wantsTabler = $derived(suggestions !== false && 'tabler:'.startsWith(suggestions.slice(0, 7)));
    const loading = $derived(wantsTabler && !tablerSet.icons);
    const rows = $derived(Math.ceil(matches.length / COLUMNS));
    const first = $derived(Math.max(0, Math.floor(scrollTop / rowHeight) - OVERSCAN));
    const last = $derived(Math.min(rows, Math.ceil((scrollTop + viewHeight) / rowHeight) + OVERSCAN));
    const visible = $derived(matches.slice(first * COLUMNS, last * COLUMNS));

    /**
     * the registered icons and, once loaded, every Tabler icon whose name starts with the prefix, sorted
     */
    function collect(prefix: string, tabler: Record<string, string> | null): IconName[] {
        const names = new Set<string>(Object.keys(icons));
        for (const icon of Object.keys(tabler ?? {})) names.add(`tabler:${icon}`);
        return ([...names].filter((icon) => icon.startsWith(prefix)) as IconName[]).sort();
    }

    /**
     * the icons whose name holds every word of the query: first those starting with the whole query, then those where
     * every word starts a part of the name (`brand git` → brand-github), then the rest
     */
    function filter(list: IconName[], input: string): IconName[] {
        const words = input.trim().toLowerCase().replace(/^tabler:/, '').split(/[\s-]+/).filter(Boolean);
        if (!words.length) return list;
        const whole = words.join('-');
        const bare = (icon: string) => icon.slice(icon.indexOf(':') + 1);
        const rank = (name: string) => {
            if (name.startsWith(whole)) return 0;
            const parts = name.split('-');
            return words.every((word) => parts.some((part) => part.startsWith(word))) ? 1 : 2;
        };
        return list
            .map((icon) => ({ icon, name: bare(icon) }))
            .filter(({ name }) => words.every((word) => name.includes(word)))
            .map(({ icon, name }) => ({ icon, rank: rank(name) }))
            .sort((first, second) => first.rank - second.rank)
            .map(({ icon }) => icon);
    }

    /**
     * write a name (or empty it) and validate
     */
    function write(next: string | null) {
        field.value = next;
        field.blur();
    }

    /**
     * take a picked icon and close
     */
    function pick(icon: IconName) {
        write(icon);
        open = false;
    }

    /**
     * empty the field and close
     */
    function clear() {
        write(null);
        open = false;
    }

    /**
     * open with an empty search on the chosen icon
     */
    function prepare() {
        query = '';
        hovered = null;
        active = -1;
        scrollTop = 0;
        if (loading) void tablerSet.load().then(() => tick().then(() => !query && active < 0 && reveal(chosen ? matches.indexOf(chosen) : -1, true)));
        void tick().then(() => {
            measure();
            reveal(chosen ? matches.indexOf(chosen) : -1, true);
        });
    }

    /**
     * the grid's height and the distance between two rows of cells, as drawn
     */
    function measure() {
        const cell = grid?.querySelector<HTMLElement>('.form-icon-cell');
        if (!grid || !cell) return;
        viewHeight = grid.clientHeight;
        rowHeight = cell.offsetHeight + (parseFloat(getComputedStyle(cell.parentElement ?? cell).rowGap) || 0);
    }

    /**
     * the trigger opened the picker
     */
    function openChange(next: boolean) {
        if (next) prepare();
    }

    /**
     * a click in the field opens the picker and leaves the caret where it is
     */
    function openFromInput() {
        if (open || field.disabled || !offered.length) return;
        prepare();
        fromInput = true;
        open = true;
    }

    /**
     * Down in the field opens the picker
     */
    function fieldKeydown(event: KeyboardEvent) {
        if (event.key !== 'ArrowDown' || open || !offered.length) return;
        event.preventDefault();
        prepare();
        open = true;
    }

    /**
     * a new search starts on its first match
     */
    function searchInput(event: Event & { currentTarget: EventTarget & HTMLInputElement }) {
        query = event.currentTarget.value;
        hovered = null;
        active = query.trim() ? 0 : -1;
        scrollTop = 0;
        if (grid) grid.scrollTop = 0;
    }

    /**
     * the arrow keys move through the grid, Enter picks
     */
    function searchKeydown(event: KeyboardEvent) {
        const steps: Record<string, number> = { ArrowRight: 1, ArrowLeft: -1, ArrowDown: COLUMNS, ArrowUp: -COLUMNS };
        if (event.key === 'Enter') {
            event.preventDefault();
            const icon = matches[active] ?? matches[0];
            if (icon) pick(icon);
            return;
        }
        if (!(event.key in steps) || !matches.length) return;
        event.preventDefault();
        hovered = null;
        const from = active < 0 && chosen ? matches.indexOf(chosen) : active;
        active = from < 0 ? 0 : Math.min(Math.max(from + steps[event.key], 0), matches.length - 1);
        reveal(active);
    }

    /**
     * scroll the grid (only the grid, never the page) so the cell at an index shows, in the middle or just inside the edge
     */
    function reveal(index: number, center = false) {
        if (!grid || index < 0) return;
        const top = Math.floor(index / COLUMNS) * rowHeight;
        const height = rowHeight;
        if (center) grid.scrollTop = top - (grid.clientHeight - height) / 2;
        else if (top < grid.scrollTop) grid.scrollTop = top;
        else if (top + height > grid.scrollTop + grid.clientHeight) grid.scrollTop = top + height - grid.clientHeight;
        scrollTop = grid.scrollTop;
    }

    /**
     * a click in the field (or on its buttons) keeps the picker open
     */
    function interactOutside(event: PointerDownOutsideEvent | FocusOutsideEvent) {
        if (anchor?.contains(event.target as Node)) event.preventDefault();
    }

    /**
     * the search box takes the focus, unless a click in the field opened the picker
     */
    function openAutoFocus(event: Event) {
        event.preventDefault();
        if (!fromInput) search?.focus();
        fromInput = false;
    }
</script>

<FormField {label} labelFor={field.id} {description} {info} error={field.error} {columns} auto {horizontal} {required} {showIf} class={className}>
    <Popover bind:open onOpenChange={openChange}>
        <PopoverAnchor bind:ref={anchor} class="form-icon-anchor">
            <InputGroup class="form-icon" data-disabled={field.disabled ? '' : undefined}>
                <InputGroupAddon class="form-icon-preview" data-tone={tone}>
                    <Icon name={preview} />
                </InputGroupAddon>
                <InputGroupInput
                    id={field.id}
                    name={field.name}
                    value={text}
                    {placeholder}
                    autocomplete="off"
                    spellcheck={false}
                    {required}
                    disabled={field.disabled}
                    aria-invalid={field.error ? true : undefined}
                    class="form-icon-input"
                    onclick={openFromInput}
                    onkeydown={fieldKeydown}
                    oninput={(event) => (field.value = event.currentTarget.value)}
                    onblur={field.blur}
                />
                {#if (text && !required && !field.disabled) || offered.length}
                    <InputGroupAddon align="inline-end">
                        {#if text && !required && !field.disabled}
                            <InputGroupButton size="icon-xs" aria-label={t('form.clear')} title={t('form.clear')} onclick={clear}>
                                <Icon name="x" />
                            </InputGroupButton>
                        {/if}
                        {#if offered.length}
                            <PopoverTrigger>
                                {#snippet child({ props })}
                                    <InputGroupButton {...props} size="icon-xs" disabled={field.disabled} aria-label={t('form.icon.pick')} title={t('form.icon.pick')}>
                                        <Icon name="chevron-down" />
                                    </InputGroupButton>
                                {/snippet}
                            </PopoverTrigger>
                        {/if}
                    </InputGroupAddon>
                {/if}
            </InputGroup>
        </PopoverAnchor>
        <PopoverContent class="form-icon-picker" align="start" collisionPadding={8} onInteractOutside={interactOutside} onOpenAutoFocus={openAutoFocus}>
            <InputGroup class="form-icon-search">
                <InputGroupAddon>
                    <Icon name="search" />
                </InputGroupAddon>
                <InputGroupInput bind:ref={search} type="search" value={query} placeholder={t('form.icon.search')} autocomplete="off" spellcheck={false} aria-label={t('form.icon.search')} oninput={searchInput} onkeydown={searchKeydown} />
                <InputGroupAddon align="inline-end" class="form-icon-count">{t('form.icon.count', { count: matches.length })}</InputGroupAddon>
            </InputGroup>
            {#if matches.length}
                <div bind:this={grid} class="form-icon-grid" role="group" aria-label={t('form.icon.pick')} onscroll={() => (scrollTop = grid?.scrollTop ?? 0)} onmouseleave={() => (hovered = null)}>
                    <div class="form-icon-rows" style:height="{rows * rowHeight}px">
                        <div class="form-icon-window" style:transform="translateY({first * rowHeight}px)">
                            {#each visible as icon, offset (icon)}
                                {@const index = first * COLUMNS + offset}
                                <button
                                    type="button"
                                    tabindex="-1"
                                    class="form-icon-cell"
                                    title={icon}
                                    aria-label={icon}
                                    aria-pressed={icon === chosen}
                                    data-active={index === active ? '' : undefined}
                                    onmouseenter={() => (hovered = icon)}
                                    onclick={() => pick(icon)}
                                >
                                    <Icon name={icon} />
                                </button>
                            {/each}
                        </div>
                    </div>
                </div>
            {:else}
                <div class="form-icon-empty">
                    <Icon name="tabler:search" />
                    <p>{t('form.icon.empty', { query: query.trim() })}</p>
                    <p>{t('form.icon.emptyHint')}</p>
                </div>
            {/if}
            {#if loading}
                <p class="form-icon-status">{t(tablerSet.failed ? 'form.icon.loadFailed' : 'form.icon.loading')}</p>
            {/if}
            {#if shown || (text && !required)}
                <div class="form-icon-footer">
                    {#if shown}
                        <span class="form-icon-footer-preview"><Icon name={shown} /></span>
                        <span class="form-icon-footer-name">
                            {shown}
                            <small>{shown === chosen && !hovered && active < 0 ? t('form.icon.chosen') : t('form.icon.pickHint')}</small>
                        </span>
                    {/if}
                    {#if text && !required}
                        <Button type="button" size="sm" variant="ghost" class="form-icon-clear" onclick={clear}>{t('form.clear')}</Button>
                    {/if}
                </div>
            {/if}
        </PopoverContent>
    </Popover>
</FormField>
