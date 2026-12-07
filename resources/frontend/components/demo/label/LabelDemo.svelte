<script lang="ts">
    /**
     * define import
     */
    import { Checkbox } from '@/frontend/components/ui/checkbox';
    import { Label } from '@/frontend/components/ui/label';
</script>

<div>
    <div class="flex items-center space-x-2">
        <Checkbox id="terms" />
        <Label for="terms">Accept terms and conditions</Label>
    </div>
</div>
