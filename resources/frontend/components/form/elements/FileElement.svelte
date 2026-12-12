<!--
@component
FileElement — file upload straight to the bucket: a drop zone with a browse button, then one row per file with an
image preview, upload progress, its error and a remove / cancel button. Each file is uploaded as soon as it is picked
(`utils/upload.ts`); the form waits for running uploads before it saves. The value is the upload token of each new
file and the stored path of each kept one: `string | null` for a single file, `string[]` with `multiple`. Validate it
on the server with `App\Rules\PendingUploadRule` and save it with `UploadService::sync()` / `syncMany()`.

```svelte
<FileElement name="logo" label={t('brand.fields.logo')} accept="image/*" maxSize={2048} existing={logo ? [logo] : []} />
<FileElement name="attachments" multiple maxFiles={5} accept=".pdf,image/*" existing={attachments} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { IconName } from '@/frontend/components/ui/icon';
    import type { ElementProps, ExistingFile } from '@/frontend/types/components/form';

    import { onMount } from 'svelte';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { UploadError, uploadFile } from '@/frontend/utils/upload';
    import { getFormContext } from '@/frontend/lib/form/core/context.svelte';
    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import {
        Attachment,
        AttachmentAction,
        AttachmentActions,
        AttachmentContent,
        AttachmentDescription,
        AttachmentMedia,
        AttachmentTitle,
        AttachmentTrigger,
    } from '@/frontend/components/ui/attachment';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Progress } from '@/frontend/components/ui/progress';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */

    /** a file the record already stores; `value` is submitted back unchanged while the file is kept */
    /** a file picked in this form: uploading, uploaded (it has a token) or failed */
    interface PickedFile {
        id: number;
        name: string;
        size: number;
        preview: string | null;
        status: 'uploading' | 'done' | 'error';
        /** 0 to 1 */
        progress: number;
        token: string | null;
        error: string | null;
    }

    interface Props extends ElementProps {
        multiple?: boolean;
        /** the browser's `accept` list (`image/*,.pdf`); also checked on drop */
        accept?: string;
        /** the largest file in KB, checked before uploading; the server checks again */
        maxSize?: number;
        /** with `multiple`, how many files the field holds at most */
        maxFiles?: number;
        /** the files the record stores now (edit forms) */
        existing?: ExistingFile[];
    }

    /**
     * define props
     */
    let {
        name,
        label,
        description,
        info,
        columns,
        horizontal,
        required,
        disabled = false,
        showIf,
        class: className,
        multiple = false,
        accept,
        maxSize,
        maxFiles,
        existing = [],
    }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define injection
     */
    const form = getFormContext();
    const field = useField<string | string[] | null>(
        () => name,
        () => disabled,
    );

    /**
     * define variable
     *
     * Abort controllers and preview URLs live outside the state: they are browser objects made in event handlers.
     */
    let picked = $state<PickedFile[]>([]);
    let dragging = $state(false);
    let notice = $state<string | null>(null);
    let input = $state<HTMLInputElement | null>(null);
    let nextId = 0;
    const controllers = new Map<number, AbortController>();

    const values = $derived.by(() => {
        const value = field.value;
        if (Array.isArray(value)) return value;
        return typeof value === 'string' && value !== '' ? [value] : [];
    });
    const kept = $derived(existing.filter((file) => values.includes(file.value)));
    const count = $derived(kept.length + picked.filter((file) => file.status !== 'error').length);
    const full = $derived(multiple && maxFiles !== undefined && count >= maxFiles);
    const hint = $derived(limitsHint() ?? description);

    /**
     * define effect
     */
    onMount(() => () => {
        for (const controller of controllers.values()) controller.abort();
        for (const file of picked) if (file.preview) URL.revokeObjectURL(file.preview);
    });

    /**
     * the size and count limits as one muted line, or null without limits
     */
    function limitsHint(): string | null {
        const parts: string[] = [];
        if (maxSize) parts.push(t('form.file.maxSize', { size: formatSize(maxSize * 1024) }));
        if (multiple && maxFiles) parts.push(t('form.file.maxFiles', { count: maxFiles }));
        if (parts.length === 0) return null;
        return description ? `${description} ${parts.join(' · ')}` : parts.join(' · ');
    }

    /**
     * a byte count as B, KB or MB
     */
    function formatSize(bytes: number): string {
        if (bytes < 1024) return `${bytes} B`;
        if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`;
        return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
    }

    /**
     * whether `file` matches the `accept` list (MIME type, MIME family or extension)
     */
    function accepts(file: File): boolean {
        if (!accept) return true;
        const type = file.type.toLowerCase();
        const fileName = file.name.toLowerCase();
        return accept
            .split(',')
            .map((entry) => entry.trim().toLowerCase())
            .filter((entry) => entry !== '')
            .some((entry) => {
                if (entry.startsWith('.')) return fileName.endsWith(entry);
                if (entry.endsWith('/*')) return type.startsWith(entry.slice(0, -1));
                return type === entry;
            });
    }

    /**
     * whether a stored file looks like an image, for its thumbnail
     */
    function isImage(file: ExistingFile): boolean {
        if (file.mime) return file.mime.startsWith('image/');
        return /\.(avif|bmp|gif|jpe?g|png|webp)$/i.test(file.name);
    }

    /**
     * the icon of a file without a preview
     */
    function iconOf(fileName: string): IconName {
        return /\.pdf$/i.test(fileName) ? 'tabler:file-type-pdf' : 'file';
    }

    /**
     * the field value with `token` added
     */
    function addValue(token: string): void {
        field.value = multiple ? [...values, token] : token;
    }

    /**
     * the field value without `value`
     */
    function removeValue(value: string): void {
        field.value = multiple ? values.filter((item) => item !== value) : null;
    }

    /**
     * forget a picked file: cancel its upload, free its preview, drop its token from the value
     */
    function discard(file: PickedFile): void {
        controllers.get(file.id)?.abort();
        controllers.delete(file.id);
        if (file.preview) URL.revokeObjectURL(file.preview);
        if (file.token) removeValue(file.token);
        picked = picked.filter((item) => item.id !== file.id);
    }

    /**
     * take files from the picker or a drop: check them, then upload each in turn
     */
    function addFiles(files: File[]): void {
        notice = null;
        if (files.length === 0 || field.disabled) return;

        if (!multiple) {
            for (const file of picked) discard(file);
            if (values.length > 0) removeValue(values[0]);
            files = files.slice(0, 1);
        } else if (maxFiles !== undefined && count + files.length > maxFiles) {
            notice = t('form.file.tooMany', { count: maxFiles });
            files = files.slice(0, Math.max(0, maxFiles - count));
        }

        for (const file of files) {
            const id = ++nextId;
            const error = !accepts(file)
                ? t('form.file.type')
                : maxSize && file.size > maxSize * 1024
                  ? t('form.file.tooLarge', { size: formatSize(maxSize * 1024) })
                  : null;
            const preview = !error && file.type.startsWith('image/') ? URL.createObjectURL(file) : null;

            picked.push({ id, name: file.name, size: file.size, preview, status: error ? 'error' : 'uploading', progress: 0, token: null, error });
            if (!error) void upload(id, file);
        }
    }

    /**
     * upload one picked file, holding the form's save until it settles
     */
    async function upload(id: number, file: File): Promise<void> {
        const done = form.begin();
        const controller = new AbortController();
        controllers.set(id, controller);
        const find = () => picked.find((item) => item.id === id);

        try {
            const token = await uploadFile(file, {
                signal: controller.signal,
                onProgress: (fraction) => {
                    const item = find();
                    if (item) item.progress = fraction;
                },
            });
            const item = find();
            if (!item) return;
            item.status = 'done';
            item.token = token;
            addValue(token);
        } catch (error) {
            const item = find();
            if (!item || (error instanceof UploadError && error.kind === 'aborted')) return;
            item.status = 'error';
            item.error = errorMessage(error);
        } finally {
            controllers.delete(id);
            done();
        }
    }

    /**
     * the message shown under a failed file
     */
    function errorMessage(error: unknown): string {
        if (!(error instanceof UploadError)) return t('form.file.failed');
        if (error.detail) return error.detail;
        if (error.kind === 'unavailable') return t('form.file.unavailable');
        if (error.kind === 'network') return t('form.file.network');
        return t('form.file.failed');
    }

    /**
     * the picker's change: take its files, then clear it so the same file can be picked again
     */
    function onChange(event: Event & { currentTarget: HTMLInputElement }): void {
        addFiles(Array.from(event.currentTarget.files ?? []));
        event.currentTarget.value = '';
    }

    /**
     * a drag over the zone: allow the drop and highlight it
     */
    function onDragOver(event: DragEvent): void {
        if (field.disabled || !event.dataTransfer?.types.includes('Files')) return;
        event.preventDefault();
        event.dataTransfer.dropEffect = 'copy';
        dragging = true;
    }

    /**
     * the drag left the zone (not just moved onto a child)
     */
    function onDragLeave(event: DragEvent & { currentTarget: HTMLElement }): void {
        if (event.relatedTarget instanceof Node && event.currentTarget.contains(event.relatedTarget)) return;
        dragging = false;
    }

    /**
     * files dropped on the zone
     */
    function onDrop(event: DragEvent): void {
        if (field.disabled) return;
        event.preventDefault();
        dragging = false;
        addFiles(Array.from(event.dataTransfer?.files ?? []));
    }
</script>

<FormField {label} labelFor={field.id} description={hint} {info} error={field.error ?? notice ?? undefined} {columns} {horizontal} {required} {showIf} class={className}>
    <div class="form-file" data-disabled={field.disabled ? '' : undefined}>
        <input
            bind:this={input}
            id={field.id}
            class="form-file-input"
            type="file"
            tabindex="-1"
            {accept}
            {multiple}
            disabled={field.disabled}
            aria-invalid={field.error ? true : undefined}
            onchange={onChange}
        />
        {#if !full && (multiple || count === 0)}
            <div
                class="form-file-drop"
                role="group"
                aria-label={label}
                data-dragging={dragging ? '' : undefined}
                ondragenter={onDragOver}
                ondragover={onDragOver}
                ondragleave={onDragLeave}
                ondrop={onDrop}
            >
                <Icon name="tabler:cloud-upload" class="form-file-drop-icon" />
                <span class="form-file-drop-text">{t(multiple ? 'form.file.dropMany' : 'form.file.drop')}</span>
                <Button type="button" variant="outline" size="sm" disabled={field.disabled} onclick={() => input?.click()}>
                    {t('form.file.browse')}
                </Button>
            </div>
        {/if}

        {#if kept.length > 0 || picked.length > 0}
            <div class="form-file-list">
                {#each kept as file (file.value)}
                    <Attachment class="form-file-item" state="done">
                        <AttachmentMedia variant={file.url && isImage(file) ? 'image' : 'icon'}>
                            {#if file.url && isImage(file)}
                                <img src={file.url} alt="" />
                            {:else}
                                <Icon name={iconOf(file.name)} />
                            {/if}
                        </AttachmentMedia>
                        <AttachmentContent>
                            <AttachmentTitle>{file.name}</AttachmentTitle>
                            {#if file.size !== undefined}
                                <AttachmentDescription>{formatSize(file.size)}</AttachmentDescription>
                            {/if}
                        </AttachmentContent>
                        {#if file.url}
                            <AttachmentTrigger aria-label={t('form.file.open', { name: file.name })}>
                                {#snippet child({ props })}
                                    <a {...props} href={file.url} target="_blank" rel="noopener noreferrer"></a>
                                {/snippet}
                            </AttachmentTrigger>
                        {/if}
                        <AttachmentActions>
                            <AttachmentAction
                                aria-label={t('form.file.remove')}
                                title={t('form.file.remove')}
                                disabled={field.disabled}
                                onclick={() => removeValue(file.value)}
                            >
                                <Icon name="x" />
                            </AttachmentAction>
                        </AttachmentActions>
                    </Attachment>
                {/each}

                {#each picked as file (file.id)}
                    <Attachment class="form-file-item" state={file.status}>
                        <AttachmentMedia variant={file.preview ? 'image' : 'icon'}>
                            {#if file.preview}
                                <img src={file.preview} alt="" />
                            {:else if file.status === 'error'}
                                <Icon name="tabler:alert-circle-filled" />
                            {:else}
                                <Icon name={iconOf(file.name)} />
                            {/if}
                        </AttachmentMedia>
                        <AttachmentContent>
                            <AttachmentTitle>{file.name}</AttachmentTitle>
                            <AttachmentDescription>
                                {#if file.status === 'error'}
                                    {file.error}
                                {:else if file.status === 'uploading'}
                                    {t('form.file.uploading', { percent: Math.round(file.progress * 100) })}
                                {:else}
                                    {formatSize(file.size)}
                                {/if}
                            </AttachmentDescription>
                            {#if file.status === 'uploading'}
                                <Progress class="form-file-progress" value={Math.round(file.progress * 100)} />
                            {/if}
                        </AttachmentContent>
                        <AttachmentActions>
                            <AttachmentAction
                                aria-label={t(file.status === 'uploading' ? 'form.file.cancel' : 'form.file.remove')}
                                title={t(file.status === 'uploading' ? 'form.file.cancel' : 'form.file.remove')}
                                disabled={field.disabled && file.status !== 'uploading'}
                                onclick={() => discard(file)}
                            >
                                <Icon name="x" />
                            </AttachmentAction>
                        </AttachmentActions>
                    </Attachment>
                {/each}
            </div>
        {/if}
    </div>
</FormField>
