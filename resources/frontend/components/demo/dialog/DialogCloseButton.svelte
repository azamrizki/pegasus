<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/frontend/components/ui/dialog';
    import { Input } from '@/frontend/components/ui/input';
    import { Label } from '@/frontend/components/ui/label';
</script>

<Dialog>
    <DialogTrigger>
        {#snippet child({ props })}
            <Button variant="outline" {...props}>Share</Button>
        {/snippet}
    </DialogTrigger>
    <DialogContent class="sm:max-w-md">
        <DialogHeader>
            <DialogTitle>Share link</DialogTitle>
            <DialogDescription>Anyone who has this link will be able to view this.</DialogDescription>
        </DialogHeader>
        <div class="flex items-center gap-2">
            <div class="grid flex-1 gap-2">
                <Label for="link" class="sr-only">Link</Label>
                <Input id="link" value="https://ui.shadcn.com/docs/installation" readonly />
            </div>
        </div>
        <DialogFooter class="sm:justify-start">
            <DialogClose>
                {#snippet child({ props })}
                    <Button type="button" variant="secondary" {...props}>Close</Button>
                {/snippet}
            </DialogClose>
        </DialogFooter>
    </DialogContent>
</Dialog>
