<!--
@component
AuthLayout — the frame of every guest screen (sign in, sign up, two-factor, passcode, lock), after shadcn's login and
signup blocks. The look comes from `config/ui.php` (`auth.layout`, `auth.image_side`, shared as `ui.auth`), or the
`variant` / `imageSide` props for one screen:

- `image` (default): a card with the picture beside the form (login-04);
- `split`: form and picture each fill half the page, brand at the top (login-02);
- `card`: a centred card (login-01); `muted`: the same on a muted page under the brand (login-03);
- `simple`: the bare form on the page, logo above the heading (login-05).

It shows the title, the subtitle and a server `flash.error` above the content. `logo` replaces the brand mark (the
`layers` icon), `footer` replaces the terms line below (`footer={null}` drops it).

```svelte
<AuthLayout title={t('auth.heading')} subtitle={t('auth.subheading')}>
    <AppForm {form} layout="stack" class="login-fields">...</AppForm>
</AuthLayout>
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { AuthLayoutVariant } from '@/frontend/types';
    import type { Snippet } from 'svelte';

    import { page } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import { PageTitle } from '@/frontend/components/page';
    import { Alert, AlertDescription } from '@/frontend/components/ui/alert';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Props {
        title: string;
        subtitle?: string;
        variant?: AuthLayoutVariant;
        imageSide?: 'left' | 'right';
        /** the brand mark in place of the default icon */
        logo?: Snippet;
        /** the line below the form in place of the terms note; null for none */
        footer?: Snippet | null;
        /** set the browser tab title from `title`; off where the layout is only a preview (Showcase) */
        pageTitle?: boolean;
        children: Snippet;
    }

    /**
     * define props
     */
    let { title, subtitle, variant, imageSide, logo, footer, pageTitle = true, children }: Props = $props();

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
    const layout = $derived(variant ?? page.props.ui.auth.layout);
    const side = $derived(imageSide ?? page.props.ui.auth.image_side);
    const carded = $derived(layout === 'card' || layout === 'muted');
</script>

{#snippet mark()}
    <span class="login-logo">
        {#if logo}
            {@render logo()}
        {:else}
            <Icon name="layers" />
        {/if}
    </span>
{/snippet}

{#snippet brand()}
    <div class="login-brand">
        {@render mark()}
        {appName}
    </div>
{/snippet}

{#snippet picture()}
    <div class="login-picture">
        <div class="login-pane">
            {@render brand()}
            <p class="login-pane-tagline">{t('auth.tagline')}</p>
        </div>
    </div>
{/snippet}

{#snippet heading()}
    <div class="login-heading">
        {#if layout !== 'split'}
            <div class="login-heading-logo">{@render mark()}</div>
        {/if}
        <h1 class="login-title">{title}</h1>
        {#if subtitle}
            <p class="login-subtitle">{subtitle}</p>
        {/if}
    </div>
{/snippet}

{#snippet body()}
    {#if flashError}
        <Alert variant="destructive">
            <Icon name="tabler:alert-circle-filled" />
            <AlertDescription>{flashError}</AlertDescription>
        </Alert>
    {/if}
    {@render children()}
{/snippet}

{#snippet bottom()}
    {#if footer}
        <div class="login-footer">{@render footer()}</div>
    {:else if footer !== null}
        <p class="login-footer">{t('auth.agree', { terms: t('auth.terms'), privacy: t('auth.privacy') })}</p>
    {/if}
{/snippet}

{#if pageTitle}<PageTitle {title} />{/if}

<div class="login" data-variant={layout} data-image-side={side}>
    {#if layout === 'split'}
        <div class="login-split-main">
            {@render brand()}
            <div class="login-split-body">
                <div class="login-form">
                    {@render heading()}
                    {@render body()}
                </div>
            </div>
            {@render bottom()}
        </div>
        {@render picture()}
    {:else if layout === 'image'}
        <div class="login-wrap">
            <Card class="login-card">
                <CardContent class="login-card-content">
                    {@render picture()}
                    <div class="login-form">
                        {@render heading()}
                        {@render body()}
                    </div>
                </CardContent>
            </Card>
            {@render bottom()}
        </div>
    {:else if carded}
        <div class="login-wrap">
            {#if layout === 'muted'}
                {@render brand()}
            {/if}
            <Card class="login-card">
                <CardHeader class="login-card-header">
                    <CardTitle class="login-card-title">{title}</CardTitle>
                    {#if subtitle}
                        <CardDescription>{subtitle}</CardDescription>
                    {/if}
                </CardHeader>
                <CardContent class="login-form">
                    {@render body()}
                </CardContent>
            </Card>
            {@render bottom()}
        </div>
    {:else}
        <div class="login-wrap">
            <div class="login-form">
                {@render heading()}
                {@render body()}
            </div>
            {@render bottom()}
        </div>
    {/if}
</div>
