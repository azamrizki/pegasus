<script module lang="ts">
    /**
     * define layout
     */
    import AppLayout from '@/frontend/layouts/AppLayout.svelte';

    export const layout = AppLayout;
</script>

<script lang="ts">
    /**
     * define import
     */
    import { onMount } from 'svelte';
    import { SvelteSet } from 'svelte/reactivity';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useToast } from '@/frontend/composables/useToast';

    import LogViewerController from '@/frontend/wayfinder/actions/Modules/Log/Http/Controllers/LogViewerController';
    import { PageTitle } from '@/frontend/components/page';
    import { FieldScope, SelectElement, TextElement } from '@/frontend/components/form';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface LogFile {
        name: string;
        size: number;
        size_label: string;
        modified_at: string;
    }

    interface LogEntry {
        id: number;
        datetime: string | null;
        env: string | null;
        level: string | null;
        message: string;
        details: string | null;
    }

    interface LogPage {
        file: LogFile;
        entries: LogEntry[];
        offset: number;
        hasMore: boolean;
    }

    interface Props {
        files: LogFile[];
        levels: string[];
    }

    /**
     * define props
     */
    let { files, levels }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
    const toast = useToast();

    /**
     * define variable
     *
     * Entries are replaced wholesale (a new file or filter) or appended (older pages), never mutated, so they
     * are raw state; the open details are tracked by entry id. `filter` is the level and search the toolbar's
     * elements write.
     */
    const SEARCH_DEBOUNCE = 350;

    let selected = $state<string | null>(null);
    let current = $state.raw<LogFile | null>(null);
    let entries = $state.raw<LogEntry[]>([]);
    let offset = $state(0);
    let hasMore = $state(false);
    let loading = $state(false);
    let loadingMore = $state(false);
    const filter = $state({ level: '', search: '' });
    const expanded = new SvelteSet<number>();
    const filtered = $derived(filter.level !== '' || filter.search.trim() !== '');

    let controller: AbortController | null = null;
    let timer: ReturnType<typeof setTimeout> | null = null;

    /**
     * fetch one page of entries of the selected file, read back from `before` (the end of the file when null)
     */
    async function fetchPage(before: number | null, signal: AbortSignal): Promise<LogPage> {
        const url = LogViewerController.content.url({
            query: { file: selected, before, level: filter.level || null, search: filter.search.trim() || null },
        });
        const response = await fetch(url, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            signal,
        });
        if (!response.ok) throw new Error(response.statusText);
        return (await response.json()) as LogPage;
    }

    /**
     * open a file (or reload the current one with the current filters) from its newest entry
     */
    async function open(name: string) {
        controller?.abort();
        const request = new AbortController();
        controller = request;
        selected = name;
        loading = true;
        expanded.clear();

        try {
            const page = await fetchPage(null, request.signal);
            current = page.file;
            entries = page.entries;
            offset = page.offset;
            hasMore = page.hasMore;
        } catch (error) {
            if (request.signal.aborted) return;
            entries = [];
            hasMore = false;
            toast.error(t('logViewer.loadFailed'), error instanceof Error && error.message ? error.message : undefined);
        } finally {
            if (controller === request) {
                loading = false;
                controller = null;
            }
        }
    }

    /**
     * append the next, older page of entries
     */
    async function loadOlder() {
        if (!selected || !hasMore || loadingMore || loading) return;
        const request = new AbortController();
        loadingMore = true;

        try {
            const page = await fetchPage(offset, request.signal);
            entries = [...entries, ...page.entries];
            offset = page.offset;
            hasMore = page.hasMore;
        } catch (error) {
            toast.error(t('logViewer.loadFailed'), error instanceof Error && error.message ? error.message : undefined);
        } finally {
            loadingMore = false;
        }
    }

    /**
     * reload the selected file at once for a new level, or once typing pauses for the search
     */
    function changeFilter(name: string) {
        if (name === 'level') changeLevel();
        else changeSearch();
    }

    /**
     * reload the selected file once the level changes
     */
    function changeLevel() {
        if (selected) void open(selected);
    }

    /**
     * reload the selected file once typing pauses
     */
    function changeSearch() {
        if (timer) clearTimeout(timer);
        timer = setTimeout(() => {
            if (selected) void open(selected);
        }, SEARCH_DEBOUNCE);
    }

    /**
     * show or hide the stack trace of an entry
     */
    function toggle(entry: LogEntry) {
        if (expanded.has(entry.id)) expanded.delete(entry.id);
        else expanded.add(entry.id);
    }

    /**
     * open the most recently modified log once mounted, and stop pending work when the page goes away
     */
    onMount(() => {
        if (files.length) void open(files[0].name);

        return () => {
            if (timer) clearTimeout(timer);
            controller?.abort();
        };
    });
</script>

<PageTitle title={t('logViewer.title')} />

<div class="log-viewer">
    <aside class="log-viewer-files" aria-label={t('logViewer.files')}>
        {#each files as file (file.name)}
            <button
                type="button"
                class={['log-viewer-file', { active: selected === file.name }]}
                aria-current={selected === file.name ? 'true' : undefined}
                onclick={() => open(file.name)}
            >
                <span class="log-viewer-file-name">
                    <Icon name="tabler:file-text" />
                    <span>{file.name}</span>
                </span>
                <span class="log-viewer-file-meta">{file.size_label} · {file.modified_at}</span>
            </button>
        {:else}
            <p class="log-viewer-empty">{t('logViewer.noFiles')}</p>
        {/each}
    </aside>

    <section class="log-viewer-main">
        <div class="log-viewer-toolbar">
            <span class="log-viewer-current">
                <Icon name={loading ? 'loader-circle' : 'tabler:file-text'} class={[{ 'animate-spin': loading }]} />
                <span>{selected ?? t('logViewer.pickHint')}</span>
                {#if current}
                    <span class="log-viewer-meta">{current.size_label} · {current.modified_at}</span>
                {/if}
            </span>
            <div class="log-viewer-filters">
                <FieldScope value={filter} layout="inline" disabled={!selected} onchange={changeFilter}>
                    <SelectElement name="level" ariaLabel={t('logViewer.level')} emptyLabel={t('logViewer.allLevels')} options={levels.map((item) => ({ value: item, label: t(`logViewer.levels.${item}`) }))} />
                    <TextElement name="search" type="search" prefix="icon:search" placeholder={t('logViewer.search')} ariaLabel={t('logViewer.search')} autocomplete="off" />
                </FieldScope>
                <Button size="icon-sm" variant="outline" aria-label={t('logViewer.reload')} title={t('logViewer.reload')} disabled={!selected || loading} onclick={() => selected && open(selected)}>
                    <Icon name="refresh-cw" />
                </Button>
            </div>
        </div>

        <div class="log-viewer-content" aria-busy={loading}>
            {#if entries.length}
                <ol class="log-entries">
                    {#each entries as entry (entry.id)}
                        {@const isOpen = expanded.has(entry.id)}
                        <li class="log-entry">
                            <button type="button" class="log-entry-head" aria-expanded={entry.details ? isOpen : undefined} title={entry.details ? t('logViewer.toggleDetails') : undefined} onclick={() => toggle(entry)} disabled={!entry.details}>
                                <Icon name={isOpen ? 'chevron-down' : 'chevron-right'} class={['log-entry-chevron', { invisible: !entry.details }]} />
                                <Badge variant="outline" class="log-level" data-level={entry.level ?? 'raw'}>
                                    {entry.level ? t(`logViewer.levels.${entry.level}`) : t('logViewer.raw')}
                                </Badge>
                                {#if entry.datetime}
                                    <span class="log-entry-time">{entry.datetime}</span>
                                {/if}
                                {#if entry.env}
                                    <span class="log-entry-env">{entry.env}</span>
                                {/if}
                                <span class="log-entry-message">{entry.message}</span>
                            </button>
                            {#if isOpen && entry.details}
                                <pre class="log-entry-details">{entry.details}</pre>
                            {/if}
                        </li>
                    {/each}
                </ol>
            {:else if !loading}
                <p class="log-viewer-empty">
                    {#if !selected}
                        {t('logViewer.pickHint')}
                    {:else if filtered}
                        {t('logViewer.noMatches')}
                    {:else}
                        {t('logViewer.emptyFile')}
                    {/if}
                </p>
                {#if hasMore && filtered}
                    <p class="log-viewer-hint">{t('logViewer.partialHint')}</p>
                {/if}
            {/if}

            {#if selected && !loading && (entries.length || hasMore)}
                <div class="log-viewer-footer">
                    {#if hasMore}
                        <Button size="sm" variant="outline" disabled={loadingMore} onclick={loadOlder}>
                            <Icon name={loadingMore ? 'loader-circle' : 'arrow-down'} class={[{ 'animate-spin': loadingMore }]} />
                            {t('logViewer.loadOlder')}
                        </Button>
                    {:else}
                        <span class="log-viewer-start">{t('logViewer.beginning')}</span>
                    {/if}
                </div>
            {/if}
        </div>
    </section>
</div>
