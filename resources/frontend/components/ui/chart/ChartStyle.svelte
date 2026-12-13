<script lang="ts">
    /**
     * define import
     */
    import type { ChartConfig } from '@/frontend/types/components/ui/chart';

    /**
     * define types
     */
    interface Props {
        id: string;
        config: ChartConfig;
    }

    /**
     * define props
     */
    let { id, config }: Props = $props();

    /**
     * define variable
     *
     * One rule per theme (light: no prefix, dark: `.dark`), each setting `--color-<key>` on the chart.
     */
    const THEMES = { light: '', dark: '.dark' } as const;

    const css = $derived.by(() => {
        const colorConfig = Object.entries(config).filter(([, item]) => item.theme ?? item.color);
        if (!colorConfig.length) return '';
        return (Object.entries(THEMES) as [keyof typeof THEMES, string][])
            .map(([theme, prefix]) => {
                const lines = colorConfig
                    .map(([key, item]) => {
                        const color = item.theme?.[theme] ?? item.color;
                        return color ? `  --color-${key}: ${color};` : null;
                    })
                    .join('\n');
                return `\n${prefix} [data-chart=${id}] {\n${lines}\n}\n`;
            })
            .join('\n');
    });
</script>

{#if css}
    {@html `<style>${css}</style>`}
{/if}
