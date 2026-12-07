<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { ButtonGroup } from '@/frontend/components/ui/button-group';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/ui/input';
</script>

<ButtonGroup>
    <Input placeholder="Search..." />
    <Button variant="outline" aria-label="Search">
        <Icon name="search" />
    </Button>
</ButtonGroup>
