<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogTrigger } from '@/frontend/components/ui/dialog';
    import { Drawer, DrawerClose, DrawerContent, DrawerDescription, DrawerFooter, DrawerHeader, DrawerTitle, DrawerTrigger } from '@/frontend/components/ui/drawer';
    import { Input } from '@/frontend/components/ui/input';
    import { Label } from '@/frontend/components/ui/label';
    import { useMediaQuery } from '@/frontend/composables/useMediaQuery.svelte';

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
</script>

{#snippet profileForm(className?: string)}
    <form class={['grid items-start gap-6', className]}>
        <div class="grid gap-3">
            <Label for="email">Email</Label>
            <Input type="email" id="email" value="shadcn@example.com" />
        </div>
        <div class="grid gap-3">
            <Label for="username">Username</Label>
            <Input id="username" value="@shadcn" />
        </div>
        <Button type="submit">Save changes</Button>
    </form>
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
