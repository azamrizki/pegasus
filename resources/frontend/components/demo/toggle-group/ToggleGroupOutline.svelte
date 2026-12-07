<script lang="ts">
    /**
     * define import
     */
    import { Icon } from '@/components/ui/icon';
    import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
</script>

<ToggleGroup type="multiple" variant="outline">
    <ToggleGroupItem value="bold" aria-label="Toggle bold">
        <Icon name="letter-b" class="h-4 w-4" />
    </ToggleGroupItem>
    <ToggleGroupItem value="italic" aria-label="Toggle italic">
        <Icon name="italic" class="h-4 w-4" />
    </ToggleGroupItem>
    <ToggleGroupItem value="strikethrough" aria-label="Toggle strikethrough">
        <Icon name="underline" class="h-4 w-4" />
    </ToggleGroupItem>
</ToggleGroup>
