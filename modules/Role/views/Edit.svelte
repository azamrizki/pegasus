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
    interface Role {
        id: number;
        name: string;
        requires_2fa: boolean;
        permissions: string[];
    }

    interface Props {
        role: Role;
        permissions: PermissionItem[];
        modules: ModuleOption[];
    }

    /**
     * define props
     *
     * `permissions` holds only what the operator may grant; the server refuses to open a role granting more.
     */
    let { role, permissions, modules }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
</script>

<PageTitle title={t('role.editTitle', { name: role.name })} />

<RoleForm action={RoleController.update(role.id)} title={t('role.editHeading')} subtitle={role.name} {role} {permissions} {modules} historyId={role.id} />
