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
     * define props
     */
    let { groupOptions, parentOptions, permissionOptions }: ModuleFormOptions = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values: ModuleValues = {
        parent_id: null,
        module_groups_id: null,
        name: '',
        label: '',
        icon: null,
        url: null,
        route_name: null,
        permission: [],
        external: false,
        active: true,
    };
</script>

<PageTitle title={t('module.create.title')} />

<div class="crud-page module-page">
    <Card class="crud-card">
        <CardHeader>
            <CardTitle class="module-card-title"><Icon name="tabler:apps" />{t('module.create.heading')}</CardTitle>
        </CardHeader>
        <CardContent>
            <ModuleForm action={ModuleController.store()} {values} {groupOptions} {parentOptions} {permissionOptions} provisionHint />
        </CardContent>
    </Card>
</div>
