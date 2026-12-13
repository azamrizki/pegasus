<script lang="ts">
    /**
     * define import
     */
    import ShowcaseCode from '../../partials/ShowcaseCode.svelte';
    import SidebarPreview from './parts/SidebarPreview.svelte';

    /**
     * define variable
     *
     * A detached card with a gap around it.
     */
    const config = `'sidebar' => [
    'variant' => 'floating',
    'collapsible' => 'icon',
    'side' => 'left',
],`;
</script>

<SidebarPreview variant="floating" collapsible="icon" side="left" />
<ShowcaseCode source={config} path="config/ui.php" open />
