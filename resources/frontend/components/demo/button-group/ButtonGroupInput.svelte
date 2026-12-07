<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/components/ui/button';
    import { ButtonGroup } from '@/components/ui/button-group';
    import { Icon } from '@/components/ui/icon';
    import { Input } from '@/components/ui/input';
</script>

<ButtonGroup>
    <Input placeholder="Search..." />
    <Button variant="outline" aria-label="Search">
        <Icon name="search" />
    </Button>
</ButtonGroup>
