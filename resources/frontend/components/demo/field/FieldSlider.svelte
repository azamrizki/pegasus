<script lang="ts">
    /**
     * define import
     */
    import { Field, FieldDescription, FieldTitle } from '@/frontend/components/ui/field';
    import { Slider } from '@/frontend/components/ui/slider';

    /**
     * define variable
     */
    let value = $state([200, 800]);
</script>

<div class="w-full max-w-md">
    <Field>
        <FieldTitle>Price Range</FieldTitle>
        <FieldDescription>
            Set your budget range ($<span class="font-medium tabular-nums">{value[0]}</span> - <span class="font-medium tabular-nums">{value[1]}</span>).
        </FieldDescription>
        <Slider bind:value max={1000} min={0} step={10} class="mt-2 w-full" aria-label="Price Range" />
    </Field>
</div>
