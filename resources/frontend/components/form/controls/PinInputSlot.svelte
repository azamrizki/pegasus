<!--
@component
PinInputSlot — one box of PinInput: the InputOTP slot look, with a dot instead of the digit.
-->
<script lang="ts">
    /**
     * define import
     */
    import { getInputOTPContext } from '@/frontend/components/form/controls/input-otp/context';

    /**
     * define types
     */
    interface Props {
        index: number;
    }

    /**
     * define props
     */
    let { index }: Props = $props();

    /**
     * define injection
     */
    const otp = getInputOTPContext();

    /**
     * define variable
     */
    const slot = $derived(otp.slots[index]);
</script>

<div data-slot="input-otp-slot" data-active={slot ? String(slot.isActive) : undefined} class="ui-input-otp-slot">
    {#if slot?.char}<span class="pin-input-dot"></span>{/if}{#if slot?.hasFakeCaret}<div class="ui-input-otp-caret"><div class="ui-input-otp-caret-line"></div></div>{/if}
</div>
