<script lang="ts">
    /**
     * define import
     */
    import { Icon } from '@/frontend/components/ui/icon';
    import { InputGroup, InputGroupAddon, InputGroupInput, InputGroupText } from '@/frontend/components/ui/input-group';
    import { Spinner } from '@/frontend/components/ui/spinner';
</script>

<div class="grid w-full max-w-sm gap-4">
    <InputGroup data-disabled="true">
        <InputGroupInput placeholder="Searching..." disabled />
        <InputGroupAddon align="inline-end">
            <Spinner />
        </InputGroupAddon>
    </InputGroup>
    <InputGroup data-disabled="true">
        <InputGroupInput placeholder="Processing..." disabled />
        <InputGroupAddon>
            <Spinner />
        </InputGroupAddon>
    </InputGroup>
    <InputGroup data-disabled="true">
        <InputGroupInput placeholder="Saving changes..." disabled />
        <InputGroupAddon align="inline-end">
            <InputGroupText>Saving...</InputGroupText>
            <Spinner />
        </InputGroupAddon>
    </InputGroup>
    <InputGroup data-disabled="true">
        <InputGroupInput placeholder="Refreshing data..." disabled />
        <InputGroupAddon>
            <Icon name="loader" class="animate-spin" />
        </InputGroupAddon>
        <InputGroupAddon align="inline-end">
            <InputGroupText class="text-muted-foreground">Please wait...</InputGroupText>
        </InputGroupAddon>
    </InputGroup>
</div>
