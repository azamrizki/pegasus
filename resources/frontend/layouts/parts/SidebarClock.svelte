<!--
@component
SidebarClock — the current date and time (`YYYY-MM-DD HH:mm:ss`, the browser's clock told in the display timezone the
backend formats dates in, shared as `timezone`) above the operator menu at the foot of the sidebar, ticking every
second. It starts in the browser only, so the server render leaves it empty, and hides when the sidebar folds to icons.
-->
<script lang="ts">
    /**
     * define import
     */
    import { page } from '@inertiajs/svelte';
    import { onMount } from 'svelte';

    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define variable
     */
    let now = $state<Date | null>(null);
    const formatter = $derived(clockFormatter(page.props.timezone));
    const text = $derived(now ? format(now) : '');

    /**
     * the parts of a moment in a timezone, 24-hour; the browser's own zone when the id is unknown to it
     */
    function clockFormatter(timeZone: string | undefined): Intl.DateTimeFormat {
        const options: Intl.DateTimeFormatOptions = { year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' };
        try {
            return new Intl.DateTimeFormat('en-US', { ...options, timeZone });
        } catch {
            return new Intl.DateTimeFormat('en-US', options);
        }
    }

    /**
     * a moment as `YYYY-MM-DD HH:mm:ss`
     */
    function format(date: Date): string {
        const parts = Object.fromEntries(formatter.formatToParts(date).map((part) => [part.type, part.value]));
        return `${parts.year}-${parts.month}-${parts.day} ${parts.hour}:${parts.minute}:${parts.second}`;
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
