<script lang="ts">
    /**
     * define import
     */
    import { Icon } from '@/frontend/components/ui/icon';
    import { Marker, MarkerContent, MarkerIcon } from '@/frontend/components/ui/marker';
    import { Spinner } from '@/frontend/components/ui/spinner';
</script>

<div class="flex w-full max-w-sm flex-col gap-8 py-12">
    <Marker>
        <MarkerIcon>
            <Icon name="git-branch" />
        </MarkerIcon>
        <MarkerContent>Switched to a new branch</MarkerContent>
    </Marker>
    <Marker role="status">
        <MarkerIcon>
            <Spinner />
        </MarkerIcon>
        <MarkerContent class="shimmer">Thinking...</MarkerContent>
    </Marker>
    <Marker variant="separator">
        <MarkerContent>Conversation compacted</MarkerContent>
    </Marker>
    <Marker>
        <MarkerIcon>
            <Icon name="search" />
        </MarkerIcon>
        <MarkerContent>Explored 4 files</MarkerContent>
    </Marker>
</div>
