<script module lang="ts">
    /**
     * define layout
     */
    import AppLayout from '@/frontend/layouts/AppLayout.svelte';
    import SettingsLayout from './partials/SettingsLayout.svelte';

    export const layout = [AppLayout, SettingsLayout];
</script>

<script lang="ts">
    /**
     * define import
     */
    import type { IconName } from '@/frontend/components/ui/icon';

    import { router } from '@inertiajs/svelte';
    import { onMount } from 'svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import SettingsController from '@/frontend/actions/App/Http/Controllers/SettingsController';
    import AppHead from '@/frontend/components/app/AppHead.svelte';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    type Theme = 'light' | 'dark' | 'system';

    interface Props {
        themes: Theme[];
    }

    /**
     * define props
     */
    let { themes }: Props = $props();

    /**
     * define initialization
     */
    const i18n = useI18n();
    const { t } = i18n;

    /**
     * define variable
     *
     * The inline script in app.blade.php applies the saved theme (localStorage `theme`, absent = system) before
     * first paint, so the choice is only read back once mounted.
     */
    let theme = $state<Theme>('system');
    const themeIcons: Record<Theme, IconName> = {
        light: 'tabler:sun',
        dark: 'tabler:moon',
        system: 'tabler:device-desktop',
    };

    onMount(() => {
        const saved = localStorage.getItem('theme');
        theme = saved === 'light' || saved === 'dark' ? saved : 'system';
    });

    /**
     * apply the theme to <html>, remember it in the browser ("system" forgets it) and store it on the account
     */
    function setTheme(next: Theme) {
        theme = next;
        const dark = next === 'system' ? matchMedia('(prefers-color-scheme: dark)').matches : next === 'dark';
        document.documentElement.classList.toggle('dark', dark);
        if (next === 'system') localStorage.removeItem('theme');
        else localStorage.setItem('theme', next);
        router.put(SettingsController.updatePreferences.url(), { theme: next }, { preserveScroll: true, preserveState: true });
    }

    /**
     * store the locale; the response carries the new `locale` and its `translations`
     */
    function setLocale(next: string) {
        if (next === i18n.locale) return;
        router.put(SettingsController.updatePreferences.url(), { locale: next }, { preserveScroll: true });
    }
</script>

<AppHead title={t('settings.nav.preferences')} />

<Card class="settings-card">
    <CardHeader>
        <CardTitle>{t('theme.title')}</CardTitle>
        <CardDescription>{t('theme.description')}</CardDescription>
    </CardHeader>
    <CardContent>
        <div class="settings-options" role="radiogroup" aria-label={t('theme.title')}>
            {#each themes as option (option)}
                <button type="button" role="radio" class="settings-option" aria-checked={theme === option} onclick={() => setTheme(option)}>
                    <Icon name={themeIcons[option]} class="settings-option-icon" />
                    <span class="settings-option-label">{t(`theme.${option}`)}</span>
                </button>
            {/each}
        </div>
    </CardContent>
</Card>

<Card class="settings-card">
    <CardHeader>
        <CardTitle>{t('language.title')}</CardTitle>
        <CardDescription>{t('language.description')}</CardDescription>
    </CardHeader>
    <CardContent>
        <div class="settings-options" role="radiogroup" aria-label={t('language.title')}>
            {#each i18n.locales as code (code)}
                <button type="button" role="radio" class="settings-option" aria-checked={i18n.locale === code} onclick={() => setLocale(code)}>
                    <span class="settings-option-code">{code}</span>
                    <span class="settings-option-label">{t(`language.${code}`)}</span>
                </button>
            {/each}
        </div>
    </CardContent>
</Card>
