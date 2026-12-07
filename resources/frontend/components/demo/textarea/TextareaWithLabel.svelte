<script lang="ts">
    /**
     * define import
     */
    import { Label } from '@/frontend/components/ui/label';
    import { Textarea } from '@/frontend/components/ui/textarea';
</script>

<div class="grid w-full gap-3">
    <Label for="message">Your message</Label>
    <Textarea placeholder="Type your message here." id="message" />
</div>
