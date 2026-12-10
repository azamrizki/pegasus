<script lang="ts">
    /**
     * define import
     */
    import { Icon } from '@/frontend/components/ui/icon';
    import { Marker, MarkerContent, MarkerIcon } from '@/frontend/components/ui/marker';
</script>

<div class="flex w-full max-w-sm flex-col gap-3 py-12">
    <Marker variant="border">
        <MarkerIcon>
            <Icon name="git-branch" />
        </MarkerIcon>
        <MarkerContent>Switched to release-candidate</MarkerContent>
    </Marker>
    <Marker variant="border">
        <MarkerIcon>
            <Icon name="search" />
        </MarkerIcon>
        <MarkerContent>Reviewed 8 related files</MarkerContent>
    </Marker>
    <Marker variant="border">
        <MarkerIcon>
            <Icon name="file-text" />
        </MarkerIcon>
        <MarkerContent>Opened implementation notes</MarkerContent>
    </Marker>
</div>
