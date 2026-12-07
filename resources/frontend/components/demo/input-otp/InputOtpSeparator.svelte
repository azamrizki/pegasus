<script lang="ts">
    /**
     * define import
     */
    import { InputOTP, InputOTPGroup, InputOTPSeparator, InputOTPSlot } from '@/frontend/components/ui/input-otp';
</script>

<InputOTP maxLength={6}>
    <InputOTPGroup>
        <InputOTPSlot index={0} />
        <InputOTPSlot index={1} />
    </InputOTPGroup>
    <InputOTPSeparator />
    <InputOTPGroup>
        <InputOTPSlot index={2} />
        <InputOTPSlot index={3} />
    </InputOTPGroup>
    <InputOTPSeparator />
    <InputOTPGroup>
        <InputOTPSlot index={4} />
        <InputOTPSlot index={5} />
    </InputOTPGroup>
</InputOTP>
