<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    import { page } from '@inertiajs/svelte';
    import { Alert, AlertDescription } from '@/frontend/components/ui/alert';
    import { Card, CardContent } from '@/frontend/components/ui/card';
    import { FieldDescription } from '@/frontend/components/ui/field';
    import { Icon } from '@/frontend/components/ui/icon';
    import { useI18n } from '@/frontend/composables/useI18n';

    /**
     * define types
     */
    interface Props {
        title: string;
        subtitle: string;
        children: Snippet;
    }

    /**
     * define props
     */
    let { title, subtitle, children }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     *
     * `flash.error` carries why a session was ended server-side (blocked or deactivated operator).
     */
    const appName = $derived(page.props.name);
    const flashError = $derived(page.props.flash.error);
</script>

<svelte:head>
    <title>{title}</title>
</svelte:head>

<div class="login">
    <div class="login-wrap">
        <Card class="login-card">
            <CardContent class="login-card-content">
                <div class="login-picture">
                    <div class="login-pane">
                        <div class="login-pane-brand">
                            <div class="login-pane-logo">
                                <Icon name="layers" class="size-4" />
                            </div>
                            {appName}
                        </div>
                        <p class="login-pane-tagline">{t('auth.tagline')}</p>
                    </div>
                </div>

                <div class="login-form">
                    <div class="login-heading">
                        <div class="login-mobile-logo">
                            <Icon name="layers" class="size-5" />
                        </div>
                        <h1 class="login-title">{title}</h1>
                        <p class="login-subtitle">{subtitle}</p>
                    </div>

                    {#if flashError}
                        <Alert variant="destructive">
                            <Icon name="tabler:alert-circle-filled" />
                            <AlertDescription>{flashError}</AlertDescription>
                        </Alert>
                    {/if}

                    {@render children()}
                </div>
            </CardContent>
        </Card>
        <FieldDescription class="login-terms">
            {t('auth.agree', { terms: t('auth.terms'), privacy: t('auth.privacy') })}
        </FieldDescription>
    </div>
</div>
