<script lang="ts">
    /**
     * define import
     */
    import type { ClassValue } from 'svelte/elements';

    import { Icon } from '@/frontend/components/ui/icon';
    import { Marker, MarkerContent, MarkerIcon } from '@/frontend/components/ui/marker';
    import { Toaster, toast } from '@/frontend/components/ui/sonner';

    import Portal from '@/frontend/components/core/Portal.svelte';

    import { useSiteToaster } from '@/frontend/components/demo/sonner/siteToaster.svelte';

    /**
     * define initialization
     */
    const site = useSiteToaster();
</script>

<div class="flex w-full max-w-sm flex-col gap-8 py-12">
    <Marker>
        {#snippet child({ props })}
            <a href="#links-and-buttons" {...props}>
                <MarkerIcon>
                    <Icon name="git-branch" />
                </MarkerIcon>
                <MarkerContent>View the pull request</MarkerContent>
            </a>
        {/snippet}
    </Marker>
    <Marker>
        {#snippet child({ props })}
            <button type="button" {...props} class={[props.class as ClassValue, 'transition-colors hover:text-foreground']} onclick={() => toast('You clicked the revert button')}>
                <MarkerIcon>
                    <Icon name="rotate-ccw" />
                </MarkerIcon>
                <MarkerContent>Revert this change</MarkerContent>
            </button>
        {/snippet}
    </Marker>
</div>

{#if site.active}
    <Portal>
        <Toaster position="top-center" toastOptions={{ classNames: { toast: 'cn-toast' } }} />
    </Portal>
{/if}
