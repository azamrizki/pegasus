<script lang="ts">
    /**
     * define import
     */
    import { Calendar } from '@/frontend/components/ui/calendar';

    /**
     * define variable
     */
    let date = $state<Date | undefined>(new Date());
</script>

<Calendar mode="single" bind:selected={date} class="rounded-md border shadow-sm" captionLayout="dropdown" />
