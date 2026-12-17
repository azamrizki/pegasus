<!--
@component
SettingsLayout — the settings section's nested persistent layout: the section nav (a left column on desktop, a
scrollable tab row on mobile) beside the page. Security (password, two-factor, PIN, sessions) is one nav item; its
pages keep their own URLs and share a tab row above the page. Pages use it after AppLayout: `layout = [AppLayout, SettingsLayout]`.
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { IconName } from '@/frontend/components/ui/icon';

    import { Link, page } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import SettingsController from '@/frontend/wayfinder/actions/App/Http/Controllers/SettingsController';
    import PinSettingsController from '@/frontend/wayfinder/actions/Modules/Auth/Http/Controllers/PinSettingsController';
    import TwoFactorSettingsController from '@/frontend/wayfinder/actions/Modules/Auth/Http/Controllers/TwoFactorSettingsController';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Props {
        children?: Snippet;
    }

    interface NavItem {
        key: string;
        href: string;
        icon: IconName;
    }

    /**
     * define props
     */
    let { children }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const security: NavItem[] = [
        { key: 'password', href: SettingsController.password.url(), icon: 'tabler:key' },
        { key: 'twoFactor', href: TwoFactorSettingsController.show.url(), icon: 'tabler:shield-check' },
        { key: 'pin', href: PinSettingsController.show.url(), icon: 'tabler:lock' },
        { key: 'sessions', href: SettingsController.sessions.url(), icon: 'tabler:device-desktop' },
    ];

    const items: NavItem[] = [
        { key: 'profile', href: SettingsController.profile.url(), icon: 'tabler:user' },
        { key: 'security', href: security[0].href, icon: 'tabler:shield-lock' },
        { key: 'preferences', href: SettingsController.preferences.url(), icon: 'tabler:palette' },
    ];

    const path = $derived(page.url.split('?')[0]);
    const inSecurity = $derived(security.some((item) => item.href === path));

    /**
     * the nav item of the page shown: Security for every one of its tabs
     */
    function current(item: NavItem): boolean {
        return item.key === 'security' ? inSecurity : path === item.href;
    }
</script>

<div class="settings">
    <div class="settings-body">
        <nav class="settings-nav" aria-label={t('settings.nav.label')}>
            {#each items as item (item.key)}
                <Link href={item.href} class="settings-nav-link" aria-current={current(item) ? 'page' : undefined} preserveScroll>
                    <Icon name={item.icon} />
                    {t(`settings.nav.${item.key}`)}
                </Link>
            {/each}
        </nav>

        <div class="settings-content">
            {#if inSecurity}
                <nav class="settings-tabs" aria-label={t('settings.nav.security')}>
                    {#each security as item (item.key)}
                        <Link href={item.href} class="settings-tab" aria-current={path === item.href ? 'page' : undefined} preserveScroll>
                            <Icon name={item.icon} />
                            {t(`settings.nav.${item.key}`)}
                        </Link>
                    {/each}
                </nav>
            {/if}
            {@render children?.()}
        </div>
    </div>
</div>
