<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { ImageLoadingStatus } from '@/frontend/lib/ui/avatar/context';
    import type { AvatarSize } from '@/frontend/types/components/ui/avatar';

    import { setAvatarContext } from '@/frontend/lib/ui/avatar/context';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLSpanElement> {
        size?: AvatarSize;
        ref?: HTMLSpanElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { size = 'default', ref = $bindable(null), class: className, children, ...rest }: Props = $props();

    /**
     * define variable
     *
     * Loading status of the AvatarImage, read by AvatarFallback (Radix Avatar's shared state).
     */
    let status = $state<ImageLoadingStatus>('idle');

    /**
     * define injection
     */
    setAvatarContext({
        get status() {
            return status;
        },
        setStatus: (next) => (status = next),
    });
</script>

<span bind:this={ref} data-slot="avatar" data-size={size} class={['ui-avatar', 'group/avatar', className]} {...rest}>
    {@render children?.()}
</span>
