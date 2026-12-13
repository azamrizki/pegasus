<script lang="ts">
    /**
     * define import
     */
    import { FieldScope, TextElement } from '@/frontend/components/form';
    import { Button } from '@/frontend/components/ui/button';
    import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/frontend/components/ui/dialog';

    /**
     * define variable
     */
    const values = $state({ link: 'https://ui.shadcn.com/docs/installation' });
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
        <FieldScope value={values} layout="stack">
            <TextElement name="link" ariaLabel="Link" readonly />
        </FieldScope>
        <DialogFooter class="sm:justify-start">
            <DialogClose>
                {#snippet child({ props })}
                    <Button type="button" variant="secondary" {...props}>Close</Button>
                {/snippet}
            </DialogClose>
        </DialogFooter>
    </DialogContent>
</Dialog>
