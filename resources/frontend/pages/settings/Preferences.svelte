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
    import type { MotionPreference } from '@/frontend/utils/motion';

    import { router } from '@inertiajs/svelte';
    import { onMount } from 'svelte';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { motionPreference, setMotionPreference } from '@/frontend/utils/motion';

    import SettingsController from '@/frontend/wayfinder/actions/App/Http/Controllers/SettingsController';
    import { PageTitle } from '@/frontend/components/page';
    import { CardRadioElement, FieldScope } from '@/frontend/components/form';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';

    /**
     * define types
     */
    type Theme = 'light' | 'dark' | 'system';
    type ContentWidth = 'full' | 'contained';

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
     * The inline script in app.blade.php applies the saved theme (localStorage `theme`, absent = system), content
     * width (localStorage `layout`, absent = full) and animations (localStorage `motion`, absent = the system's
     * reduced-motion setting) before first paint, so they are only read back once mounted.
     */
    let preferences = $state({ theme: 'system' as Theme, locale: i18n.locale, layout: 'full' as ContentWidth, motion: 'full' as MotionPreference });
    const themeIcons: Record<Theme, IconName> = {
        light: 'tabler:sun',
        dark: 'tabler:moon',
        system: 'tabler:device-desktop',
    };
    const themeOptions = $derived(themes.map((option) => ({ value: option, label: t(`theme.${option}`), icon: themeIcons[option] })));
    const layoutOptions = $derived([
        { value: 'full', label: t('contentWidth.full'), icon: 'maximize-2' },
        { value: 'contained', label: t('contentWidth.contained'), icon: 'minimize-2' },
    ]);
    const motionOptions = $derived([
        { value: 'full', label: t('motion.full'), description: t('motion.fullHint'), icon: 'tabler:sparkles' },
        { value: 'reduced', label: t('motion.reduced'), description: t('motion.reducedHint'), icon: 'tabler:player-pause' },
    ]);
    const localeOptions = $derived(i18n.locales.map((code) => ({ value: code, label: t(`language.${code}`), badge: code.toUpperCase() })));

    onMount(() => {
        const saved = localStorage.getItem('theme');
        preferences.theme = saved === 'light' || saved === 'dark' ? saved : 'system';
        preferences.layout = document.documentElement.dataset.layout === 'contained' ? 'contained' : 'full';
        preferences.motion = motionPreference();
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
        else if (name === 'layout') setLayout(value as ContentWidth);
        else if (name === 'motion') setMotionPreference(value as MotionPreference);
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
     * show the content full width or in a centred container, and remember the choice in this browser
     */
    function setLayout(next: ContentWidth) {
        document.documentElement.dataset.layout = next;
        localStorage.setItem('layout', next);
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
        <CardTitle>{t('contentWidth.title')}</CardTitle>
        <CardDescription>{t('contentWidth.description')}</CardDescription>
    </CardHeader>
    <CardContent>
        <FieldScope bind:value={preferences} onchange={change}>
            <CardRadioElement name="layout" options={layoutOptions} itemColumns={3} />
        </FieldScope>
    </CardContent>
</Card>

<Card class="settings-card">
    <CardHeader>
        <CardTitle>{t('motion.title')}</CardTitle>
        <CardDescription>{t('motion.description')}</CardDescription>
    </CardHeader>
    <CardContent>
        <FieldScope bind:value={preferences} onchange={change}>
            <CardRadioElement name="motion" options={motionOptions} itemColumns={3} />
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
