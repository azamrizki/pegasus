<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/components/ui/button';
    import { Toaster, toast } from '@/components/ui/sonner';

    import Portal from '@/components/core/Portal.svelte';

    import { useSiteToaster } from './siteToaster.svelte';

    /**
     * define initialization
     */
    const site = useSiteToaster();
</script>

<Button
    variant="outline"
    onclick={() =>
        toast('Event has been created', {
            description: 'Sunday, December 03, 2023 at 9:00 AM',
            action: {
                label: 'Undo',
                onClick: () => console.log('Undo'),
            },
        })}
>
    Show Toast
</Button>

{#if site.active}
    <Portal>
        <Toaster position="top-center" toastOptions={{ classNames: { toast: 'cn-toast' } }} />
    </Portal>
{/if}
