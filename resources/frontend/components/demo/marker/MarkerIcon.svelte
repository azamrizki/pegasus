<script lang="ts">
    /**
     * define import
     */
    import { Icon } from '@/components/ui/icon';
    import { Marker, MarkerContent, MarkerIcon } from '@/components/ui/marker';
</script>

<div class="flex w-full max-w-sm flex-col gap-12 py-12">
    <Marker>
        <MarkerIcon>
            <Icon name="git-branch" />
        </MarkerIcon>
        <MarkerContent>Switched to a new branch</MarkerContent>
    </Marker>
    <Marker variant="separator">
        <MarkerIcon>
            <Icon name="search" />
        </MarkerIcon>
        <MarkerContent>Explored 4 files</MarkerContent>
    </Marker>
    <Marker class="flex-col">
        <MarkerIcon>
            <Icon name="book-open-check" />
        </MarkerIcon>
        <MarkerContent>Syncing completed</MarkerContent>
    </Marker>
</div>
