<script lang="ts">
    /**
     * define import
     */
    import { useMediaQuery } from '@/frontend/composables/useMediaQuery.svelte';

    import { ButtonElement, FieldScope, TextElement } from '@/frontend/components/form';
    import { Button } from '@/frontend/components/ui/button';
    import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogTrigger } from '@/frontend/components/ui/dialog';
    import { Drawer, DrawerClose, DrawerContent, DrawerDescription, DrawerFooter, DrawerHeader, DrawerTitle, DrawerTrigger } from '@/frontend/components/ui/drawer';

    /**
     * define initialization
     *
     * The example's `text-left` on DrawerHeader is left out: on ui.shadcn.com the header's
     * `group-data-[vaul-drawer-direction=bottom]/drawer-content:text-center` beats it by specificity (the
     * header renders centred), while here that rule sits in @layer components and the utility would win.
     */
    const isDesktop = useMediaQuery('(min-width: 768px)');

    /**
     * define variable
     */
    let open = $state(false);
    const values = $state({ email: 'shadcn@example.com', username: 'shadcn' });
</script>

{#snippet profileForm(className?: string)}
    <FieldScope value={values} layout="stack" class={className}>
        <TextElement name="email" type="email" label="Email" />
        <TextElement name="username" label="Username" prefix="@" />
        <ButtonElement label="Save changes" full onclick={() => (open = false)} />
    </FieldScope>
{/snippet}

{#if isDesktop.matches}
    <Dialog bind:open>
        <DialogTrigger>
            {#snippet child({ props })}
                <Button variant="outline" {...props}>Edit Profile</Button>
            {/snippet}
        </DialogTrigger>
        <DialogContent class="sm:max-w-[425px]">
            <DialogHeader>
                <DialogTitle>Edit profile</DialogTitle>
                <DialogDescription>Make changes to your profile here. Click save when you&apos;re done.</DialogDescription>
            </DialogHeader>
            {@render profileForm()}
        </DialogContent>
    </Dialog>
{:else}
    <Drawer bind:open>
        <DrawerTrigger>
            {#snippet child({ props })}
                <Button variant="outline" {...props}>Edit Profile</Button>
            {/snippet}
        </DrawerTrigger>
        <DrawerContent>
            <DrawerHeader>
                <DrawerTitle>Edit profile</DrawerTitle>
                <DrawerDescription>Make changes to your profile here. Click save when you&apos;re done.</DrawerDescription>
            </DrawerHeader>
            {@render profileForm('px-4')}
            <DrawerFooter class="pt-2">
                <DrawerClose>
                    {#snippet child({ props })}
                        <Button variant="outline" {...props}>Cancel</Button>
                    {/snippet}
                </DrawerClose>
            </DrawerFooter>
        </DrawerContent>
    </Drawer>
{/if}
