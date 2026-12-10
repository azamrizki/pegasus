<script lang="ts">
    /**
     * define import
     */
    import { Separator } from '@/frontend/components/ui/separator';
</script>

<div>
    <div class="space-y-1">
        <h4 class="text-sm leading-none font-medium">Radix Primitives</h4>
        <p class="text-sm text-muted-foreground">An open-source UI component library.</p>
    </div>
    <Separator class="my-4" />
    <div class="flex h-5 items-center space-x-4 text-sm">
        <div>Blog</div>
        <Separator orientation="vertical" />
        <div>Docs</div>
        <Separator orientation="vertical" />
        <div>Source</div>
    </div>
</div>
