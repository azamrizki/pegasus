<script lang="ts">
    /**
     * define import
     */
    import type { HTMLAttributes } from 'svelte/elements';

    import { getInputOTPContext } from '@/frontend/lib/form/controls/input-otp/context';

    /**
     * define types
     */
    interface Props extends Omit<HTMLAttributes<HTMLDivElement>, 'children'> {
        index: number;
        ref?: HTMLDivElement | null;
    }

    /**
     * define props
     */
    let { index, ref = $bindable(null), class: className, ...rest }: Props = $props();

    /**
     * define injection
     */
    const otp = getInputOTPContext();

    /**
     * define variable
     */
    const slot = $derived(otp.slots[index]);
</script>

<div bind:this={ref} data-slot="input-otp-slot" data-active={slot ? String(slot.isActive) : undefined} class={['ui-input-otp-slot', className]} {...rest}>
    {slot?.char}{#if slot?.hasFakeCaret}<div class="ui-input-otp-caret"><div class="ui-input-otp-caret-line"></div></div>{/if}
</div>
