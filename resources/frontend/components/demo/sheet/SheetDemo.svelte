<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { Input } from '@/frontend/components/ui/input';
    import { Label } from '@/frontend/components/ui/label';
    import { Sheet, SheetClose, SheetContent, SheetDescription, SheetFooter, SheetHeader, SheetTitle, SheetTrigger } from '@/frontend/components/ui/sheet';
</script>

<Sheet>
    <SheetTrigger>
        {#snippet child({ props })}
            <Button variant="outline" {...props}>Open</Button>
        {/snippet}
    </SheetTrigger>
    <SheetContent>
        <SheetHeader>
            <SheetTitle>Edit profile</SheetTitle>
            <SheetDescription>Make changes to your profile here. Click save when you&apos;re done.</SheetDescription>
        </SheetHeader>
        <div class="grid flex-1 auto-rows-min gap-6 px-4">
            <div class="grid gap-3">
                <Label for="sheet-demo-name">Name</Label>
                <Input id="sheet-demo-name" value="Pedro Duarte" />
            </div>
            <div class="grid gap-3">
                <Label for="sheet-demo-username">Username</Label>
                <Input id="sheet-demo-username" value="@peduarte" />
            </div>
        </div>
        <SheetFooter>
            <Button type="submit">Save changes</Button>
            <SheetClose>
                {#snippet child({ props })}
                    <Button variant="outline" {...props}>Close</Button>
                {/snippet}
            </SheetClose>
        </SheetFooter>
    </SheetContent>
</Sheet>
