<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/components/ui/button';
    import { ButtonGroup } from '@/components/ui/button-group';
    import { Icon } from '@/components/ui/icon';
</script>

<ButtonGroup orientation="vertical" aria-label="Media controls" class="h-fit">
    <Button variant="outline" size="icon">
        <Icon name="plus" />
    </Button>
    <Button variant="outline" size="icon">
        <Icon name="minus" />
    </Button>
</ButtonGroup>
