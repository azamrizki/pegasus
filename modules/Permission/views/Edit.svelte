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

    import PermissionController from '@/frontend/wayfinder/actions/Modules/Permission/Http/Controllers/PermissionController';
    import { PageTitle } from '@/frontend/components/page';
    import PermissionForm from './partials/PermissionForm.svelte';

    /**
     * define types
     */
    interface Permission {
        id: number;
        name: string;
    }

    interface Props {
        permission: Permission;
    }

    /**
     * define props
     */
    let { permission }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
</script>

<PageTitle title={t('permission.edit', { name: permission.name })} />

<PermissionForm action={PermissionController.update(permission.id)} title={t('permission.editLabel')} subtitle={permission.name} name={permission.name} />
