<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/frontend/components/ui/dialog';
    import {
        DropdownMenu,
        DropdownMenuContent,
        DropdownMenuGroup,
        DropdownMenuItem,
        DropdownMenuLabel,
        DropdownMenuTrigger,
    } from '@/frontend/components/ui/dropdown-menu';
    import { Field, FieldGroup, FieldLabel } from '@/frontend/components/ui/field';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/ui/input';
    import { Label } from '@/frontend/components/ui/label';
    import { Textarea } from '@/frontend/components/ui/textarea';

    /**
     * define variable
     */
    let showNewDialog = $state(false);
    let showShareDialog = $state(false);
</script>

<DropdownMenu modal={false}>
    <DropdownMenuTrigger>
        {#snippet child({ props })}
            <Button variant="outline" aria-label="Open menu" size="icon-sm" {...props}>
                <Icon name="ellipsis" />
            </Button>
        {/snippet}
    </DropdownMenuTrigger>
    <DropdownMenuContent class="w-40" align="end">
        <DropdownMenuLabel>File Actions</DropdownMenuLabel>
        <DropdownMenuGroup>
            <DropdownMenuItem onSelect={() => (showNewDialog = true)}>New File...</DropdownMenuItem>
            <DropdownMenuItem onSelect={() => (showShareDialog = true)}>Share...</DropdownMenuItem>
            <DropdownMenuItem disabled>Download</DropdownMenuItem>
        </DropdownMenuGroup>
    </DropdownMenuContent>
</DropdownMenu>
<Dialog bind:open={showNewDialog}>
    <DialogContent class="sm:max-w-[425px]">
        <DialogHeader>
            <DialogTitle>Create New File</DialogTitle>
            <DialogDescription>Provide a name for your new file. Click create when you&apos;re done.</DialogDescription>
        </DialogHeader>
        <FieldGroup class="pb-3">
            <Field>
                <FieldLabel for="filename">File Name</FieldLabel>
                <Input id="filename" name="filename" placeholder="document.txt" />
            </Field>
        </FieldGroup>
        <DialogFooter>
            <DialogClose>
                {#snippet child({ props })}
                    <Button variant="outline" {...props}>Cancel</Button>
                {/snippet}
            </DialogClose>
            <Button type="submit">Create</Button>
        </DialogFooter>
    </DialogContent>
</Dialog>
<Dialog bind:open={showShareDialog}>
    <DialogContent class="sm:max-w-[425px]">
        <DialogHeader>
            <DialogTitle>Share File</DialogTitle>
            <DialogDescription>Anyone with the link will be able to view this file.</DialogDescription>
        </DialogHeader>
        <FieldGroup class="py-3">
            <Field>
                <Label for="email">Email Address</Label>
                <Input id="email" name="email" type="email" placeholder="shadcn@vercel.com" autocomplete="off" />
            </Field>
            <Field>
                <FieldLabel for="message">Message (Optional)</FieldLabel>
                <Textarea id="message" name="message" placeholder="Check out this file" />
            </Field>
        </FieldGroup>
        <DialogFooter>
            <DialogClose>
                {#snippet child({ props })}
                    <Button variant="outline" {...props}>Cancel</Button>
                {/snippet}
            </DialogClose>
            <Button type="submit">Send Invite</Button>
        </DialogFooter>
    </DialogContent>
</Dialog>
