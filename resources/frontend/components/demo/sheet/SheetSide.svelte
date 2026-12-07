<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { Input } from '@/frontend/components/ui/input';
    import { Label } from '@/frontend/components/ui/label';
    import { Sheet, SheetClose, SheetContent, SheetDescription, SheetFooter, SheetHeader, SheetTitle, SheetTrigger } from '@/frontend/components/ui/sheet';

    /**
     * define variable
     */
    const SHEET_SIDES = ['top', 'right', 'bottom', 'left'] as const;
</script>

<div class="grid grid-cols-2 gap-2">
    {#each SHEET_SIDES as side (side)}
        <Sheet>
            <SheetTrigger>
                {#snippet child({ props })}
                    <Button variant="outline" {...props}>{side}</Button>
                {/snippet}
            </SheetTrigger>
            <SheetContent {side}>
                <SheetHeader>
                    <SheetTitle>Edit profile</SheetTitle>
                    <SheetDescription>Make changes to your profile here. Click save when you&apos;re done.</SheetDescription>
                </SheetHeader>
                <div class="grid gap-4 py-4">
                    <div class="grid grid-cols-4 items-center gap-4">
                        <Label for="name" class="text-right">Name</Label>
                        <Input id="name" value="Pedro Duarte" class="col-span-3" />
                    </div>
                    <div class="grid grid-cols-4 items-center gap-4">
                        <Label for="username" class="text-right">Username</Label>
                        <Input id="username" value="@peduarte" class="col-span-3" />
                    </div>
                </div>
                <SheetFooter>
                    <SheetClose>
                        {#snippet child({ props })}
                            <Button type="submit" {...props}>Save changes</Button>
                        {/snippet}
                    </SheetClose>
                </SheetFooter>
            </SheetContent>
        </Sheet>
    {/each}
</div>
