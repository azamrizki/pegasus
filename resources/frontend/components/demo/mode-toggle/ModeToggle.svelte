<script lang="ts">
    /**
     * define import
     *
     * The example's `h-[1.2rem] w-[1.2rem]` on both icons are left out: on ui.shadcn.com the Button's
     * `[&_svg:not([class*='size-'])]:size-4` beats them by specificity (the icons render at 16px), while
     * here the Button's rule sits in @layer components and any utility would win over it.
     */
    import { Button } from '@/frontend/components/ui/button';
    import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * stand-in for next-themes' setTheme: toggles the `dark` class on <html> and remembers the choice
     * under the same localStorage key the app's inline theme script reads ('system' forgets it)
     */
    function setTheme(theme: 'light' | 'dark' | 'system') {
        const dark = theme === 'system' ? matchMedia('(prefers-color-scheme: dark)').matches : theme === 'dark';
        document.documentElement.classList.toggle('dark', dark);
        if (theme === 'system') localStorage.removeItem('theme');
        else localStorage.setItem('theme', theme);
    }
</script>

<DropdownMenu>
    <DropdownMenuTrigger>
        {#snippet child({ props })}
            <Button variant="outline" size="icon" {...props}>
                <Icon name="sun" class="scale-100 rotate-0 transition-all dark:scale-0 dark:-rotate-90" />
                <Icon name="moon" class="absolute scale-0 rotate-90 transition-all dark:scale-100 dark:rotate-0" />
                <span class="sr-only">Toggle theme</span>
            </Button>
        {/snippet}
    </DropdownMenuTrigger>
    <DropdownMenuContent align="end">
        <DropdownMenuItem onclick={() => setTheme('light')}>Light</DropdownMenuItem>
        <DropdownMenuItem onclick={() => setTheme('dark')}>Dark</DropdownMenuItem>
        <DropdownMenuItem onclick={() => setTheme('system')}>System</DropdownMenuItem>
    </DropdownMenuContent>
</DropdownMenu>
