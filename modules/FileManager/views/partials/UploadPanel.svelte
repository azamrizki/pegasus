<script lang="ts">
    /**
     * define import
     */
    import type { UploadItem } from './types';

    import { useI18n } from '@/frontend/composables/useI18n';

    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Progress } from '@/frontend/components/ui/progress';

    /**
     * define types
     */
    interface Props {
        uploads: UploadItem[];
        onclose: () => void;
    }

    /**
     * define props
     */
    let { uploads, onclose }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     *
     * The header follows Google Drive: "Uploading N" while busy, then failures or "N complete".
     */
    let collapsed = $state(false);
    const active = $derived(uploads.filter((upload) => upload.status === 'uploading').length);
    const failed = $derived(uploads.filter((upload) => upload.status === 'error').length);
    const title = $derived.by(() => {
        if (active) return t('fileManager.uploads.uploading', { count: active });
        if (failed) return t('fileManager.uploads.failed', { failed, done: uploads.length - failed });
        return t('fileManager.uploads.complete', { count: uploads.length });
    });
</script>

<div class="fm-uploads">
    <div class="fm-uploads-header">
        <span class="fm-uploads-title">{title}</span>
        <Button
            variant="ghost"
            size="icon-sm"
            aria-label={collapsed ? t('fileManager.uploads.expand') : t('fileManager.uploads.collapse')}
            title={collapsed ? t('fileManager.uploads.expand') : t('fileManager.uploads.collapse')}
            onclick={() => (collapsed = !collapsed)}
        >
            <Icon name={collapsed ? 'chevron-up' : 'chevron-down'} />
        </Button>
        <Button variant="ghost" size="icon-sm" aria-label={t('fileManager.uploads.close')} title={t('fileManager.uploads.close')} disabled={active > 0} onclick={onclose}>
            <Icon name="x" />
        </Button>
    </div>
    {#if !collapsed}
        <ul class="fm-uploads-list">
            {#each uploads as upload (upload.id)}
                <li class="fm-upload" data-status={upload.status}>
                    <span class="fm-upload-status">
                        {#if upload.status === 'uploading'}
                            <Icon name="tabler:loader-2" class="animate-spin" />
                        {:else if upload.status === 'done'}
                            <Icon name="tabler:circle-check-filled" />
                        {:else}
                            <Icon name="tabler:alert-circle-filled" />
                        {/if}
                    </span>
                    <span class="fm-upload-main">
                        <span class="fm-upload-name" title={upload.message || upload.name}>{upload.name}</span>
                        {#if upload.status === 'error'}
                            <span class="fm-upload-error">{upload.message}</span>
                        {:else}
                            <Progress value={upload.progress} class="fm-upload-bar" />
                        {/if}
                    </span>
                    <span class="fm-upload-pct">{upload.status === 'error' ? '' : `${upload.progress}%`}</span>
                </li>
            {/each}
        </ul>
    {/if}
</div>
