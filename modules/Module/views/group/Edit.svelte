<script module lang="ts">
    /**
     * define layout
     */
    import AppLayout from '@/frontend/layouts/AppLayout.svelte';

    export const layout = AppLayout;
</script>

<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import ModuleGroupController from '@/frontend/actions/Modules/Module/Http/Controllers/ModuleGroupController';
    import { Card, CardContent, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Icon } from '@/frontend/components/ui/icon';
    import GroupForm from './partials/GroupForm.svelte';

    /**
     * define types
     */
    interface Props {
        group: { id: number; alias: string; label: string; active: boolean };
    }

    /**
     * define props
     */
    let { group }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
</script>

<svelte:head>
    <title>{t('moduleGroup.edit.title', { name: group.label })}</title>
</svelte:head>

<div class="crud-page module-page">
    <Card class="crud-card">
        <CardHeader>
            <CardTitle class="module-card-title">
                <Icon name="tabler:category" />{t('moduleGroup.edit.heading')}
                <span class="module-card-subtle">{group.label}</span>
            </CardTitle>
        </CardHeader>
        <CardContent>
            {#key group.id}
                <GroupForm action={ModuleGroupController.update.form(group.id)} values={group} />
            {/key}
        </CardContent>
    </Card>
</div>
