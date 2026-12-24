<!--
@component
Sparkline — a tiny area chart without axes, labels or tooltip: a line over a soft gradient, stretched to the box it is
given. The values are scaled between their own lowest and highest, so a slow rise still shows. It draws in
`currentColor`; set the color (and the size) from the parent, as StatCard does with its `spark` prop.

```svelte
<Sparkline values={[3, 5, 4, 8, 6, 9]} class="signups-sparkline" />
```
-->
<script lang="ts">
    /**
     * define types
     */
    interface Props {
        /** oldest first; fewer than two values draw a flat line */
        values: number[];
        class?: string;
    }

    /**
     * define props
     */
    let { values, class: className }: Props = $props();

    /**
     * define variable
     *
     * The path is drawn on a fixed 300 × 56 box and stretched (preserveAspectRatio none); the stroke keeps its width
     * through vector-effect. The gradient id is unique per instance, so cards side by side never share one.
     */
    const WIDTH = 300;
    const HEIGHT = 56;
    const PAD = 6;
    const id = $props.id();

    const line = $derived.by(() => {
        const points = values.length > 1 ? values : [values[0] ?? 0, values[0] ?? 0];
        const min = Math.min(...points);
        const span = Math.max(...points) - min || 1;
        const flat = Math.max(...points) === min;
        return points
            .map((value, index) => {
                const x = (index * WIDTH) / (points.length - 1);
                const y = flat ? HEIGHT - PAD : HEIGHT - PAD - ((value - min) / span) * (HEIGHT - PAD * 2);
                return `${index ? 'L' : 'M'}${x.toFixed(1)} ${y.toFixed(1)}`;
            })
            .join(' ');
    });
</script>

<svg class={['sparkline', className]} viewBox="0 0 {WIDTH} {HEIGHT}" preserveAspectRatio="none" aria-hidden="true">
    <defs>
        <linearGradient id="sparkline-{id}" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="currentColor" stop-opacity="0.22" />
            <stop offset="1" stop-color="currentColor" stop-opacity="0.02" />
        </linearGradient>
    </defs>
    <path d="{line} L{WIDTH} {HEIGHT} L0 {HEIGHT} Z" fill="url(#sparkline-{id})" />
    <path d={line} fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
</svg>
