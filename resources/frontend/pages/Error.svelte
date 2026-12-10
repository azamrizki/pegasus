<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import AppHead from '@/frontend/components/app/AppHead.svelte';
    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Props {
        error: {
            status: number;
            message: string;
        };
    }

    /**
     * define props
     */
    let { error }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     *
     * A 404 for an unknown route never passes the web middleware, so the page may come without the shared
     * `translations`: the server's own message (already translated) stands in for the title then. The home
     * button is a plain link: after an error a full page load is the safer way back.
     */
    const described = [400, 401, 403, 404, 405, 419, 429, 500, 502, 503];
    const key = $derived(described.includes(error.status) ? String(error.status) : 'generic');
    const title = $derived(translated(`errors.${key}.title`) ?? error.message);
    const description = $derived(translated(`errors.${key}.description`));
    const retry = $derived(error.status >= 500 || error.status === 429);

    /**
     * a translation, or null when the catalog lacks the key
     */
    function translated(path: string): string | null {
        const text = t(path);
        return text === path ? null : text;
    }

    /**
     * go back to the previous page
     */
    function back() {
        history.back();
    }

    /**
     * load the page again
     */
    function reload() {
        location.reload();
    }
</script>

<AppHead title="{error.status} — {title}" />

<main class="error-page">
    <Card class="error-page-card">
        <CardHeader>
            <span class="error-page-status">{error.status}</span>
            <CardTitle>{title}</CardTitle>
            {#if description}
                <CardDescription>{description}</CardDescription>
            {/if}
        </CardHeader>
        {#if error.message && error.message !== title}
            <CardContent>
                <p class="error-page-message">{error.message}</p>
            </CardContent>
        {/if}
        <CardFooter class="error-page-actions">
            <Button variant="outline" size="sm" onclick={back}>
                <Icon name="arrow-left" />
                {translated('errors.back') ?? 'Back'}
            </Button>
            {#if retry}
                <Button variant="outline" size="sm" onclick={reload}>
                    <Icon name="refresh-cw" />
                    {translated('errors.reload') ?? 'Reload'}
                </Button>
            {/if}
            <Button size="sm" href="/">
                <Icon name="house" />
                {translated('errors.home') ?? 'Home'}
            </Button>
        </CardFooter>
    </Card>
</main>
