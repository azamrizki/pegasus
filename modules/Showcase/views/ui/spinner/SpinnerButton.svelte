<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { Spinner } from '@/frontend/components/ui/spinner';
</script>

<div class="flex flex-col items-center gap-4">
    <Button disabled size="sm">
        <Spinner />
        Loading...
    </Button>
    <Button variant="outline" disabled size="sm">
        <Spinner />
        Please wait
    </Button>
    <Button variant="secondary" disabled size="sm">
        <Spinner />
        Processing
    </Button>
</div>
