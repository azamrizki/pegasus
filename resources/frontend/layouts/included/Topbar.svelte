<script lang="ts">
    /**
     * define import
     */
    import { onMount } from 'svelte';
    import { Breadcrumb, BreadcrumbItem, BreadcrumbLink, BreadcrumbList, BreadcrumbPage, BreadcrumbSeparator } from '@/frontend/components/ui/breadcrumb';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Separator } from '@/frontend/components/ui/separator';
    import { SidebarTrigger } from '@/frontend/components/ui/sidebar';
    import { ToggleGroup, ToggleGroupItem } from '@/frontend/components/ui/toggle-group';

    /**
     * define types
     */
    interface Props {
        appName: string;
        title: string;
    }

    /**
     * define props
     */
    let { appName, title }: Props = $props();

    /**
     * define variable
     *
     * The real theme and content width are set on <html> by the inline script in app.html before
     * first paint, so the toggles read them back once mounted instead of guessing during SSR.
     */
    let dark = $state(false);
    let layout = $state<'full' | 'contained'>('full');

    onMount(() => {
        dark = document.documentElement.classList.contains('dark');
        layout = document.documentElement.dataset.layout === 'contained' ? 'contained' : 'full';
    });

    /**
     * switch the content between full width and a centred container, and remember the choice;
     * clicking the pressed item again (which empties a single toggle group) keeps the current one
     */
    function setLayout(next: string) {
        if (next !== 'full' && next !== 'contained') return;
        layout = next;
        document.documentElement.dataset.layout = next;
        localStorage.setItem('layout', next);
    }

    /**
     * switch between light and dark and remember the choice
     */
    function toggleTheme() {
        dark = !dark;
        document.documentElement.classList.toggle('dark', dark);
        localStorage.setItem('theme', dark ? 'dark' : 'light');
    }
</script>

<header class="app-header">
    <SidebarTrigger class="header-trigger" />
    <Separator orientation="vertical" class="header-divider" />

    <Breadcrumb>
        <BreadcrumbList>
            <BreadcrumbItem class="hidden md:inline-flex">
                <BreadcrumbLink href="/">{appName}</BreadcrumbLink>
            </BreadcrumbItem>
            <BreadcrumbSeparator class="hidden md:block" />
            <BreadcrumbItem>
                <BreadcrumbPage>{title}</BreadcrumbPage>
            </BreadcrumbItem>
        </BreadcrumbList>
    </Breadcrumb>

    <div class="header-actions">
        <ToggleGroup type="single" variant="outline" size="sm" class="header-layout" aria-label="Content width" bind:value={() => layout, setLayout}>
            <ToggleGroupItem value="full" aria-label="Full width">
                <Icon name="maximize-2" />
            </ToggleGroupItem>
            <ToggleGroupItem value="contained" aria-label="Contained">
                <Icon name="minimize-2" />
            </ToggleGroupItem>
        </ToggleGroup>
        <Button variant="ghost" size="icon-sm" aria-label="Notifications">
            <Icon name="bell" />
        </Button>
        <Button variant="ghost" size="icon-sm" aria-label="Toggle theme" onclick={toggleTheme}>
            <Icon name={dark ? 'sun' : 'moon'} />
        </Button>
        <Button variant="outline" size="sm" href="/components" class="hidden sm:inline-flex">
            <Icon name="component" />
            All examples
        </Button>
    </div>
</header>
