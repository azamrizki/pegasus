<script lang="ts">
    /**
     * define import
     */
    import { Icon } from '@/frontend/components/ui/icon';

    import SignupForm from './SignupForm.svelte';
</script>

<div class="grid min-h-svh lg:grid-cols-2">
    <div class="flex flex-col gap-4 p-6 md:p-10">
        <div class="flex justify-center gap-2 md:justify-start">
            <!-- svelte-ignore a11y_invalid_attribute -->
            <a href="#" class="flex items-center gap-2 font-medium">
                <div class="flex size-6 items-center justify-center rounded-md bg-primary text-primary-foreground">
                    <Icon name="gallery-vertical-end" class="size-4" />
                </div>
                Acme Inc.
            </a>
        </div>
        <div class="flex flex-1 items-center justify-center">
            <div class="w-full max-w-xs">
                <SignupForm />
            </div>
        </div>
    </div>
    <div class="relative hidden bg-muted lg:block">
        <!-- svelte-ignore a11y_img_redundant_alt -->
        <img src="/placeholder.svg" alt="Image" class="absolute inset-0 h-full w-full object-cover dark:brightness-[0.2] dark:grayscale" />
    </div>
</div>
