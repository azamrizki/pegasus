<!--
@component
SidebarClock — the current date and time (`YYYY-MM-DD HH:mm:ss`, the browser's clock) above the operator menu at the
foot of the sidebar, ticking every second. It starts in the browser only, so the server render leaves it empty, and
hides when the sidebar folds to icons.
-->
<script lang="ts">
    /**
     * define import
     */
    import { onMount } from 'svelte';

    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define variable
     */
    let now = $state<Date | null>(null);
    const text = $derived(now ? format(now) : '');

    /**
     * a number as two digits
     */
    function pad(part: number): string {
        return String(part).padStart(2, '0');
    }

    /**
     * a moment as `YYYY-MM-DD HH:mm:ss`
     */
    function format(date: Date): string {
        return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())} ${pad(date.getHours())}:${pad(date.getMinutes())}:${pad(date.getSeconds())}`;
    }

    /**
     * tick on the second
     */
    onMount(() => {
        let timer: ReturnType<typeof setTimeout>;
        const tick = () => {
            now = new Date();
            timer = setTimeout(tick, 1000 - now.getMilliseconds());
        };
        tick();
        return () => clearTimeout(timer);
    });
</script>

<div class="sidebar-clock" aria-hidden={now ? undefined : true}>
    <Icon name="clock" />
    <time datetime={now?.toISOString()}>{text}</time>
</div>
