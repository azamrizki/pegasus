<script lang="ts">
    /**
     * define import
     */
    import { ButtonGroup, ButtonGroupText } from '@/components/ui/button-group';
    import { Icon } from '@/components/ui/icon';
    import { InputGroup, InputGroupAddon, InputGroupInput } from '@/components/ui/input-group';
    import { Label } from '@/components/ui/label';
</script>

<div class="grid w-full max-w-sm gap-6">
    <ButtonGroup>
        <ButtonGroupText>
            {#snippet child({ props })}
                <Label {...props} for="url">https://</Label>
            {/snippet}
        </ButtonGroupText>
        <InputGroup>
            <InputGroupInput id="url" />
            <InputGroupAddon align="inline-end">
                <Icon name="link-horizontal" />
            </InputGroupAddon>
        </InputGroup>
        <ButtonGroupText>.com</ButtonGroupText>
    </ButtonGroup>
</div>
