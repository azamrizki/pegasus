<!--
@component
RecipientPicker — a searchable checkbox list of operators or roles for the compose form, bound to the form field
`name` (the checked options' values, in the order of `options`); rows hidden by the search keep their checked state.
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ElementProps } from '@/frontend/components/form';

    import { useI18n } from '@/frontend/composables/useI18n';

    import { FormField, useField } from '@/frontend/components/form';
    import { Checkbox } from '@/frontend/components/ui/checkbox';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/ui/input';
    import { Label } from '@/frontend/components/ui/label';

    /**
     * define types
     */
    interface Option {
        value: string | number;
        label: string;
    }

    interface Props extends Pick<ElementProps, 'name' | 'showIf'> {
        label: string;
        options: Option[];
    }

    /**
     * define props
     */
    let { name, label, showIf, options }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define injection
     */
    const field = useField<(string | number)[] | null>(() => name);

    /**
     * define variable
     */
    let search = $state('');
    const selected = $derived(Array.isArray(field.value) ? field.value : []);
    const query = $derived(search.trim().toLowerCase());
    const matches = $derived(options.filter((option) => visible(option)).length);

    /**
     * whether an option passes the search
     */
    function visible(option: Option): boolean {
        return option.label.toLowerCase().includes(query);
    }

    /**
     * check or uncheck one option, keeping the order of the options
     */
    function toggle(value: string | number, checked: boolean) {
        const next = new Set(selected);
        if (checked) next.add(value);
        else next.delete(value);
        field.value = options.filter((option) => next.has(option.value)).map((option) => option.value);
        field.blur();
    }

    /**
     * Enter in the search box filters only: it must not submit the form
     */
    function keepFormOpen(event: KeyboardEvent) {
        if (event.key === 'Enter') event.preventDefault();
    }
</script>

<FormField {label} error={field.error} {showIf}>
    <div class="notification-picker" data-invalid={field.error ? '' : undefined} role="group" aria-label={label}>
        <div class="notification-picker-search">
            <Icon name="search" class="notification-picker-search-icon" />
            <Input type="search" bind:value={search} onkeydown={keepFormOpen} placeholder={t('notifications.fields.search')} aria-label={t('notifications.fields.search')} disabled={field.disabled} />
        </div>
        <div class="notification-picker-list">
            {#each options as option (option.value)}
                <div class="notification-picker-item" hidden={!visible(option)}>
                    <Checkbox
                        id="{field.id}-{option.value}"
                        value={String(option.value)}
                        checked={selected.includes(option.value)}
                        onCheckedChange={(checked) => toggle(option.value, checked === true)}
                        disabled={field.disabled}
                    />
                    <Label for="{field.id}-{option.value}">{option.label}</Label>
                </div>
            {/each}
            {#if matches === 0}
                <p class="notification-picker-empty">{t('notifications.fields.noMatch')}</p>
            {/if}
        </div>
    </div>
</FormField>
