<script lang="ts">
    /**
     * define import
     */
    import { page } from '@inertiajs/svelte';

    import Showcase from '@/frontend/components/demo/Showcase.svelte';

    /**
     * define variable
     *
     * `?example=<id>` renders one example alone, the same framing as ui.shadcn.com/view/new-york-v4/<id>.
     */
    const example = $derived(new URL(page.url, 'http://localhost').searchParams.get('example'));
</script>

<Showcase {example} />
