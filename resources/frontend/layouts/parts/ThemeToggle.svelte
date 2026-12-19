<script lang="ts">
    /**
     * define import
     */
    import { onMount } from 'svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import { Button } from '@/frontend/components/ui/button';
    import { DropdownMenu, DropdownMenuContent, DropdownMenuRadioGroup, DropdownMenuRadioItem, DropdownMenuTrigger } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    type Theme = 'light' | 'dark' | 'system';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     *
     * The inline script in app.blade.php applies the saved theme (localStorage `theme`, absent = system)
     * before first paint, so the choice is only read back once mounted. The sun/moon swap follows the
     * `dark` class through CSS, so it is right during SSR too.
     */
    let theme = $state<Theme>('system');
    const themes: { value: Theme; icon: 'tabler:sun' | 'tabler:moon' | 'tabler:device-desktop' }[] = [
        { value: 'light', icon: 'tabler:sun' },
        { value: 'dark', icon: 'tabler:moon' },
        { value: 'system', icon: 'tabler:device-desktop' },
    ];

    onMount(() => {
        readSaved();

        /** follow the operating system while the choice is "system" */
        const media = matchMedia('(prefers-color-scheme: dark)');
        const follow = () => {
            if (theme === 'system') apply('system');
        };
        media.addEventListener('change', follow);
        return () => media.removeEventListener('change', follow);
    });

    /**
     * read the saved choice back; the command palette may have switched it since
     */
    function readSaved() {
        const saved = localStorage.getItem('theme');
        theme = saved === 'light' || saved === 'dark' ? saved : 'system';
    }

    /**
     * put the `dark` class on <html> for a theme
     */
    function apply(next: Theme) {
        const dark = next === 'system' ? matchMedia('(prefers-color-scheme: dark)').matches : next === 'dark';
        document.documentElement.classList.toggle('dark', dark);
    }

    /**
     * switch the theme and remember it ("system" forgets the saved one)
     */
    function setTheme(value: string) {
        if (value !== 'light' && value !== 'dark' && value !== 'system') return;
        theme = value;
        apply(value);
        if (value === 'system') localStorage.removeItem('theme');
        else localStorage.setItem('theme', value);
    }
</script>

<DropdownMenu onOpenChange={(next) => next && readSaved()}>
    <DropdownMenuTrigger>
        {#snippet child({ props })}
            <Button {...props} variant="ghost" size="icon-sm" class="theme-toggle" aria-label={t('theme.toggle')}>
                <Icon name="tabler:sun" class="theme-toggle-light" />
                <Icon name="tabler:moon" class="theme-toggle-dark" />
            </Button>
        {/snippet}
    </DropdownMenuTrigger>
    <DropdownMenuContent align="end">
        <DropdownMenuRadioGroup value={theme} onValueChange={setTheme}>
            {#each themes as option (option.value)}
                <DropdownMenuRadioItem value={option.value}>
                    <Icon name={option.icon} />
                    {t(`theme.${option.value}`)}
                </DropdownMenuRadioItem>
            {/each}
        </DropdownMenuRadioGroup>
    </DropdownMenuContent>
</DropdownMenu>
