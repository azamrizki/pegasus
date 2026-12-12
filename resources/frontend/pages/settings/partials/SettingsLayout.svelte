<!--
@component
SettingsLayout — the settings section's nested persistent layout: the section nav (a left column on desktop, a
scrollable tab row on mobile) beside the page. Pages use it after AppLayout: `layout = [AppLayout, SettingsLayout]`.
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
    const items: NavItem[] = [
        { key: 'profile', href: SettingsController.profile.url(), icon: 'tabler:user' },
        { key: 'password', href: SettingsController.password.url(), icon: 'tabler:key' },
        { key: 'twoFactor', href: TwoFactorSettingsController.show.url(), icon: 'tabler:shield-lock' },
        { key: 'pin', href: PinSettingsController.show.url(), icon: 'tabler:lock' },
        { key: 'sessions', href: SettingsController.sessions.url(), icon: 'tabler:device-desktop' },
        { key: 'preferences', href: SettingsController.preferences.url(), icon: 'tabler:palette' },
    ];

    const path = $derived(page.url.split('?')[0]);
</script>

<div class="settings">
    <header class="settings-heading">
        <h1 class="settings-title">{t('settings.title')}</h1>
        <p class="settings-description">{t('settings.description')}</p>
    </header>

    <div class="settings-body">
        <nav class="settings-nav" aria-label={t('settings.nav.label')}>
            {#each items as item (item.key)}
                <Link href={item.href} class="settings-nav-link" aria-current={path === item.href ? 'page' : undefined} preserveScroll>
                    <Icon name={item.icon} />
                    {t(`settings.nav.${item.key}`)}
                </Link>
            {/each}
        </nav>

        <div class="settings-content">
            {@render children?.()}
        </div>
    </div>
</div>
