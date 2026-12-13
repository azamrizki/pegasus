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
    import type { ModuleOption, PermissionItem } from '@/frontend/components/form';

    import { useI18n } from '@/frontend/composables/useI18n';

    import RoleController from '@/frontend/wayfinder/actions/Modules/Role/Http/Controllers/RoleController';
    import { PageTitle } from '@/frontend/components/page';
    import RoleForm from './partials/RoleForm.svelte';

    /**
     * define types
     */
    interface Props {
        permissions: PermissionItem[];
        modules: ModuleOption[];
    }

    /**
     * define props
     *
     * `permissions` holds only what the operator may grant.
     */
    let { permissions, modules }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
</script>

<PageTitle title={t('role.createTitle')} />

<RoleForm action={RoleController.store()} title={t('role.createTitle')} {permissions} {modules} />
