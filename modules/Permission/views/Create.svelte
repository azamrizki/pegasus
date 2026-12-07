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

    import PermissionController from '@/frontend/actions/Modules/Permission/Http/Controllers/PermissionController';
    import AppHead from '@/frontend/components/AppHead.svelte';
    import PermissionForm from './partials/PermissionForm.svelte';

    /**
     * define initialization
     */
    const { t } = useI18n();
</script>

<AppHead title={t('permission.create')} />

<PermissionForm action={PermissionController.store.form()} title={t('permission.create')} />
