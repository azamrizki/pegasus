<script lang="ts">
    /**
     * define import
     */
    import { Input } from '@/frontend/components/ui/input';
    import { Label } from '@/frontend/components/ui/label';
</script>

<div class="grid w-full max-w-sm items-center gap-3">
    <Label for="picture">Picture</Label>
    <Input id="picture" type="file" />
</div>
