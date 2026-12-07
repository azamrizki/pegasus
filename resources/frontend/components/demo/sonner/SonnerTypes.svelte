<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { Toaster, toast } from '@/frontend/components/ui/sonner';

    import Portal from '@/frontend/components/core/Portal.svelte';

    import { useSiteToaster } from './siteToaster.svelte';

    /**
     * define initialization
     */
    const site = useSiteToaster();

    /**
     * a loading toast that turns into a success toast after two seconds
     */
    function showPromise() {
        toast.promise<{ name: string }>(
            () => new Promise((resolve) => setTimeout(() => resolve({ name: 'Event' }), 2000)),
            {
                loading: 'Loading...',
                success: (data) => `${data.name} has been created`,
                error: 'Error',
            },
        );
    }
</script>

<div class="flex flex-wrap gap-2">
    <Button variant="outline" onclick={() => toast('Event has been created')}>Default</Button>
    <Button variant="outline" onclick={() => toast.success('Event has been created')}>Success</Button>
    <Button variant="outline" onclick={() => toast.info('Be at the area 10 minutes before the event time')}>
        Info
    </Button>
    <Button variant="outline" onclick={() => toast.warning('Event start time cannot be earlier than 8am')}>
        Warning
    </Button>
    <Button variant="outline" onclick={() => toast.error('Event has not been created')}>Error</Button>
    <Button variant="outline" onclick={showPromise}>Promise</Button>
</div>

{#if site.active}
    <Portal>
        <Toaster position="top-center" toastOptions={{ classNames: { toast: 'cn-toast' } }} />
    </Portal>
{/if}
