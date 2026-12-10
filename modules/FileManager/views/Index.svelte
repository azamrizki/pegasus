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
    import type { Entry, FileItem, Listing, ListResponse, UploadItem } from './partials/types';

    import { http, router, useForm } from '@inertiajs/svelte';
    import { onMount } from 'svelte';
    import { SvelteSet } from 'svelte/reactivity';
    import { useCan } from '@/frontend/composables/useCan';
    import { useConfirm } from '@/frontend/composables/useConfirm';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useToast } from '@/frontend/composables/useToast';
    import { entryKey, entryType, humanSize, isImage } from './partials/types';

    import FileManagerController from '@/frontend/actions/Modules/FileManager/Http/Controllers/FileManagerController';
    import {
        Breadcrumb,
        BreadcrumbItem,
        BreadcrumbLink,
        BreadcrumbList,
        BreadcrumbPage,
        BreadcrumbSeparator,
    } from '@/frontend/components/ui/breadcrumb';
    import { Button } from '@/frontend/components/ui/button';
    import { Card } from '@/frontend/components/ui/card';
    import { Checkbox } from '@/frontend/components/ui/checkbox';
    import {
        Dialog,
        DialogClose,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogHeader,
        DialogTitle,
    } from '@/frontend/components/ui/dialog';
    import { Empty, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from '@/frontend/components/ui/empty';
    import { Field, FieldError, FieldLabel } from '@/frontend/components/ui/field';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/ui/input';
    import { InputGroup, InputGroupAddon, InputGroupInput } from '@/frontend/components/ui/input-group';
    import { Skeleton } from '@/frontend/components/ui/skeleton';
    import { Spinner } from '@/frontend/components/ui/spinner';
    import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/frontend/components/ui/table';
    import { ToggleGroup, ToggleGroupItem } from '@/frontend/components/ui/toggle-group';
    import EntryMenu from './partials/EntryMenu.svelte';
    import UploadPanel from './partials/UploadPanel.svelte';

    /**
     * define types
     */
    type View = 'grid' | 'list';
    type NameMode = 'folder' | 'rename';

    /**
     * define initialization
     */
    const { t } = useI18n();
    const can = useCan();
    const confirm = useConfirm();
    const toast = useToast();
    const nameForm = useForm({ path: '', type: 'file', name: '' });

    /**
     * define variable
     *
     * The listing is fetched as JSON after mount (an S3 listing can be slow), so it never runs during SSR.
     * Requests are numbered so a slow answer for a folder the user already left is dropped.
     */
    const UPLOAD_CONCURRENCY = 3;
    const SKELETON_ITEMS = ['s1', 's2', 's3', 's4', 's5', 's6', 's7', 's8'];

    let listing = $state.raw<Listing>({ path: '', breadcrumb: [], folders: [], files: [] });
    let loading = $state(true);
    let search = $state('');
    let view = $state<View>('grid');
    let dragging = $state(false);
    let uploadOpen = $state(false);
    let modalDragging = $state(false);
    let uploads = $state<UploadItem[]>([]);
    let nameOpen = $state(false);
    let nameMode = $state<NameMode>('folder');
    let renaming = $state.raw<Entry | null>(null);
    let previewing = $state.raw<FileItem | null>(null);
    let previewOpen = $state(false);
    let fileInput = $state<HTMLInputElement | null>(null);

    const selection = new SvelteSet<string>();
    let listSeq = 0;
    let uploadSeq = 0;

    const canCreate = $derived(can('file-manager.create'));
    const canUpdate = $derived(can('file-manager.update'));
    const canDelete = $derived(can('file-manager.delete'));

    const entries = $derived.by<Entry[]>(() => {
        const query = search.trim().toLowerCase();
        const all: Entry[] = [
            ...listing.folders.map((folder) => ({ kind: 'folder' as const, ...folder })),
            ...listing.files.map((file) => ({ kind: 'file' as const, ...file })),
        ];
        return query ? all.filter((entry) => entry.name.toLowerCase().includes(query)) : all;
    });
    const selected = $derived(entries.filter((entry) => selection.has(entryKey(entry))));
    const allSelected = $derived(entries.length > 0 && selected.length === entries.length);
    const folderCount = $derived(entries.filter((entry) => entry.kind === 'folder').length);
    const summary = $derived(
        [
            t('fileManager.summary.folders', { count: folderCount }),
            t('fileManager.summary.files', { count: entries.length - folderCount }),
        ].join(' · '),
    );

    onMount(() => {
        void load('');
    });

    /**
     * fetch one directory level and swap it into view; the selection never survives a folder change
     */
    async function load(path: string): Promise<void> {
        const ticket = ++listSeq;
        loading = true;
        try {
            const response = await http.getClient().request({
                method: 'get',
                url: FileManagerController.list.url({ query: { path } }),
                headers: { Accept: 'application/json' },
            });
            if (ticket !== listSeq) return;
            const body = JSON.parse(response.data) as ListResponse;
            if (body.data.path !== listing.path) selection.clear();
            listing = body.data;
        } catch {
            if (ticket === listSeq) toast.error(t('fileManager.errors.list'));
        } finally {
            if (ticket === listSeq) loading = false;
        }
    }

    /**
     * enter a folder or a breadcrumb crumb (the empty path is the root)
     */
    function navigate(path: string): void {
        search = '';
        selection.clear();
        void load(path);
    }

    /**
     * follow a breadcrumb link without leaving the page
     */
    function goToCrumb(event: MouseEvent, path: string): void {
        event.preventDefault();
        navigate(path);
    }

    /**
     * reload the folder on screen
     */
    function refresh(): void {
        void load(listing.path);
    }

    /**
     * add or remove one entry from the selection
     */
    function toggle(entry: Entry): void {
        const key = entryKey(entry);
        if (selection.has(key)) selection.delete(key);
        else selection.add(key);
    }

    /**
     * select every visible entry, or clear the selection when all are selected
     */
    function toggleAll(): void {
        if (allSelected) selection.clear();
        else for (const entry of entries) selection.add(entryKey(entry));
    }

    /**
     * a click opens the entry; with Ctrl/⌘ it toggles the selection instead
     */
    function activate(entry: Entry, event: MouseEvent): void {
        if (event.ctrlKey || event.metaKey) toggle(entry);
        else open(entry);
    }

    /**
     * enter a folder, preview an image, or open any other file in a new tab
     */
    function open(entry: Entry): void {
        if (entry.kind === 'folder') {
            navigate(entry.path);
        } else if (isImage(entry)) {
            previewing = entry;
            previewOpen = true;
        } else {
            window.open(entry.url, '_blank', 'noopener');
        }
    }

    /**
     * download through the backend, which redirects to a short-lived signed URL
     */
    function download(entry: Entry): void {
        if (entry.kind !== 'file') return;
        window.location.assign(FileManagerController.download.url({ query: { path: entry.path } }));
    }

    /**
     * open the name dialog to create a folder in the current directory
     */
    function newFolder(): void {
        nameMode = 'folder';
        renaming = null;
        nameForm.resetAndClearErrors();
        nameForm.path = listing.path;
        nameOpen = true;
    }

    /**
     * open the name dialog to rename an entry
     */
    function rename(entry: Entry): void {
        nameMode = 'rename';
        renaming = entry;
        nameForm.clearErrors();
        nameForm.path = entry.path;
        nameForm.type = entry.kind;
        nameForm.name = entry.name;
        nameOpen = true;
    }

    /**
     * submit the name dialog; a success closes it and reloads the folder, errors stay in the dialog
     */
    function submitName(event: SubmitEvent): void {
        event.preventDefault();
        const options = {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                nameOpen = false;
                selection.clear();
                refresh();
            },
        };
        if (nameMode === 'folder') nameForm.post(FileManagerController.folder.url(), options);
        else nameForm.patch(FileManagerController.rename.url(), options);
    }

    /**
     * delete one entry, or every selected entry, after confirmation
     */
    async function remove(targets: Entry[]): Promise<void> {
        if (!targets.length) return;
        const [first] = targets;
        const single = targets.length === 1;
        const ok = await confirm({
            title: single
                ? t(first.kind === 'folder' ? 'fileManager.confirm.deleteFolderTitle' : 'fileManager.confirm.deleteFileTitle')
                : t('fileManager.confirm.deleteManyTitle', { count: targets.length }),
            description: single
                ? t(first.kind === 'folder' ? 'fileManager.confirm.deleteFolderText' : 'fileManager.confirm.deleteFileText', { name: first.name })
                : t('fileManager.confirm.deleteManyText'),
            confirmText: t('common.delete'),
            variant: 'destructive',
            pin: true,
        });
        if (!ok) return;
        router.delete(FileManagerController.destroy.url(), {
            data: { items: targets.map((entry) => ({ path: entry.path, type: entry.kind })) },
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                selection.clear();
                refresh();
            },
            onError: (errors) => {
                const message = Object.values(errors)[0];
                if (message) toast.error(String(message));
            },
        });
    }

    /**
     * the message of a failed upload: the first validation error, else a generic one
     */
    function uploadError(error: unknown): string {
        const data = (error as { response?: { data?: unknown } } | null)?.response?.data;
        try {
            const body = JSON.parse(typeof data === 'string' ? data : '') as { message?: string };
            return body.message || t('fileManager.errors.upload');
        } catch {
            return t('fileManager.errors.upload');
        }
    }

    /**
     * upload one file through Inertia's HTTP client, which reports real upload progress
     */
    async function uploadFile(item: UploadItem, file: File, path: string): Promise<void> {
        const data = new FormData();
        data.append('files[]', file);
        data.append('path', path);
        try {
            await http.getClient().request({
                method: 'post',
                url: FileManagerController.store.url(),
                data,
                headers: { Accept: 'application/json' },
                onUploadProgress: (event) => {
                    item.progress = event.percentage ?? 0;
                },
            });
            item.progress = 100;
            item.status = 'done';
        } catch (error) {
            item.status = 'error';
            item.message = uploadError(error);
        }
    }

    /**
     * upload a batch, a few files at a time, each tracked in the upload panel; the folder reloads once
     * the batch settles if it is still the one on screen
     */
    async function startUploads(files: File[]): Promise<void> {
        if (!files.length || !canCreate) return;
        uploadOpen = false;
        const path = listing.path;
        const queue = files.map((file) => {
            uploads.push({ id: ++uploadSeq, name: file.name, progress: 0, status: 'uploading', message: '' });
            return { file, item: uploads[uploads.length - 1] };
        });
        const worker = async () => {
            for (let next = queue.shift(); next; next = queue.shift()) await uploadFile(next.item, next.file, path);
        };
        await Promise.all(Array.from({ length: Math.min(UPLOAD_CONCURRENCY, queue.length) }, worker));
        if (listing.path === path) refresh();
    }

    /**
     * upload what the native file picker returned, then reset it so the same file can be picked again
     */
    function onFilesPicked(event: Event): void {
        const input = event.currentTarget as HTMLInputElement;
        void startUploads(Array.from(input.files ?? []));
        input.value = '';
    }

    /**
     * accept a file drag over a drop area
     */
    function onDragOver(event: DragEvent, setDragging: (value: boolean) => void): void {
        if (!canCreate || !event.dataTransfer?.types.includes('Files')) return;
        event.preventDefault();
        setDragging(true);
    }

    /**
     * upload the files dropped on a drop area
     */
    function onDrop(event: DragEvent, setDragging: (value: boolean) => void): void {
        setDragging(false);
        if (!canCreate || !event.dataTransfer?.files.length) return;
        event.preventDefault();
        void startUploads(Array.from(event.dataTransfer.files));
    }
</script>

<svelte:head>
    <title>{t('fileManager.title')}</title>
</svelte:head>

{#snippet typeIcon(entry: Entry)}
    {@const type = entryType(entry)}
    <span class="fm-type" data-tint={type.tint}><Icon name={type.icon} /></span>
{/snippet}

{#snippet entryMenu(entry: Entry)}
    <EntryMenu {entry} canRename={canUpdate} {canDelete} onopen={open} ondownload={download} onrename={rename} ondelete={(target) => remove([target])} />
{/snippet}

<input bind:this={fileInput} type="file" multiple class="fm-file-input" onchange={onFilesPicked} />

<Card class="file-manager-page">
    <div class="fm-toolbar">
        <Breadcrumb class="fm-breadcrumb">
            <BreadcrumbList>
                <BreadcrumbItem>
                    {#if listing.breadcrumb.length}
                        <BreadcrumbLink href="#root" onclick={(event) => goToCrumb(event, '')}>
                            <Icon name="house" />
                            {t('fileManager.breadcrumb.home')}
                        </BreadcrumbLink>
                    {:else}
                        <BreadcrumbPage>
                            <Icon name="house" />
                            {t('fileManager.breadcrumb.home')}
                        </BreadcrumbPage>
                    {/if}
                </BreadcrumbItem>
                {#each listing.breadcrumb as crumb, index (crumb.path)}
                    <BreadcrumbSeparator />
                    <BreadcrumbItem>
                        {#if index === listing.breadcrumb.length - 1}
                            <BreadcrumbPage>{crumb.name}</BreadcrumbPage>
                        {:else}
                            <BreadcrumbLink href="#{crumb.path}" onclick={(event) => goToCrumb(event, crumb.path)}>{crumb.name}</BreadcrumbLink>
                        {/if}
                    </BreadcrumbItem>
                {/each}
            </BreadcrumbList>
        </Breadcrumb>

        <div class="fm-actions">
            <InputGroup class="fm-search">
                <InputGroupInput bind:value={search} placeholder={t('fileManager.search')} aria-label={t('fileManager.search')} />
                <InputGroupAddon>
                    <Icon name="search" />
                </InputGroupAddon>
            </InputGroup>
            <ToggleGroup type="single" variant="outline" size="sm" value={view} onValueChange={(value) => value && (view = value as View)}>
                <ToggleGroupItem value="grid" aria-label={t('fileManager.actions.gridView')} title={t('fileManager.actions.gridView')}>
                    <Icon name="tabler:layout-grid" />
                </ToggleGroupItem>
                <ToggleGroupItem value="list" aria-label={t('fileManager.actions.listView')} title={t('fileManager.actions.listView')}>
                    <Icon name="tabler:list" />
                </ToggleGroupItem>
            </ToggleGroup>
            <Button variant="outline" size="icon-sm" aria-label={t('fileManager.actions.refresh')} title={t('fileManager.actions.refresh')} onclick={refresh}>
                <Icon name="refresh-cw" />
            </Button>
            {#if canCreate}
                <Button variant="outline" size="sm" onclick={newFolder}>
                    <Icon name="tabler:folder-plus" />
                    <span class="fm-button-label">{t('fileManager.actions.newFolder')}</span>
                </Button>
                <Button size="sm" onclick={() => (uploadOpen = true)}>
                    <Icon name="tabler:upload" />
                    <span class="fm-button-label">{t('fileManager.actions.upload')}</span>
                </Button>
            {/if}
        </div>
    </div>

    <div class="fm-statusbar">
        {#if selected.length}
            <span class="fm-selected">{t('fileManager.selected', { count: selected.length })}</span>
            {#if selected.length === 1 && selected[0].kind === 'file'}
                <Button variant="outline" size="sm" onclick={() => download(selected[0])}>
                    <Icon name="download" />
                    {t('fileManager.actions.download')}
                </Button>
            {/if}
            {#if selected.length === 1 && canUpdate}
                <Button variant="outline" size="sm" onclick={() => rename(selected[0])}>
                    <Icon name="pencil" />
                    {t('fileManager.actions.rename')}
                </Button>
            {/if}
            {#if canDelete}
                <Button variant="destructive" size="sm" onclick={() => remove(selected)}>
                    <Icon name="trash-2" />
                    {t('common.delete')}
                </Button>
            {/if}
            <Button variant="ghost" size="sm" onclick={() => selection.clear()}>
                <Icon name="x" />
                {t('fileManager.actions.clearSelection')}
            </Button>
        {:else if !loading && entries.length}
            <span class="fm-summary">
                <Icon name="tabler:folders" />
                {summary}
            </span>
        {/if}
    </div>

    <div
        class="fm-dropzone"
        role="region"
        aria-label={t('fileManager.title')}
        data-dragging={dragging}
        ondragover={(event) => onDragOver(event, (value) => (dragging = value))}
        ondragleave={() => (dragging = false)}
        ondrop={(event) => onDrop(event, (value) => (dragging = value))}
    >
        {#if dragging}
            <div class="fm-drop-hint">
                <Icon name="tabler:upload" />
                {t('fileManager.dropHint')}
            </div>
        {/if}

        {#if loading}
            <div class="fm-grid">
                {#each SKELETON_ITEMS as key (key)}
                    <div class="fm-skeleton">
                        <Skeleton class="fm-skeleton-thumb" />
                        <Skeleton class="fm-skeleton-line" />
                    </div>
                {/each}
            </div>
        {:else if !entries.length}
            <Empty>
                <EmptyHeader>
                    <EmptyMedia variant="icon">
                        <Icon name="tabler:folder-open" />
                    </EmptyMedia>
                    <EmptyTitle>{search ? t('fileManager.empty.noMatchesTitle') : t('fileManager.empty.title')}</EmptyTitle>
                    <EmptyDescription>{search ? t('fileManager.empty.noMatchesText') : t('fileManager.empty.text')}</EmptyDescription>
                </EmptyHeader>
            </Empty>
        {:else if view === 'grid'}
            <div class="fm-grid">
                {#each entries as entry (entryKey(entry))}
                    {@const checked = selection.has(entryKey(entry))}
                    <div class="fm-card" data-selected={checked}>
                        <Checkbox
                            class="fm-card-check"
                            {checked}
                            onCheckedChange={() => toggle(entry)}
                            aria-label={t('fileManager.actions.select', { name: entry.name })}
                        />
                        <div class="fm-card-menu">{@render entryMenu(entry)}</div>
                        <button type="button" class="fm-card-open" title={entry.name} onclick={(event) => activate(entry, event)}>
                            <span class="fm-thumb">
                                {#if entry.kind === 'file' && isImage(entry)}
                                    <img src={entry.url} alt={entry.name} loading="lazy" />
                                {:else}
                                    {@render typeIcon(entry)}
                                {/if}
                            </span>
                            <span class="fm-card-info">
                                <span class="fm-name">{entry.name}</span>
                                <span class="fm-meta">{entry.kind === 'folder' ? t('fileManager.folder') : humanSize(entry.size)}</span>
                            </span>
                        </button>
                    </div>
                {/each}
            </div>
        {:else}
            <Table class="fm-table">
                <TableHeader>
                    <TableRow>
                        <TableHead class="fm-col-check">
                            <Checkbox
                                checked={allSelected ? true : selected.length ? 'indeterminate' : false}
                                onCheckedChange={toggleAll}
                                aria-label={t('fileManager.actions.selectAll')}
                            />
                        </TableHead>
                        <TableHead>{t('fileManager.columns.name')}</TableHead>
                        <TableHead class="fm-col-size">{t('fileManager.columns.size')}</TableHead>
                        <TableHead class="fm-col-modified">{t('fileManager.columns.modified')}</TableHead>
                        <TableHead class="fm-col-menu"><span class="sr-only">{t('common.actions')}</span></TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {#each entries as entry (entryKey(entry))}
                        {@const checked = selection.has(entryKey(entry))}
                        <TableRow data-state={checked ? 'selected' : undefined}>
                            <TableCell class="fm-col-check">
                                <Checkbox {checked} onCheckedChange={() => toggle(entry)} aria-label={t('fileManager.actions.select', { name: entry.name })} />
                            </TableCell>
                            <TableCell>
                                <button type="button" class="fm-row-open" title={entry.name} onclick={(event) => activate(entry, event)}>
                                    {#if entry.kind === 'file' && isImage(entry)}
                                        <img class="fm-row-thumb" src={entry.url} alt="" loading="lazy" />
                                    {:else}
                                        {@render typeIcon(entry)}
                                    {/if}
                                    <span class="fm-name">{entry.name}</span>
                                </button>
                            </TableCell>
                            <TableCell class="fm-col-size">{entry.kind === 'folder' ? t('fileManager.folder') : humanSize(entry.size)}</TableCell>
                            <TableCell class="fm-col-modified">{entry.kind === 'file' ? (entry.last_modified ?? '—') : '—'}</TableCell>
                            <TableCell class="fm-col-menu">{@render entryMenu(entry)}</TableCell>
                        </TableRow>
                    {/each}
                </TableBody>
            </Table>
        {/if}
    </div>
</Card>

<Dialog bind:open={uploadOpen}>
    <DialogContent>
        <DialogHeader>
            <DialogTitle>{t('fileManager.uploadModal.title')}</DialogTitle>
            <DialogDescription>{t('fileManager.uploadModal.limit')}</DialogDescription>
        </DialogHeader>
        <button
            type="button"
            class="fm-drop-area"
            data-dragging={modalDragging}
            onclick={() => fileInput?.click()}
            ondragover={(event) => onDragOver(event, (value) => (modalDragging = value))}
            ondragleave={() => (modalDragging = false)}
            ondrop={(event) => onDrop(event, (value) => (modalDragging = value))}
        >
            <span class="fm-drop-icon"><Icon name="tabler:cloud-upload" /></span>
            <span class="fm-drop-title">{t('fileManager.uploadModal.dropTitle')}</span>
            <span class="fm-drop-text">
                {t('fileManager.uploadModal.browsePrefix')}
                <span class="fm-drop-browse">{t('fileManager.uploadModal.browse')}</span>
                {t('fileManager.uploadModal.browseSuffix')}
            </span>
        </button>
    </DialogContent>
</Dialog>

<Dialog bind:open={nameOpen}>
    <DialogContent>
        <form class="fm-name-form" onsubmit={submitName}>
            <DialogHeader>
                <DialogTitle>{nameMode === 'folder' ? t('fileManager.folderDialog.title') : t('fileManager.renameDialog.title')}</DialogTitle>
                <DialogDescription>
                    {nameMode === 'folder' ? t('fileManager.folderDialog.description') : t('fileManager.renameDialog.description', { name: renaming?.name ?? '' })}
                </DialogDescription>
            </DialogHeader>
            <Field data-invalid={!!(nameForm.errors.name || nameForm.errors.path)}>
                <FieldLabel for="fm-name-input">{nameMode === 'folder' ? t('fileManager.folderDialog.label') : t('fileManager.renameDialog.label')}</FieldLabel>
                <Input id="fm-name-input" bind:value={nameForm.name} autocomplete="off" maxlength={255} aria-invalid={!!(nameForm.errors.name || nameForm.errors.path)} required />
                <FieldError errors={[{ message: nameForm.errors.name ?? nameForm.errors.path }]} />
            </Field>
            <DialogFooter>
                <DialogClose>
                    {#snippet child({ props })}
                        <Button {...props} variant="outline">{t('common.cancel')}</Button>
                    {/snippet}
                </DialogClose>
                <Button type="submit" disabled={nameForm.processing}>
                    {#if nameForm.processing}
                        <Spinner />
                    {/if}
                    {nameMode === 'folder' ? t('fileManager.folderDialog.submit') : t('fileManager.renameDialog.submit')}
                </Button>
            </DialogFooter>
        </form>
    </DialogContent>
</Dialog>

<Dialog bind:open={previewOpen}>
    <DialogContent class="fm-preview">
        {#if previewing}
            <DialogHeader>
                <DialogTitle class="fm-preview-title">{previewing.name}</DialogTitle>
                <DialogDescription>
                    {humanSize(previewing.size)}{previewing.last_modified ? ` · ${previewing.last_modified}` : ''}
                </DialogDescription>
            </DialogHeader>
            <div class="fm-preview-frame">
                <img src={previewing.url} alt={previewing.name} />
            </div>
            <DialogFooter>
                <Button variant="outline" href={previewing.url} target="_blank" rel="noopener">
                    <Icon name="external-link" />
                    {t('fileManager.actions.open')}
                </Button>
                <Button onclick={() => previewing && download({ kind: 'file', ...previewing })}>
                    <Icon name="download" />
                    {t('fileManager.actions.download')}
                </Button>
            </DialogFooter>
        {/if}
    </DialogContent>
</Dialog>

{#if uploads.length}
    <UploadPanel {uploads} onclose={() => (uploads = [])} />
{/if}
