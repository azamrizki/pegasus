<script lang="ts">
    /**
     * define import
     */
    import { ButtonElement, FieldScope, FormActions, TextElement } from '@/frontend/components/form';
    import { Button } from '@/frontend/components/ui/button';
    import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogTrigger } from '@/frontend/components/ui/dialog';

    /**
     * define variable
     */
    let open = $state(false);
    const values = $state({ name: 'Pedro Duarte', username: 'peduarte' });
</script>

<Dialog bind:open>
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
        <FieldScope value={values} layout="stack">
            <TextElement name="name" label="Name" />
            <TextElement name="username" label="Username" prefix="@" />
            <FormActions align="end">
                <ButtonElement variant="outline" label="Cancel" onclick={() => (open = false)} />
                <ButtonElement label="Save changes" onclick={() => (open = false)} />
            </FormActions>
        </FieldScope>
    </DialogContent>
</Dialog>
