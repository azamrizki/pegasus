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
    import { setLayoutProps } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import AppHead from '@/frontend/components/AppHead.svelte';

    /**
     * define initialization
     *
     * A placeholder until the dashboard widgets land.
     */
    const { t } = useI18n();

    setLayoutProps({ title: t('common.dashboard') });
</script>

<AppHead title={t('common.dashboard')} />

<div class="dashboard">
    <div class="dashboard-tiles">
        <div class="dashboard-tile"></div>
        <div class="dashboard-tile"></div>
        <div class="dashboard-tile"></div>
    </div>
    <div class="dashboard-panel"></div>
</div>
