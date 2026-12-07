<script lang="ts">
    /**
     * define import
     */
    import { NativeSelect, NativeSelectOption } from '@/frontend/components/ui/native-select';
</script>

<NativeSelect disabled>
    <NativeSelectOption value="">Select priority</NativeSelectOption>
    <NativeSelectOption value="low">Low</NativeSelectOption>
    <NativeSelectOption value="medium">Medium</NativeSelectOption>
    <NativeSelectOption value="high">High</NativeSelectOption>
    <NativeSelectOption value="critical">Critical</NativeSelectOption>
</NativeSelect>
