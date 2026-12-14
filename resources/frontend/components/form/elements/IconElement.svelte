<!--
@component
IconElement — an icon name (`tabler:users`) typed in the field, or picked from a searchable grid of the registered icons
(components/ui/icon) that the button at its end opens, like an emoji picker: the search box takes the focus, the
arrow keys move through the grid, Enter or a click picks and closes. The preview in front of the input shows the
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
        /** offer the registered icons whose name starts with this prefix in the picker; `false` leaves only the field */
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
     * keeps the focus in the field when a click on it opened the picker.
     */
    const COLUMNS = 8;
    let open = $state(false);
    let query = $state('');
    let active = $state(-1);
    let hovered = $state<IconName | null>(null);
    let anchor = $state<HTMLDivElement | null>(null);
    let search = $state<HTMLInputElement | null>(null);
    let grid = $state<HTMLDivElement | null>(null);
    let fromInput = false;
    const text = $derived(field.value ?? '');
    const preview = $derived(toIconName(text.trim(), fallback));
    const chosen = $derived(text.trim() in icons ? (text.trim() as IconName) : null);
    const offered = $derived(suggestions === false ? [] : (Object.keys(icons).filter((icon) => icon.startsWith(suggestions)) as IconName[]));
    const matches = $derived(filter(offered, query));
    const shown = $derived(hovered ?? matches[active] ?? chosen);

    /**
     * the icons whose name holds every word of the query, those starting with it first
     */
    function filter(list: IconName[], input: string): IconName[] {
        const words = input.trim().toLowerCase().replace(/^tabler:/, '').split(/[\s-]+/).filter(Boolean);
        if (!words.length) return list;
        const bare = (icon: string) => icon.slice(icon.indexOf(':') + 1);
        const found = list.filter((icon) => words.every((word) => bare(icon).includes(word)));
        return found.sort((first, second) => Number(!bare(first).startsWith(words[0])) - Number(!bare(second).startsWith(words[0])));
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
        void tick().then(() => reveal('[aria-pressed="true"]', true));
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
        void tick().then(() => reveal('[data-active]'));
    }

    /**
     * scroll the grid (only the grid, never the page) so a cell shows, in the middle or just inside the edge
     */
    function reveal(selector: string, center = false) {
        const cell = grid?.querySelector<HTMLElement>(selector);
        if (!grid || !cell) return;
        const top = cell.offsetTop;
        if (center) grid.scrollTop = top - (grid.clientHeight - cell.offsetHeight) / 2;
        else if (top < grid.scrollTop) grid.scrollTop = top;
        else if (top + cell.offsetHeight > grid.scrollTop + grid.clientHeight) grid.scrollTop = top + cell.offsetHeight - grid.clientHeight;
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
                <div bind:this={grid} class="form-icon-grid" role="group" aria-label={t('form.icon.pick')} onmouseleave={() => (hovered = null)}>
                    {#each matches as icon, index (icon)}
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
            {:else}
                <div class="form-icon-empty">
                    <Icon name="tabler:search" />
                    <p>{t('form.icon.empty', { query: query.trim() })}</p>
                    <p>{t('form.icon.emptyHint')}</p>
                </div>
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
