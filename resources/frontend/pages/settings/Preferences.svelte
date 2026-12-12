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

    import SettingsController from '@/frontend/wayfinder/actions/App/Http/Controllers/SettingsController';
    import { PageTitle } from '@/frontend/components/page';
    import { CardRadioElement, FieldScope } from '@/frontend/components/form';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';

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
    let preferences = $state({ theme: 'system' as Theme, locale: i18n.locale });
    const themeIcons: Record<Theme, IconName> = {
        light: 'tabler:sun',
        dark: 'tabler:moon',
        system: 'tabler:device-desktop',
    };
    const themeOptions = $derived(themes.map((option) => ({ value: option, label: t(`theme.${option}`), icon: themeIcons[option] })));
    const localeOptions = $derived(i18n.locales.map((code) => ({ value: code, label: t(`language.${code}`), badge: code.toUpperCase() })));

    onMount(() => {
        const saved = localStorage.getItem('theme');
        preferences.theme = saved === 'light' || saved === 'dark' ? saved : 'system';
    });

    /**
     * the locale follows the server: the response of a change carries the new one
     */
    $effect(() => {
        preferences.locale = i18n.locale;
    });

    /**
     * a choice changed: apply it
     */
    function change(name: string, value: unknown) {
        if (name === 'theme') setTheme(value as Theme);
        else if (name === 'locale') setLocale(String(value));
    }

    /**
     * apply the theme to <html>, remember it in the browser ("system" forgets it) and store it on the account
     */
    function setTheme(next: Theme) {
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

<PageTitle title={t('settings.nav.preferences')} />

<Card class="settings-card">
    <CardHeader>
        <CardTitle>{t('theme.title')}</CardTitle>
        <CardDescription>{t('theme.description')}</CardDescription>
    </CardHeader>
    <CardContent>
        <FieldScope bind:value={preferences} onchange={change}>
            <CardRadioElement name="theme" options={themeOptions} itemColumns={3} />
        </FieldScope>
    </CardContent>
</Card>

<Card class="settings-card">
    <CardHeader>
        <CardTitle>{t('language.title')}</CardTitle>
        <CardDescription>{t('language.description')}</CardDescription>
    </CardHeader>
    <CardContent>
        <FieldScope bind:value={preferences} onchange={change}>
            <CardRadioElement name="locale" options={localeOptions} itemColumns={3} />
        </FieldScope>
    </CardContent>
</Card>
