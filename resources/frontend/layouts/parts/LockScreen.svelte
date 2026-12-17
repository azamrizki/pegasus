<!--
@component
LockScreen — the lock screen as a frosted glass layer over the app: a large clock with the date, and a glass card with
the operator's avatar, name and a 6-digit PIN that unlocks by itself once complete (a JSON call to the unlock route).

AppLayout mounts it over the open page while `screenLock.locked` (stores/lock.svelte.ts): the page stays as it was and
shows again once the PIN is right. `standalone` is the lock screen page (/auth/lock, after a reload or a new tab while
locked): it draws a blurred outline of the dashboard behind the glass, then goes on to the page the server
remembered. A wrong PIN shakes the card and shows the attempts left; the last wrong one signs the operator out.
-->
<script lang="ts">
    /**
     * define import
     */
    import { page, router } from '@inertiajs/svelte';
    import { onMount } from 'svelte';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { focusScope } from '@/frontend/lib/core/composables/useFocusScope.svelte';
    import { hideOthers, lockScroll } from '@/frontend/lib/core/composables/useScrollLock';
    import { screenLock } from '@/frontend/stores/lock.svelte';
    import { xsrfHeaders } from '@/frontend/utils/echo';
    import { tell, UNLOCKED_KEY } from '@/frontend/utils/lock';

    import AuthController from '@/frontend/wayfinder/actions/Modules/Auth/Http/Controllers/AuthController';
    import PinController from '@/frontend/wayfinder/actions/Modules/Auth/Http/Controllers/PinController';
    import { ButtonElement, FieldScope, PinElement } from '@/frontend/components/form';
    import { Portal } from '@/frontend/components/core';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Props {
        /** the lock screen page: draw the dashboard outline behind and go on to the remembered page after */
        standalone?: boolean;
    }

    /**
     * define props
     */
    let { standalone = false }: Props = $props();

    /**
     * define initialization
     */
    const i18n = useI18n();
    const { t } = i18n;

    /**
     * define variable
     *
     * The clock starts in the browser only, so the server render leaves it empty.
     */
    const values = $state({ pin: '' });
    let errors = $state<Record<string, string | undefined>>({});
    let busy = $state(false);
    let shake = $state(false);
    let now = $state<Date | null>(null);
    const user = $derived(page.props.auth.user ?? null);
    const name = $derived(user?.fullname || user?.username || '');
    const initials = $derived(
        name
            .split(/\s+/)
            .map((word) => word[0] ?? '')
            .join('')
            .slice(0, 2)
            .toUpperCase() || '?',
    );
    const time = $derived(now ? `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}` : '');
    const date = $derived(now ? new Intl.DateTimeFormat(i18n.locale, { dateStyle: 'full' }).format(now) : '');

    /**
     * tick the clock on the second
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

    /**
     * send the PIN: a right one uncovers the page (or goes on), a wrong one shakes the card, the last one signs out
     */
    async function unlock(pin: string) {
        if (busy) return;
        busy = true;
        errors = {};
        try {
            const response = await fetch(PinController.unlock.url(), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', ...xsrfHeaders() },
                body: JSON.stringify({ pin }),
            });
            const body = (await response.json().catch(() => null)) as { message?: string; redirect?: string; errors?: Record<string, string[]> } | null;

            if (response.ok) {
                tell(UNLOCKED_KEY);
                if (standalone) router.visit(body?.redirect ?? '/');
                else screenLock.locked = false;
                return;
            }
            if (response.status === 401 && body?.redirect) {
                window.location.assign(body.redirect);
                return;
            }
            errors = { pin: body?.errors?.pin?.[0] ?? body?.message ?? t('auth.pin.error') };
            shake = true;
        } catch {
            errors = { pin: t('auth.pin.error') };
        } finally {
            busy = false;
            values.pin = '';
        }
    }

    /**
     * sign out from the lock screen
     */
    function signOut() {
        router.post(AuthController.logout.url());
    }

    /**
     * cover the rest of the page: no scrolling behind and everything else hidden from assistive technology
     */
    function modal(node: HTMLElement) {
        const release = lockScroll();
        const reveal = hideOthers([node]);
        return () => {
            reveal();
            release();
        };
    }
</script>

<Portal>
    <div class="lock-screen" data-standalone={standalone ? '' : undefined} role="dialog" aria-modal="true" aria-labelledby="lock-screen-name" {@attach modal}>
        {#if standalone}
            <div class="lock-screen-outline" aria-hidden="true">
                <div class="lock-screen-outline-side">
                    {#each { length: 9 }, index (index)}
                        <span></span>
                    {/each}
                </div>
                <div class="lock-screen-outline-main">
                    <div class="lock-screen-outline-head"></div>
                    <div class="lock-screen-outline-stats">
                        {#each { length: 4 }, index (index)}
                            <span></span>
                        {/each}
                    </div>
                    <div class="lock-screen-outline-chart"></div>
                    <div class="lock-screen-outline-rows"></div>
                </div>
            </div>
        {/if}
        <div class="lock-screen-glass">
            <div class="lock-screen-clock" aria-hidden={now ? undefined : true}>
                <time class="lock-screen-time" datetime={now?.toISOString()}>{time}</time>
                <span class="lock-screen-date">{date}</span>
            </div>
            <div class="lock-screen-card" data-shake={shake ? '' : undefined} onanimationend={() => (shake = false)} {@attach focusScope(() => ({ trapped: true, loop: true }))}>
                <div class="lock-screen-avatar">
                    {initials}
                    <span class="lock-screen-avatar-badge"><Icon name="tabler:lock" /></span>
                </div>
                <h2 id="lock-screen-name" class="lock-screen-name">{name}</h2>
                <p class="lock-screen-hint">{t('auth.lock.locked')}</p>
                <FieldScope value={values} {errors} layout="stack" processing={busy}>
                    <PinElement name="pin" label={t('auth.lock.label')} class="lock-screen-pin" onComplete={(pin) => void unlock(pin)} />
                </FieldScope>
                {#if busy}
                    <p class="lock-screen-status"><span class="lock-screen-spinner"></span>{t('auth.lock.unlocking')}</p>
                {:else if !errors.pin}
                    <p class="lock-screen-status">{t('auth.lock.typeHint')}</p>
                {/if}
                <div class="lock-screen-footer">
                    <span>{t('auth.lock.notYou')}</span>
                    <ButtonElement variant="link" size="sm" icon="tabler:logout" label={t('common.logout')} onclick={signOut} />
                </div>
            </div>
        </div>
    </div>
</Portal>
