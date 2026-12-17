<!--
@component
AuthLayout — the frame of every guest screen (sign in, sign up, two-factor, passcode, lock), after shadcn's login and
signup blocks. The look comes from `config/ui.php` (`auth.layout`, `auth.image_side`, shared as `ui.auth`), or the
`variant` / `imageSide` props for one screen:

- `showcase` (default): the form beside the picture, which carries glass panes with the tagline, a dashboard preview
  and the main features (the picture hides below lg);
- `image`: a card with the picture beside the form (login-04);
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
        <div class="login-pane login-glass">
            {@render brand()}
            <p class="login-pane-tagline">{t('auth.tagline')}</p>
        </div>
    </div>
{/snippet}

{#snippet showcase()}
    <div class="login-showcase">
        <div class="login-glass login-showcase-intro">
            <span class="login-showcase-stack"><Icon name="tabler:bolt" />{t('auth.showcase.stack')}</span>
            <h2 class="login-showcase-title">{t('auth.tagline')}</h2>
            <p class="login-showcase-text">{t('auth.description')}</p>
        </div>
        <div class="login-glass login-showcase-preview" role="img" aria-label={t('auth.showcase.preview')}>
            <div class="login-showcase-dots" aria-hidden="true"><i></i><i></i><i></i></div>
            <div class="login-showcase-stats" aria-hidden="true">
                <div class="login-showcase-stat">{t('auth.showcase.operators')}<b>1,284</b><em>+12.4%</em></div>
                <div class="login-showcase-stat">{t('auth.showcase.activeToday')}<b>342</b><em>+3.1%</em></div>
                <div class="login-showcase-stat">{t('auth.showcase.sessions')}<b>98%</b><em>{t('auth.showcase.healthy')}</em></div>
            </div>
            <div class="login-showcase-chart" aria-hidden="true">
                <svg viewBox="0 0 400 140" preserveAspectRatio="none">
                    <defs>
                        <linearGradient id="login-showcase-fill" x1="0" x2="0" y1="0" y2="1">
                            <stop offset="0" stop-color="currentColor" stop-opacity="0.4" />
                            <stop offset="1" stop-color="currentColor" stop-opacity="0" />
                        </linearGradient>
                    </defs>
                    <path d="M0 110 C40 100 60 70 100 76 S160 104 200 70 S270 30 300 44 S360 24 400 14 V140 H0Z" fill="url(#login-showcase-fill)" />
                    <path d="M0 110 C40 100 60 70 100 76 S160 104 200 70 S270 30 300 44 S360 24 400 14" fill="none" stroke="currentColor" stroke-width="2.2" vector-effect="non-scaling-stroke" />
                </svg>
            </div>
        </div>
        <ul class="login-showcase-features">
            <li class="login-glass"><Icon name="tabler:shield-check" />{t('auth.showcase.security')}</li>
            <li class="login-glass"><Icon name="tabler:bell" />{t('auth.showcase.realtime')}</li>
            <li class="login-glass"><Icon name="tabler:history" />{t('auth.showcase.audit')}</li>
        </ul>
    </div>
{/snippet}

{#snippet heading()}
    <div class="login-heading">
        {#if layout !== 'split' && layout !== 'showcase'}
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
    {#if layout === 'showcase'}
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
        {@render showcase()}
    {:else if layout === 'split'}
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
