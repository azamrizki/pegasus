<script lang="ts">
    /**
     * define import
     */
    import { onMount } from 'svelte';
    import { Progress } from '@/frontend/components/ui/progress';

    /**
     * define variable
     */
    let progress = $state(13);

    /**
     * move to 66% half a second after mount, like the React example's timer
     */
    onMount(() => {
        const timer = setTimeout(() => (progress = 66), 500);
        return () => clearTimeout(timer);
    });
</script>

<Progress value={progress} class="w-[60%]" />
