<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/components/ui/button';
    import { ButtonGroup, ButtonGroupSeparator } from '@/components/ui/button-group';
    import { Icon } from '@/components/ui/icon';
</script>

<ButtonGroup>
    <Button variant="secondary">Button</Button>
    <ButtonGroupSeparator />
    <Button size="icon" variant="secondary">
        <Icon name="tabler:plus" />
    </Button>
</ButtonGroup>
