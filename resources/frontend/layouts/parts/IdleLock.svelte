<!--
@component
IdleLock — locks the screen after the idle minutes the operator chose (preference `lock_after`), and sends every
other tab to the lock screen when one of them locks. Does nothing without a PIN or with auto lock off. Activity
is shared through localStorage, so working in one tab keeps the others unlocked. Renders nothing.
-->
<script lang="ts">
    /**
     * define import
     */
    import { page, router } from '@inertiajs/svelte';
    import { onMount } from 'svelte';

    import PinController from '@/frontend/wayfinder/actions/Modules/Auth/Http/Controllers/PinController';
    import { ACTIVITY_KEY, LOCKED_KEY, lockScreen } from '@/frontend/utils/lock';

    /**
     * define variable
     *
     * Activity is written at most every few seconds; the idle check runs on an interval rather than one long
     * timer, so a laptop waking from sleep locks on the next tick.
     */
    const WRITE_EVERY_MS = 5_000;
    const CHECK_EVERY_MS = 15_000;
    let lastWrite = 0;
    let locking = false;

    const lockAfterMs = $derived(page.props.auth.pin ? Number(page.props.userPreferences.lock_after ?? 0) * 60_000 : 0);

    onMount(() => {
        markActivity(true);
        const timer = setInterval(checkIdle, CHECK_EVERY_MS);
        return () => clearInterval(timer);
    });

    /**
     * remember the latest activity for every tab
     */
    function markActivity(force = false) {
        const now = Date.now();
        if (!force && now - lastWrite < WRITE_EVERY_MS) return;
        lastWrite = now;
        try {
            localStorage.setItem(ACTIVITY_KEY, String(now));
        } catch {
            /** storage unavailable: this tab tracks its own activity in `lastWrite` */
        }
    }

    /**
     * lock once the newest activity of any tab is older than the chosen delay
     */
    function checkIdle() {
        if (lockAfterMs <= 0 || locking) return;
        let last = lastWrite;
        try {
            last = Math.max(last, Number(localStorage.getItem(ACTIVITY_KEY) ?? 0));
        } catch {
            /** storage unavailable: fall back to this tab's own activity */
        }
        if (Date.now() - last < lockAfterMs) return;
        locking = true;
        lockScreen(page.url);
    }

    /**
     * another tab locked the screen: follow it
     */
    function onStorage(event: StorageEvent) {
        if (event.key !== LOCKED_KEY || !page.props.auth.pin || locking) return;
        locking = true;
        router.visit(PinController.show.url());
    }
</script>

<svelte:window onpointerdown={() => markActivity()} onkeydown={() => markActivity()} onwheel={() => markActivity()} ontouchstart={() => markActivity()} onstorage={onStorage} />
