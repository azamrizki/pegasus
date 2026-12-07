<script lang="ts">
    /**
     * define import
     */
    import type { Entry } from './types';

    import { useI18n } from '@/frontend/composables/useI18n';

    import { Button } from '@/frontend/components/ui/button';
    import {
        DropdownMenu,
        DropdownMenuContent,
        DropdownMenuItem,
        DropdownMenuSeparator,
        DropdownMenuTrigger,
    } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Props {
        entry: Entry;
        canRename: boolean;
        canDelete: boolean;
        onopen: (entry: Entry) => void;
        ondownload: (entry: Entry) => void;
        onrename: (entry: Entry) => void;
        ondelete: (entry: Entry) => void;
    }

    /**
     * define props
     */
    let { entry, canRename, canDelete, onopen, ondownload, onrename, ondelete }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
</script>

<DropdownMenu>
    <DropdownMenuTrigger>
        {#snippet child({ props })}
            <Button {...props} variant="ghost" size="icon-sm" class="fm-entry-menu" aria-label={t('fileManager.actions.more')} title={t('fileManager.actions.more')}>
                <Icon name="ellipsis" />
            </Button>
        {/snippet}
    </DropdownMenuTrigger>
    <DropdownMenuContent align="end">
        <DropdownMenuItem onSelect={() => onopen(entry)}>
            <Icon name={entry.kind === 'folder' ? 'tabler:folder-open' : 'external-link'} />
            {t('fileManager.actions.open')}
        </DropdownMenuItem>
        {#if entry.kind === 'file'}
            <DropdownMenuItem onSelect={() => ondownload(entry)}>
                <Icon name="download" />
                {t('fileManager.actions.download')}
            </DropdownMenuItem>
        {/if}
        {#if canRename}
            <DropdownMenuItem onSelect={() => onrename(entry)}>
                <Icon name="pencil" />
                {t('fileManager.actions.rename')}
            </DropdownMenuItem>
        {/if}
        {#if canDelete}
            <DropdownMenuSeparator />
            <DropdownMenuItem variant="destructive" onSelect={() => ondelete(entry)}>
                <Icon name="trash-2" />
                {t('common.delete')}
            </DropdownMenuItem>
        {/if}
    </DropdownMenuContent>
</DropdownMenu>
