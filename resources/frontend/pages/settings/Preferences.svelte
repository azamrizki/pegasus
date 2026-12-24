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
    import { onMount, untrack } from 'svelte';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { motionPreference, setMotionPreference } from '@/frontend/utils/motion';

    import SettingsController from '@/frontend/wayfinder/actions/App/Http/Controllers/SettingsController';
    import { PageTitle } from '@/frontend/components/page';
    import { ComboboxElement, FieldScope } from '@/frontend/components/form';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Icon } from '@/frontend/components/ui/icon';
    import { ToggleGroup, ToggleGroupItem } from '@/frontend/components/ui/toggle-group';

    /**
     * define types
     */
    type Theme = 'light' | 'dark' | 'system';
    type ContentWidth = 'full' | 'contained';
    type Surface = 'contrast' | 'flat';
    type SidebarStyle = 'colorful' | 'flat';

    type Preferences = { theme: Theme; locale: string; layout: ContentWidth; motion: MotionPreference; surface: Surface; sidebar: SidebarStyle };

    interface Option {
        value: string;
        label: string;
        /** the option's tooltip */
        description?: string;
        icon?: IconName;
    }

    interface Props {
        themes: Theme[];
        /** every timezone identifier */
        timezones: string[];
        /** the operator's own display timezone, null when they follow the default */
        timezone: string | null;
        /** the default display timezone (Web Config, else the server's) */
        defaultTimezone: string;
    }

    /**
     * define props
     */
    let { themes, timezones, timezone, defaultTimezone }: Props = $props();

    /**
     * define initialization
     */
    const i18n = useI18n();
    const { t } = i18n;

    /**
     * define variable
     *
     * The inline script in app.blade.php applies the saved theme (localStorage `theme`, absent = system), content
     * width (localStorage `layout`, absent = full), surface (`surface`, absent = contrast), sidebar style (`sidebar`,
     * absent = colorful) and animations (localStorage `motion`, absent = the system's reduced-motion setting) before
     * first paint, so they are only read back once mounted.
     */
    let preferences = $state<Preferences>({ theme: 'system', locale: i18n.locale, layout: 'full', motion: 'full', surface: 'contrast', sidebar: 'colorful' });
    const themeIcons: Record<Theme, IconName> = {
        light: 'tabler:sun',
        dark: 'tabler:moon',
        system: 'tabler:device-desktop',
    };
    const themeOptions = $derived<Option[]>(themes.map((option) => ({ value: option, label: t(`theme.${option}`), icon: themeIcons[option] })));
    const layoutOptions = $derived<Option[]>([
        { value: 'full', label: t('contentWidth.full'), icon: 'maximize-2' },
        { value: 'contained', label: t('contentWidth.contained'), icon: 'minimize-2' },
    ]);
    const surfaceOptions = $derived<Option[]>([
        { value: 'contrast', label: t('surface.contrast'), description: t('surface.contrastHint'), icon: 'tabler:layout-cards' },
        { value: 'flat', label: t('surface.flat'), description: t('surface.flatHint'), icon: 'tabler:square' },
    ]);
    const sidebarOptions = $derived<Option[]>([
        { value: 'colorful', label: t('sidebarStyle.colorful'), description: t('sidebarStyle.colorfulHint'), icon: 'tabler:photo' },
        { value: 'flat', label: t('sidebarStyle.flat'), description: t('sidebarStyle.flatHint'), icon: 'tabler:layout-sidebar-left-expand' },
    ]);
    const motionOptions = $derived<Option[]>([
        { value: 'full', label: t('motion.full'), description: t('motion.fullHint'), icon: 'tabler:sparkles' },
        { value: 'reduced', label: t('motion.reduced'), description: t('motion.reducedHint'), icon: 'tabler:player-pause' },
    ]);
    const localeOptions = $derived<Option[]>(i18n.locales.map((code) => ({ value: code, label: t(`language.${code}`) })));
    /** the timezone choice, `''` = follow the default; stored on the account, so it follows the operator */
    let timezoneChoice = $state({ timezone: untrack(() => timezone ?? '') });
    const timezoneOptions = $derived<Option[]>([{ value: '', label: t('timezone.default', { timezone: defaultTimezone }) }, ...timezones.map((zone) => ({ value: zone, label: zone }))]);

    onMount(() => {
        const saved = localStorage.getItem('theme');
        preferences.theme = saved === 'light' || saved === 'dark' ? saved : 'system';
        preferences.layout = document.documentElement.dataset.layout === 'contained' ? 'contained' : 'full';
        preferences.motion = motionPreference();
        preferences.surface = document.documentElement.dataset.surface === 'flat' ? 'flat' : 'contrast';
        preferences.sidebar = document.documentElement.dataset.sidebar === 'flat' ? 'flat' : 'colorful';
    });

    /**
     * the locale follows the server: the response of a change carries the new one
     */
    $effect(() => {
        preferences.locale = i18n.locale;
    });

    /**
     * the timezone follows the server too
     */
    $effect(() => {
        timezoneChoice.timezone = timezone ?? '';
    });

    /**
     * a segment was pressed: pressing the current one again (which a toggle group would clear) changes nothing
     */
    function choose(name: keyof Preferences, value: string) {
        if (!value || value === preferences[name]) return;
        (preferences as Record<keyof Preferences, string>)[name] = value;
        change(name, value);
    }

    /**
     * a choice changed: apply it
     */
    function change(name: string, value: unknown) {
        if (name === 'theme') setTheme(value as Theme);
        else if (name === 'layout') setLayout(value as ContentWidth);
        else if (name === 'motion') setMotionPreference(value as MotionPreference);
        else if (name === 'surface' || name === 'sidebar') setLook(name, value as Surface | SidebarStyle);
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
     * the surface (page against cards) or the sidebar style: `flat` goes on <html> (tokens.css, layouts/sidebar.css),
     * the default removes it; remembered in this browser
     */
    function setLook(name: 'surface' | 'sidebar', next: Surface | SidebarStyle) {
        if (next === 'flat') document.documentElement.dataset[name] = 'flat';
        else delete document.documentElement.dataset[name];
        localStorage.setItem(name, next);
    }

    /**
     * store the display timezone (`''` follows the default again); the reload shows every time in it
     */
    function setTimezone(next: unknown) {
        const value = typeof next === 'string' ? next : '';
        if (value === (timezone ?? '')) return;
        router.put(SettingsController.updatePreferences.url(), { timezone: value }, { preserveScroll: true });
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

{#snippet row(name: keyof Preferences, title: string, description: string, options: Option[])}
    <div class="settings-row">
        <div class="settings-row-text">
            <p class="settings-row-title" id="preference-{name}">{title}</p>
            <p class="settings-row-description">{description}</p>
        </div>
        <ToggleGroup type="single" value={preferences[name]} onValueChange={(value) => choose(name, value)} aria-labelledby="preference-{name}" class="settings-segment">
            {#each options as option (option.value)}
                <ToggleGroupItem value={option.value} title={option.description} class="settings-segment-item">
                    {#if option.icon}<Icon name={option.icon} />{/if}
                    {option.label}
                </ToggleGroupItem>
            {/each}
        </ToggleGroup>
    </div>
{/snippet}

<Card class="settings-card">
    <CardHeader>
        <CardTitle>{t('theme.title')}</CardTitle>
        <CardDescription>{t('settings.preferences.appearanceHint')}</CardDescription>
    </CardHeader>
    <CardContent class="settings-rows">
        {@render row('theme', t('theme.label'), t('theme.description'), themeOptions)}
        {@render row('layout', t('contentWidth.title'), t('contentWidth.description'), layoutOptions)}
        {@render row('surface', t('surface.title'), t('surface.description'), surfaceOptions)}
        {@render row('sidebar', t('sidebarStyle.title'), t('sidebarStyle.description'), sidebarOptions)}
        {@render row('motion', t('motion.title'), t('motion.description'), motionOptions)}
    </CardContent>
</Card>

<Card class="settings-card">
    <CardContent class="settings-rows">
        {@render row('locale', t('language.title'), t('language.description'), localeOptions)}
        <div class="settings-row">
            <div class="settings-row-text">
                <p class="settings-row-title">{t('timezone.title')}</p>
                <p class="settings-row-description">{t('timezone.description')}</p>
            </div>
            <FieldScope bind:value={timezoneChoice} layout="stack" class="settings-row-field" onchange={(_, value) => setTimezone(value)}>
                <ComboboxElement name="timezone" placeholder={t('timezone.search')} emptyText={t('timezone.empty')} options={timezoneOptions} />
            </FieldScope>
        </div>
    </CardContent>
</Card>
