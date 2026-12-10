<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { toast } from '@/frontend/components/ui/sonner';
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
