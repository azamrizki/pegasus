<script lang="ts">
    /**
     * define import
     */
    import { NativeSelect, NativeSelectOption } from '@/frontend/components/ui/native-select';
</script>

<NativeSelect aria-invalid="true">
    <NativeSelectOption value="">Select role</NativeSelectOption>
    <NativeSelectOption value="admin">Admin</NativeSelectOption>
    <NativeSelectOption value="editor">Editor</NativeSelectOption>
    <NativeSelectOption value="viewer">Viewer</NativeSelectOption>
    <NativeSelectOption value="guest">Guest</NativeSelectOption>
</NativeSelect>
