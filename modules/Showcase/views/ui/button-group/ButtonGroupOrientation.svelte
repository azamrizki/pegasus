<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { ButtonGroup } from '@/frontend/components/ui/button-group';
    import { Icon } from '@/frontend/components/ui/icon';
</script>

<ButtonGroup orientation="vertical" aria-label="Media controls" class="h-fit">
    <Button variant="outline" size="icon">
        <Icon name="plus" />
    </Button>
    <Button variant="outline" size="icon">
        <Icon name="minus" />
    </Button>
</ButtonGroup>
