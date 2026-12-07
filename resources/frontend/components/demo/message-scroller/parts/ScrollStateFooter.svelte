<script lang="ts">
    /**
     * define import
     */
    import { CardFooter } from '@/frontend/components/ui/card';
    import { useMessageScrollerScrollable } from '@/frontend/components/ui/message-scroller';

    /**
     * define initialization
     */
    const scrollable = useMessageScrollerScrollable();

    /**
     * define variable
     */
    const status = $derived.by(() => {
        if (scrollable.start && scrollable.end) return 'You can scroll both ways.';
        if (scrollable.end) return 'You are at the top. You can only scroll down.';
        if (scrollable.start) return 'You are at the bottom. You can only scroll up.';

        return 'All messages fit in the viewport.';
    });
</script>

<CardFooter class="justify-center border-t text-center text-sm text-muted-foreground">
    {status}
</CardFooter>
