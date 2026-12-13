<script lang="ts">
    /**
     * define import
     */
    import { ResizableHandle, ResizablePanel, ResizablePanelGroup } from '@/frontend/components/ui/resizable';
</script>

<ResizablePanelGroup orientation="vertical" class="min-h-[200px] max-w-md rounded-lg border md:min-w-[450px]">
    <ResizablePanel defaultSize="25%">
        <div class="flex h-full items-center justify-center p-6">
            <span class="font-semibold">Header</span>
        </div>
    </ResizablePanel>
    <ResizableHandle />
    <ResizablePanel defaultSize="75%">
        <div class="flex h-full items-center justify-center p-6">
            <span class="font-semibold">Content</span>
        </div>
    </ResizablePanel>
</ResizablePanelGroup>
