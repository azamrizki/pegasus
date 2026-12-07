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

    import RoleController from '@/frontend/actions/Modules/Role/Http/Controllers/RoleController';
    import AppHead from '@/frontend/components/AppHead.svelte';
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

<AppHead title={t('role.createTitle')} />

<RoleForm action={RoleController.store.form()} title={t('role.createTitle')} {permissions} {modules} />
