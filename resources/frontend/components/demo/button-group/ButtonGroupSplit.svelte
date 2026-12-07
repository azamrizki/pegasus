<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { ButtonGroup, ButtonGroupSeparator } from '@/frontend/components/ui/button-group';
    import { Icon } from '@/frontend/components/ui/icon';
</script>

<ButtonGroup>
    <Button variant="secondary">Button</Button>
    <ButtonGroupSeparator />
    <Button size="icon" variant="secondary">
        <Icon name="tabler:plus" />
    </Button>
</ButtonGroup>
