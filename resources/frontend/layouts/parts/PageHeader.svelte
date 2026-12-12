<script lang="ts">
    /**
     * define import
     */
    import type { PageHeader } from '@/frontend/types';

    import { page } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { toIconName } from '@/frontend/utils/icon';

    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     *
     * Drawn by AppLayout above every page that has a `pageHeader` (sent by Controller::render()): the menu icon and
     * label, and a line under them. That line is the controller's `description`, else it comes from the action at
     * the end of the page component (`Operator::Index` → `pageHeader.index` → "Operators list"), filled with the
     * module label (the part before ` > `). Pages without a matching key show the title alone.
     */
    const header = $derived((page.props.pageHeader as PageHeader | null | undefined) ?? null);
    const subtitle = $derived.by(() => {
        if (!header) return null;
        if (header.description) return header.description;
        const component = String(page.component);
        if (!component.includes('::')) return null;
        const action = component.split('::')[1]?.split('/').pop()?.toLowerCase();
        if (!action) return null;
        const key = `pageHeader.${action}`;
        const text = t(key, { module: header.label.split(' > ')[0] });
        return text === key ? null : text;
    });
</script>

{#if header}
    <div class="page-header">
        {#if header.icon}
            <Icon name={toIconName(header.icon)} class="page-header-icon" />
        {/if}
        <div class="page-header-text">
            <h1 class="page-header-title">{header.label}</h1>
            {#if subtitle}
                <p class="page-header-subtitle">{subtitle}</p>
            {/if}
        </div>
    </div>
{/if}
