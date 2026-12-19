<!--
@component
CommandPalette — the global search (Ctrl/⌘ K, or the "Search…" button of the Topbar). Empty: the recent pages,
the actions ("Add …" per module the operator may create in, theme, lock) and the settings. Typing: the menu pages,
actions and settings matching the term, plus the records the server finds (`/api/command/search`, one group per
module provider, after a 200 ms pause and from two characters). ↑/↓ move, Enter opens, Esc closes.
-->
<script lang="ts">
    /**
     * define import
     */
    import type { CommandAction, CommandPage, CommandRecordGroup, CommandSearchPayload, CommandSegment, ModulesPayload } from '@/frontend/types';

    import { page, router } from '@inertiajs/svelte';
    import { onMount } from 'svelte';
    import { useCan } from '@/frontend/composables/useCan';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { buildMenu } from '@/frontend/composables/useModuleMenu.svelte';
    import { useShortcut } from '@/frontend/composables/useShortcut';
    import { screenLock } from '@/frontend/stores/lock.svelte';
    import { flattenPages, highlight, matchScore, readRecent, recentPages, rememberVisit } from '@/frontend/utils/command';
    import { toIconName } from '@/frontend/utils/icon';
    import { lockScreen } from '@/frontend/utils/lock';

    import ApiController from '@/frontend/wayfinder/actions/App/Http/Controllers/ApiController';
    import CommandController from '@/frontend/wayfinder/actions/App/Http/Controllers/CommandController';
    import SettingsController from '@/frontend/wayfinder/actions/App/Http/Controllers/SettingsController';
    import { StatusBadge } from '@/frontend/components/page';
    import { Button } from '@/frontend/components/ui/button';
    import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from '@/frontend/components/ui/command';
    import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/frontend/components/ui/dialog';
    import { Icon } from '@/frontend/components/ui/icon';
    import { KbdShortcut } from '@/frontend/components/ui/kbd';

    /**
     * define types
     *
     * A local entry (action or setting): its icon and what it does. None of them has an app-wide shortcut to show.
     */
    interface Entry {
        id: string;
        label: string;
        icon: string;
        run: () => void;
    }

    /**
     * define initialization
     */
    const { t } = useI18n();
    const can = useCan();
    const shortcut = useShortcut();

    /**
     * define variable
     *
     * The menu tree and the "Add …" actions are fetched the first time the palette opens (and again for another
     * operator), so a page load costs nothing extra. Record groups replace each other per term; `loading` covers the
     * pause and the request.
     */
    const SEARCH_DELAY = 200;
    const MIN_LENGTH = 2;
    const RECENT_LIMIT = 5;
    const PAGE_LIMIT = 8;

    let open = $state(false);
    /** a pointer resting where the dialog opens must not pick an item: only a real move does */
    let pointerIdle = $state(true);
    let query = $state('');
    let dark = $state(false);
    let loading = $state(false);
    let recent = $state.raw<string[]>([]);
    let menu = $state.raw<ModulesPayload | null>(null);
    let addActions = $state.raw<CommandAction[]>([]);
    let records = $state.raw<CommandRecordGroup[]>([]);
    let loadedFor: number | null = null;
    let timer: ReturnType<typeof setTimeout> | undefined;
    let request: AbortController | null = null;

    const term = $derived(query.trim());
    const pages = $derived(flattenPages(buildMenu(menu, can)));
    const recentList = $derived(recentPages(recent, pages, RECENT_LIMIT));
    const actions = $derived<Entry[]>([
        ...addActions.map((action) => ({
            id: `add:${action.url}`,
            label: action.label,
            icon: 'plus',
            run: () => visit(action.url),
        })),
        {
            id: 'theme',
            label: t(dark ? 'command.themeLight' : 'command.themeDark'),
            icon: dark ? 'tabler:sun' : 'tabler:moon',
            run: toggleTheme,
        },
        ...(page.props.auth.pin
            ? [{ id: 'lock', label: t('common.lockScreen'), icon: 'tabler:lock', run: () => void lockScreen(page.url) }]
            : []),
    ]);
    const settings = $derived<Entry[]>([
        { id: 'profile', label: t('settings.nav.profile'), icon: 'tabler:user', run: () => visit(SettingsController.profile.url()) },
        { id: 'security', label: t('settings.nav.security'), icon: 'tabler:shield-lock', run: () => visit(SettingsController.password.url()) },
        { id: 'preferences', label: t('settings.nav.preferences'), icon: 'tabler:settings', run: () => visit(SettingsController.preferences.url()) },
        { id: 'logout', label: t('common.logout'), icon: 'tabler:logout', run: () => router.post('/auth/logout') },
    ]);

    /** the menu pages matching the term (label first, then the menu path), best first */
    const matchedPages = $derived(
        pages
            .map((item) => ({ item, score: Math.max(matchScore(item.label, term), matchScore(item.path, term) * 0.5) }))
            .filter((entry) => entry.score > 0)
            .sort((a, b) => b.score - a.score)
            .slice(0, PAGE_LIMIT)
            .map((entry) => entry.item),
    );
    const matchedActions = $derived(actions.filter((entry) => matchScore(entry.label, term) > 0));
    const matchedSettings = $derived(settings.filter((entry) => matchScore(entry.label, term) > 0));

    /** the value of the item listed first: the menu, actions and records load after the dialog opens */
    const firstValue = $derived.by(() => {
        const pageList = term ? matchedPages : recentList;
        const record = term ? records.find((group) => group.items.length) : undefined;
        const entry = (term ? [...matchedActions, ...matchedSettings] : [...actions, ...settings])[0];
        if (pageList[0]) return `page:${pageList[0].href}`;
        if (record) return `record:${record.key}:${record.items[0].id}`;
        return entry ? `entry:${entry.id}` : '';
    });
    /** the highlighted item */
    let selected = $state('');

    /** a new first item (the list grew above the highlight, or the term changed) takes the highlight */
    $effect(() => {
        selected = firstValue;
    });

    onMount(() => {
        rememberVisit(page.url);

        /** every visited page joins the recent list */
        return router.on('navigate', (event) => rememberVisit(event.detail.page.url));
    });

    /**
     * Ctrl/⌘ K opens the palette and closes it again (also from inside it); never over the lock screen
     */
    function onKeydown(event: KeyboardEvent) {
        if (!shortcut.match(event, 'mod+k') || event.repeat) return;
        event.preventDefault();
        if (open) close();
        else if (!screenLock.locked) show();
    }

    /**
     * open with an empty term, reading the theme and recent pages, and fetch the menu once per operator
     */
    function show() {
        query = '';
        records = [];
        dark = document.documentElement.classList.contains('dark');
        recent = readRecent();
        pointerIdle = true;
        open = true;

        const operatorId = page.props.auth.user?.id ?? null;
        if (loadedFor !== operatorId) {
            loadedFor = operatorId;
            void loadMenu();
        }
    }

    /**
     * close and drop a pending search
     */
    function close() {
        open = false;
        cancelSearch();
    }

    /**
     * the dialog closed itself (Esc, a click outside)
     */
    function onOpenChange(next: boolean) {
        if (!next) cancelSearch();
    }

    /**
     * the module tree (the sidebar's source) and the "Add …" actions; a failure leaves the groups empty
     */
    async function loadMenu() {
        const [tree, list] = await Promise.all([
            getJson<ModulesPayload>(ApiController.modules.url()),
            getJson<CommandAction[]>(CommandController.actions.url()),
        ]);
        if (tree) menu = tree;
        if (list) addActions = list;
    }

    /**
     * a JSON GET with the session, null when it fails or is aborted
     */
    async function getJson<T>(url: string, signal?: AbortSignal): Promise<T | null> {
        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal,
            });
            return response.ok ? ((await response.json()) as T) : null;
        } catch {
            return null;
        }
    }

    /**
     * a new term: search the records once typing pauses, aborting the previous request
     */
    function onSearch(value: string) {
        cancelSearch();
        if (value.trim().length < MIN_LENGTH) {
            records = [];
            return;
        }
        loading = true;
        timer = setTimeout(() => void searchRecords(value.trim()), SEARCH_DELAY);
    }

    /**
     * fetch the record groups of one term; an answer for an older term is dropped
     */
    async function searchRecords(value: string) {
        const controller = new AbortController();
        request = controller;
        const payload = await getJson<CommandSearchPayload>(CommandController.search.url({ query: { q: value } }), controller.signal);
        if (request !== controller) return;
        request = null;
        loading = false;
        records = payload?.groups ?? [];
    }

    /**
     * stop the pending pause and request
     */
    function cancelSearch() {
        clearTimeout(timer);
        request?.abort();
        request = null;
        loading = false;
    }

    /**
     * open an app page (or an external link in a new tab) and close the palette
     */
    function visit(url: string, external = false) {
        close();
        if (external) window.open(url, '_blank', 'noopener');
        else router.visit(url);
    }

    /**
     * switch between light and dark and remember it, as the theme menu does
     */
    function toggleTheme() {
        const next = dark ? 'light' : 'dark';
        document.documentElement.classList.toggle('dark', next === 'dark');
        localStorage.setItem('theme', next);
    }

    /**
     * close the palette and run a local entry
     */
    function runEntry(entry: Entry) {
        close();
        entry.run();
    }
</script>

<svelte:window onkeydown={onKeydown} />

{#snippet marked(segments: CommandSegment[])}{#each segments as segment (segment.at)}{#if segment.match}<mark>{segment.text}</mark>{:else}{segment.text}{/if}{/each}{/snippet}

{#snippet pageItem(item: CommandPage)}
    <CommandItem value={`page:${item.href}`} class="command-palette-item" onSelect={() => visit(item.href, item.external)}>
        <Icon name={toIconName(item.icon, 'file')} />
        <span class="command-palette-title">{@render marked(highlight(item.label, term))}</span>
        {#if item.path}
            <span class="command-palette-subtitle">{@render marked(highlight(item.path, term))}</span>
        {/if}
        <span class="command-palette-end"><KbdShortcut keys="enter" class="command-palette-enter" /></span>
    </CommandItem>
{/snippet}

{#snippet entryItem(entry: Entry)}
    <CommandItem value={`entry:${entry.id}`} class="command-palette-item" onSelect={() => runEntry(entry)}>
        <Icon name={toIconName(entry.icon)} />
        <span class="command-palette-title">{@render marked(highlight(entry.label, term))}</span>
        <span class="command-palette-end"><KbdShortcut keys="enter" class="command-palette-enter" /></span>
    </CommandItem>
{/snippet}

<Button variant="outline" size="sm" class="command-trigger" aria-label={t('command.title')} title={t('command.title')} onclick={show}>
    <Icon name="search" />
    <span class="command-trigger-label">{t('command.trigger')}</span>
    <KbdShortcut keys="mod+k" class="command-trigger-keys" />
</Button>

<Dialog bind:open {onOpenChange}>
    <DialogContent class="command-palette" showCloseButton={false} onpointermove={(event: PointerEvent) => (pointerIdle &&= !(event.movementX || event.movementY))}>
        <DialogTitle class="sr-only">{t('command.title')}</DialogTitle>
        <DialogDescription class="sr-only">{t('command.description')}</DialogDescription>
        <Command bind:value={selected} shouldFilter={false} vimBindings={false} disablePointerSelection={pointerIdle} label={t('command.title')} class="command-palette-command">
            <div class="command-palette-search">
                <CommandInput bind:value={query} onValueChange={onSearch} placeholder={t('command.placeholder')} />
                <span class="command-palette-search-end">
                    {#if loading}
                        <Icon name="loader-circle" class="command-palette-spinner" />
                    {/if}
                    <KbdShortcut keys="escape" />
                </span>
            </div>
            <CommandList class="command-palette-list" label={t('command.title')}>
                {#if !term}
                    {#if recentList.length}
                        <CommandGroup heading={t('command.groups.recent')}>
                            {#each recentList as item (item.id)}
                                {@render pageItem(item)}
                            {/each}
                        </CommandGroup>
                    {/if}
                    <CommandGroup heading={t('command.groups.actions')}>
                        {#each actions as entry (entry.id)}
                            {@render entryItem(entry)}
                        {/each}
                    </CommandGroup>
                    <CommandGroup heading={t('command.groups.settings')}>
                        {#each settings as entry (entry.id)}
                            {@render entryItem(entry)}
                        {/each}
                    </CommandGroup>
                {:else}
                    {#if matchedPages.length}
                        <CommandGroup heading={t('command.groups.pages')}>
                            {#each matchedPages as item (item.id)}
                                {@render pageItem(item)}
                            {/each}
                        </CommandGroup>
                    {/if}
                    {#each records as group (group.key)}
                        <CommandGroup heading={group.label}>
                            {#each group.items as item (item.id)}
                                <CommandItem value={`record:${group.key}:${item.id}`} class="command-palette-item" onSelect={() => visit(item.url)}>
                                    {#if item.initials}
                                        <span class="command-palette-avatar">{item.initials}</span>
                                    {:else}
                                        <Icon name={toIconName(item.icon, 'file')} />
                                    {/if}
                                    <span class="command-palette-title">{@render marked(highlight(item.title, term))}</span>
                                    {#if item.subtitle}
                                        <span class="command-palette-subtitle">{@render marked(highlight(item.subtitle, term))}</span>
                                    {/if}
                                    <span class="command-palette-end">
                                        {#if item.badge}
                                            <StatusBadge tone={item.badge.tone} label={item.badge.label} />
                                        {:else}
                                            <KbdShortcut keys="enter" class="command-palette-enter" />
                                        {/if}
                                    </span>
                                </CommandItem>
                            {/each}
                        </CommandGroup>
                    {/each}
                    {#if matchedActions.length}
                        <CommandGroup heading={t('command.groups.actions')}>
                            {#each matchedActions as entry (entry.id)}
                                {@render entryItem(entry)}
                            {/each}
                        </CommandGroup>
                    {/if}
                    {#if matchedSettings.length}
                        <CommandGroup heading={t('command.groups.settings')}>
                            {#each matchedSettings as entry (entry.id)}
                                {@render entryItem(entry)}
                            {/each}
                        </CommandGroup>
                    {/if}
                    {#if !loading}
                        <CommandEmpty class="command-palette-empty">{t('command.empty')}</CommandEmpty>
                    {/if}
                {/if}
            </CommandList>
            <div class="command-palette-footer">
                <span class="command-palette-key"><KbdShortcut keys="up" /><KbdShortcut keys="down" />{t('command.navigate')}</span>
                <span class="command-palette-key"><KbdShortcut keys="enter" />{t('command.open')}</span>
                <span class="command-palette-key"><KbdShortcut keys="escape" />{t('command.close')}</span>
                <span class="command-palette-hint">{loading ? t('command.loading') : term ? t('command.description') : t('command.hint')}</span>
            </div>
        </Command>
    </DialogContent>
</Dialog>
