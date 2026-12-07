<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { ButtonGroup } from '@/frontend/components/ui/button-group';
    import { Icon } from '@/frontend/components/ui/icon';
</script>

<ButtonGroup>
    <ButtonGroup>
        <Button variant="outline" size="sm">1</Button>
        <Button variant="outline" size="sm">2</Button>
        <Button variant="outline" size="sm">3</Button>
        <Button variant="outline" size="sm">4</Button>
        <Button variant="outline" size="sm">5</Button>
    </ButtonGroup>
    <ButtonGroup>
        <Button variant="outline" size="icon-sm" aria-label="Previous">
            <Icon name="arrow-left" />
        </Button>
        <Button variant="outline" size="icon-sm" aria-label="Next">
            <Icon name="arrow-right" />
        </Button>
    </ButtonGroup>
</ButtonGroup>
