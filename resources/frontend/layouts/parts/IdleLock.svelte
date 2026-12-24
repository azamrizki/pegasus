<!--
@component
IdleLock — locks the screen after the idle minutes the operator chose (preference `lock_after`), and covers every
other tab with the lock overlay when one of them locks (and uncovers them when one unlocks). Does nothing without a PIN, while a superadmin is signed in as the operator, or with auto lock off. Activity
is shared through localStorage, so working in one tab keeps the others unlocked. Renders nothing.
-->
<script lang="ts">
    /**
     * define import
     */
    import { page } from '@inertiajs/svelte';
    import { onMount } from 'svelte';

    import { screenLock } from '@/frontend/stores/lock.svelte';
    import { ACTIVITY_KEY, canLock, LOCKED_KEY, lockScreen, UNLOCKED_KEY } from '@/frontend/utils/lock';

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

    const lockAfterMs = $derived(canLock() ? Number(page.props.userPreferences.lock_after ?? 0) * 60_000 : 0);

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
        if (lockAfterMs <= 0 || locking || screenLock.locked) return;
        let last = lastWrite;
        try {
            last = Math.max(last, Number(localStorage.getItem(ACTIVITY_KEY) ?? 0));
        } catch {
            /** storage unavailable: fall back to this tab's own activity */
        }
        if (Date.now() - last < lockAfterMs) return;
        locking = true;
        void lockScreen(page.url).finally(() => (locking = false));
    }

    /**
     * another tab locked the screen: cover this page too; another tab unlocked it: uncover it
     */
    function onStorage(event: StorageEvent) {
        if (event.key === LOCKED_KEY && canLock()) screenLock.locked = true;
        if (event.key === UNLOCKED_KEY) {
            screenLock.locked = false;
            markActivity(true);
        }
    }
</script>

<svelte:window onpointerdown={() => markActivity()} onkeydown={() => markActivity()} onwheel={() => markActivity()} ontouchstart={() => markActivity()} onstorage={onStorage} />
