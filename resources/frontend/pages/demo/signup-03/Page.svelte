<script lang="ts">
    /**
     * define import
     */
    import { Icon } from '@/frontend/components/ui/icon';

    import SignupForm from './SignupForm.svelte';
</script>

<div class="flex min-h-svh flex-col items-center justify-center gap-6 bg-muted p-6 md:p-10">
    <div class="flex w-full max-w-sm flex-col gap-6">
        <!-- svelte-ignore a11y_invalid_attribute -->
        <a href="#" class="flex items-center gap-2 self-center font-medium">
            <div class="flex size-6 items-center justify-center rounded-md bg-primary text-primary-foreground">
                <Icon name="gallery-vertical-end" class="size-4" />
            </div>
            Acme Inc.
        </a>
        <SignupForm />
    </div>
</div>
