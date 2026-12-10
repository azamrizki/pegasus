<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { Spinner } from '@/frontend/components/ui/spinner';
</script>

<Button size="sm" variant="outline" disabled>
    <Spinner />
    Submit
</Button>
