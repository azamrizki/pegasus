<script lang="ts">
    /**
     * define import
     */
    import { Input } from '@/frontend/components/ui/input';
    import { Label } from '@/frontend/components/ui/label';
</script>

<div class="grid w-full max-w-sm items-center gap-3">
    <Label for="email-2">Email</Label>
    <Input type="email" id="email-2" placeholder="Email" />
    <p class="text-sm text-muted-foreground">Enter your email address.</p>
</div>
