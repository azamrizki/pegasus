<script lang="ts">
    /**
     * define import
     */
    import { Empty, EmptyContent, EmptyDescription, EmptyHeader, EmptyTitle } from '@/frontend/components/ui/empty';
    import { Icon } from '@/frontend/components/ui/icon';
    import { InputGroup, InputGroupAddon, InputGroupInput } from '@/frontend/components/ui/input-group';
    import { Kbd } from '@/frontend/components/ui/kbd';
</script>

<Empty>
    <EmptyHeader>
        <EmptyTitle>404 - Not Found</EmptyTitle>
        <EmptyDescription>The page you&apos;re looking for doesn&apos;t exist. Try searching for what you need below.</EmptyDescription>
    </EmptyHeader>
    <EmptyContent>
        <InputGroup class="sm:w-3/4">
            <InputGroupInput placeholder="Try searching for pages..." />
            <InputGroupAddon>
                <Icon name="search" />
            </InputGroupAddon>
            <InputGroupAddon align="inline-end">
                <Kbd>/</Kbd>
            </InputGroupAddon>
        </InputGroup>
        <EmptyDescription>
            Need help? <!-- svelte-ignore a11y_invalid_attribute --><a href="#">Contact support</a>
        </EmptyDescription>
    </EmptyContent>
</Empty>
