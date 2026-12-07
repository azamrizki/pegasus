<script lang="ts">
    /**
     * define import
     */
    import { Icon } from '@/frontend/components/ui/icon';
    import { InputGroup, InputGroupAddon, InputGroupInput } from '@/frontend/components/ui/input-group';
    import { Kbd } from '@/frontend/components/ui/kbd';
</script>

<div class="flex w-full max-w-xs flex-col gap-6">
    <InputGroup>
        <InputGroupInput placeholder="Search..." />
        <InputGroupAddon>
            <Icon name="search" />
        </InputGroupAddon>
        <InputGroupAddon align="inline-end">
            <Kbd>⌘</Kbd>
            <Kbd>K</Kbd>
        </InputGroupAddon>
    </InputGroup>
</div>
