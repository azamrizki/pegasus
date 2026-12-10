<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { Kbd } from '@/frontend/components/ui/kbd';
</script>

<div class="flex flex-wrap items-center gap-4">
    <Button variant="outline" size="sm" class="pr-2">
        Accept <Kbd>⏎</Kbd>
    </Button>
    <Button variant="outline" size="sm" class="pr-2">
        Cancel <Kbd>Esc</Kbd>
    </Button>
</div>
