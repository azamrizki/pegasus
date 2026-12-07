<!--
@component
RecipientPicker — a searchable checkbox list of operators or roles for the compose form. Every checked option is
submitted as `name` (e.g. `operators[]`); rows hidden by the search stay in the form.
-->
<script lang="ts">
    /**
     * define import
     */
    import { Checkbox } from '@/frontend/components/ui/checkbox';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/ui/input';
    import { Label } from '@/frontend/components/ui/label';
    import { useI18n } from '@/frontend/composables/useI18n';

    /**
     * define types
     */
    interface Option {
        value: string | number;
        label: string;
    }

    interface Props {
        options: Option[];
        name: string;
        label: string;
        disabled?: boolean;
        invalid?: boolean;
    }

    /**
     * define props
     */
    let { options, name, label, disabled = false, invalid = false }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const id = $props.id();
    let search = $state('');
    const query = $derived(search.trim().toLowerCase());
    const matches = $derived(options.filter((option) => visible(option)).length);

    /**
     * whether an option passes the search
     */
    function visible(option: Option): boolean {
        return option.label.toLowerCase().includes(query);
    }

    /**
     * Enter in the search box filters only: it must not submit the form
     */
    function keepFormOpen(event: KeyboardEvent) {
        if (event.key === 'Enter') event.preventDefault();
    }
</script>

<div class="notification-picker" data-invalid={invalid || undefined} role="group" aria-label={label}>
    <div class="notification-picker-search">
        <Icon name="search" class="notification-picker-search-icon" />
        <Input type="search" bind:value={search} onkeydown={keepFormOpen} placeholder={t('notifications.fields.search')} aria-label={t('notifications.fields.search')} {disabled} />
    </div>
    <div class="notification-picker-list">
        {#each options as option (option.value)}
            <div class="notification-picker-item" hidden={!visible(option)}>
                <Checkbox id="{id}-{option.value}" {name} value={String(option.value)} {disabled} />
                <Label for="{id}-{option.value}">{option.label}</Label>
            </div>
        {/each}
        {#if matches === 0}
            <p class="notification-picker-empty">{t('notifications.fields.noMatch')}</p>
        {/if}
    </div>
</div>
