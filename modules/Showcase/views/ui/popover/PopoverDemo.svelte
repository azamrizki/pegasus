<script lang="ts">
    /**
     * define import
     */
    import { FieldScope, TextElement } from '@/frontend/components/form';
    import { Button } from '@/frontend/components/ui/button';
    import { Popover, PopoverContent, PopoverTrigger } from '@/frontend/components/ui/popover';

    /**
     * define variable
     */
    const values = $state({ width: '100%', maxWidth: '300px', height: '25px', maxHeight: 'none' });
</script>

<Popover>
    <PopoverTrigger>
        {#snippet child({ props })}
            <Button variant="outline" {...props}>Open popover</Button>
        {/snippet}
    </PopoverTrigger>
    <PopoverContent class="w-80">
        <div class="grid gap-4">
            <div class="space-y-2">
                <h4 class="leading-none font-medium">Dimensions</h4>
                <p class="text-sm text-muted-foreground">Set the dimensions for the layer.</p>
            </div>
            <FieldScope value={values} columns={{ label: 4 }}>
                <TextElement name="width" label="Width" />
                <TextElement name="maxWidth" label="Max. width" />
                <TextElement name="height" label="Height" />
                <TextElement name="maxHeight" label="Max. height" />
            </FieldScope>
        </div>
    </PopoverContent>
</Popover>
