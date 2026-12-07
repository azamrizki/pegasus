<script lang="ts">
    /**
     * define import
     */
    import { Icon } from '@/frontend/components/ui/icon';
</script>

<!--
    The example defines its own spinner on LoaderIcon instead of the shared Spinner.
-->
<div class="flex items-center gap-4">
    <Icon name="loader" role="status" aria-label="Loading" aria-hidden={undefined} class="size-4 animate-spin" />
</div>
