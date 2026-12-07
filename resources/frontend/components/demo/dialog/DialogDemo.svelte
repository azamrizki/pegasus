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
    <form>
        <DialogTrigger>
            {#snippet child({ props })}
                <Button variant="outline" {...props}>Open Dialog</Button>
            {/snippet}
        </DialogTrigger>
        <DialogContent class="sm:max-w-[425px]">
            <DialogHeader>
                <DialogTitle>Edit profile</DialogTitle>
                <DialogDescription>Make changes to your profile here. Click save when you&apos;re done.</DialogDescription>
            </DialogHeader>
            <div class="grid gap-4">
                <div class="grid gap-3">
                    <Label for="name-1">Name</Label>
                    <Input id="name-1" name="name" value="Pedro Duarte" />
                </div>
                <div class="grid gap-3">
                    <Label for="username-1">Username</Label>
                    <Input id="username-1" name="username" value="@peduarte" />
                </div>
            </div>
            <DialogFooter>
                <DialogClose>
                    {#snippet child({ props })}
                        <Button variant="outline" {...props}>Cancel</Button>
                    {/snippet}
                </DialogClose>
                <Button type="submit">Save changes</Button>
            </DialogFooter>
        </DialogContent>
    </form>
</Dialog>
