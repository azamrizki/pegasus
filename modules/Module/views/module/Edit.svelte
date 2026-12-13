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
    import type { ModuleFormOptions, ModuleValues } from './types';

    import { useI18n } from '@/frontend/composables/useI18n';

    import ModuleController from '@/frontend/wayfinder/actions/Modules/Module/Http/Controllers/ModuleController';
    import { Card, CardContent, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Icon } from '@/frontend/components/ui/icon';
    import { PageTitle } from '@/frontend/components/page';
    import ModuleForm from './partials/ModuleForm.svelte';

    /**
     * define types
     */
    interface Props extends ModuleFormOptions {
        module: ModuleValues & { id: number; alias: string | null };
    }

    /**
     * define props
     */
    let { module, groupOptions, parentOptions, permissionOptions }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
</script>

<PageTitle title={t('module.edit.title', { name: module.label })} />

<div class="crud-page module-page">
    <Card class="crud-card">
        <CardHeader>
            <CardTitle class="module-card-title">
                <Icon name="tabler:apps" />{t('module.edit.heading')}
                <span class="module-card-subtle">{module.label}</span>
            </CardTitle>
        </CardHeader>
        <CardContent>
            {#key module.id}
                <ModuleForm action={ModuleController.update(module.id)} values={module} {groupOptions} {parentOptions} {permissionOptions} />
            {/key}
        </CardContent>
    </Card>
</div>
