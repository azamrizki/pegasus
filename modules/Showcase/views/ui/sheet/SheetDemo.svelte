<script lang="ts">
    /**
     * define import
     */
    import { ButtonElement, FieldScope, TextElement } from '@/frontend/components/form';
    import { Button } from '@/frontend/components/ui/button';
    import { Sheet, SheetClose, SheetContent, SheetDescription, SheetFooter, SheetHeader, SheetTitle, SheetTrigger } from '@/frontend/components/ui/sheet';

    /**
     * define variable
     */
    let open = $state(false);
    const values = $state({ name: 'Pedro Duarte', username: 'peduarte' });
</script>

<Sheet bind:open>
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
        <FieldScope value={values} layout="stack" class="px-4">
            <TextElement name="name" label="Name" />
            <TextElement name="username" label="Username" prefix="@" />
        </FieldScope>
        <SheetFooter>
            <ButtonElement label="Save changes" onclick={() => (open = false)} />
            <SheetClose>
                {#snippet child({ props })}
                    <Button variant="outline" {...props}>Close</Button>
                {/snippet}
            </SheetClose>
        </SheetFooter>
    </SheetContent>
</Sheet>
