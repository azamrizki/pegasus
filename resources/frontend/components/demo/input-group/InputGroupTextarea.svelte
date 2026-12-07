<script lang="ts">
    /**
     * define import
     */
    import { Icon } from '@/frontend/components/ui/icon';
    import { InputGroup, InputGroupAddon, InputGroupButton, InputGroupText, InputGroupTextarea } from '@/frontend/components/ui/input-group';
</script>

<div class="grid w-full max-w-md gap-4">
    <InputGroup>
        <InputGroupTextarea id="textarea-code-32" placeholder="console.log('Hello, world!');" class="min-h-[200px]" />
        <InputGroupAddon align="block-end" class="border-t">
            <InputGroupText>Line 1, Column 1</InputGroupText>
            <InputGroupButton size="sm" class="ml-auto" variant="default">
                Run <Icon name="tabler:corner-down-left" />
            </InputGroupButton>
        </InputGroupAddon>
        <InputGroupAddon align="block-start" class="border-b">
            <InputGroupText class="font-mono font-medium">
                <Icon name="tabler:brand-javascript" />
                script.js
            </InputGroupText>
            <InputGroupButton class="ml-auto" size="icon-xs">
                <Icon name="tabler:refresh" />
            </InputGroupButton>
            <InputGroupButton variant="ghost" size="icon-xs">
                <Icon name="tabler:copy" />
            </InputGroupButton>
        </InputGroupAddon>
    </InputGroup>
</div>
