<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Direction } from '@/frontend/lib/ui/direction/context';

    import { setDirectionContext } from '@/frontend/lib/ui/direction/context';

    /**
     * define types
     *
     * `direction` is shadcn's alias of Radix's `dir`; it wins when both are given.
     */
    interface Props {
        dir?: Direction;
        direction?: Direction;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { dir, direction, children }: Props = $props();

    /**
     * define injection
     */
    setDirectionContext({
        get current() {
            return direction ?? dir ?? 'ltr';
        },
    });
</script>

{@render children?.()}
