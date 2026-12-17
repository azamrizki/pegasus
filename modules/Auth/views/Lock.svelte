<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { PageTitle } from '@/frontend/components/page';
    import LockScreen from '@/frontend/layouts/parts/LockScreen.svelte';

    /**
     * define initialization
     */
    const { t } = useI18n();
</script>

<PageTitle title={t('auth.lock.title')} />
<LockScreen standalone />
