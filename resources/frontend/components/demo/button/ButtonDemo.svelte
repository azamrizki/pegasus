<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
</script>

<div class="flex flex-wrap items-center gap-2 md:flex-row">
    <Button variant="outline">Button</Button>
    <Button variant="outline" size="icon" aria-label="Submit">
        <Icon name="arrow-up" />
    </Button>
</div>
