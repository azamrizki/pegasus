<script lang="ts">
    /**
     * define import
     */
    import { Icon } from '@/frontend/components/ui/icon';
    import { InputGroup, InputGroupAddon, InputGroupButton, InputGroupInput, InputGroupTextarea } from '@/frontend/components/ui/input-group';
    import { Spinner } from '@/frontend/components/ui/spinner';
</script>

<div class="flex w-full max-w-md flex-col gap-4">
    <InputGroup>
        <InputGroupInput placeholder="Send a message..." disabled />
        <InputGroupAddon align="inline-end">
            <Spinner />
        </InputGroupAddon>
    </InputGroup>
    <InputGroup>
        <InputGroupTextarea placeholder="Send a message..." disabled />
        <InputGroupAddon align="block-end">
            <Spinner /> Validating...
            <InputGroupButton class="ml-auto" variant="default">
                <Icon name="arrow-up" />
                <span class="sr-only">Send</span>
            </InputGroupButton>
        </InputGroupAddon>
    </InputGroup>
</div>
