<script lang="ts">
    /**
     * define import
     */
    import { FieldScope, TextElement } from '@/frontend/components/form';
    import { Button } from '@/frontend/components/ui/button';
    import { Sheet, SheetClose, SheetContent, SheetDescription, SheetFooter, SheetHeader, SheetTitle, SheetTrigger } from '@/frontend/components/ui/sheet';

    /**
     * define variable
     */
    const SHEET_SIDES = ['top', 'right', 'bottom', 'left'] as const;
    const values = $state({ name: 'Pedro Duarte', username: 'peduarte' });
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
                <FieldScope value={values} columns={{ label: 3 }} class="px-4">
                    <TextElement name="name" label="Name" />
                    <TextElement name="username" label="Username" prefix="@" />
                </FieldScope>
                <SheetFooter>
                    <SheetClose>
                        {#snippet child({ props })}
                            <Button {...props}>Save changes</Button>
                        {/snippet}
                    </SheetClose>
                </SheetFooter>
            </SheetContent>
        </Sheet>
    {/each}
</div>
