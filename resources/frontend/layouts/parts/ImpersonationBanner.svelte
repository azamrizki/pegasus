<!--
@component
ImpersonationBanner — the amber bar at the top of the content column while a superadmin is signed in as another
operator (`auth.impersonator`, ImpersonationService). Says who the session acts as and since when, and switches
back to the superadmin. Renders nothing otherwise.
-->
<script lang="ts">
    /**
     * define import
     */
    import { page, router } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import OperatorController from '@/frontend/wayfinder/actions/Modules/Operator/Http/Controllers/OperatorController';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const impersonator = $derived(page.props.auth.impersonator);
    const user = $derived(page.props.auth.user);
    let leaving = $state(false);

    /**
     * switch back to the superadmin; the server answers with the Operator page
     */
    function leave() {
        if (leaving) return;
        leaving = true;
        router.post(OperatorController.stopImpersonating.url(), {}, { onFinish: () => (leaving = false) });
    }
</script>

{#if impersonator && user}
    <div class="impersonation-banner" role="status">
        <p class="impersonation-banner-text">
            <Icon name="tabler:spy" class="impersonation-banner-icon" />
            <span>
                {t('impersonate.banner.prefix')}
                <b class="impersonation-banner-name">{user.username}</b>{#if user.fullname}&nbsp;({user.fullname}){/if}
                · {t('impersonate.banner.since', { time: impersonator.since })}
            </span>
        </p>
        <Button size="sm" class="impersonation-banner-back" disabled={leaving} onclick={leave}>
            <Icon name="tabler:logout" />
            {t('impersonate.banner.back', { name: impersonator.name })}
        </Button>
    </div>
{/if}
