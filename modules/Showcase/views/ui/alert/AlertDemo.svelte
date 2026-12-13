<script lang="ts">
    /**
     * define import
     */
    import { Alert, AlertDescription, AlertTitle } from '@/frontend/components/ui/alert';
    import { Icon } from '@/frontend/components/ui/icon';
</script>

<div class="grid w-full max-w-xl items-start gap-4">
    <Alert>
        <Icon name="circle-check" />
        <AlertTitle>Success! Your changes have been saved</AlertTitle>
        <AlertDescription>This is an alert with icon, title and description.</AlertDescription>
    </Alert>
    <Alert>
        <Icon name="popcorn" />
        <AlertTitle>This Alert has a title and an icon. No description.</AlertTitle>
    </Alert>
    <Alert variant="destructive">
        <Icon name="circle-exclamation-point" />
        <AlertTitle>Unable to process your payment.</AlertTitle>
        <AlertDescription>
            <p>Please verify your billing information and try again.</p>
            <ul class="list-inside list-disc text-sm">
                <li>Check your card details</li>
                <li>Ensure sufficient funds</li>
                <li>Verify billing address</li>
            </ul>
        </AlertDescription>
    </Alert>
</div>
