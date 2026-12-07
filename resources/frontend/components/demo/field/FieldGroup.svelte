<script lang="ts">
    /**
     * define import
     */
    import { Checkbox } from '@/frontend/components/ui/checkbox';
    import { Field, FieldDescription, FieldGroup, FieldLabel, FieldSeparator, FieldSet } from '@/frontend/components/ui/field';
</script>

<div class="w-full max-w-md">
    <FieldGroup>
        <FieldSet>
            <FieldLabel>Responses</FieldLabel>
            <FieldDescription>Get notified when ChatGPT responds to requests that take time, like research or image generation.</FieldDescription>
            <FieldGroup data-slot="checkbox-group">
                <Field orientation="horizontal">
                    <Checkbox id="push" defaultChecked disabled />
                    <FieldLabel for="push" class="font-normal">Push notifications</FieldLabel>
                </Field>
            </FieldGroup>
        </FieldSet>
        <FieldSeparator />
        <FieldSet>
            <FieldLabel>Tasks</FieldLabel>
            <FieldDescription>
                Get notified when tasks you&apos;ve created have updates.
                <!-- svelte-ignore a11y_invalid_attribute -->
                <a href="#">Manage tasks</a>
            </FieldDescription>
            <FieldGroup data-slot="checkbox-group">
                <Field orientation="horizontal">
                    <Checkbox id="push-tasks" />
                    <FieldLabel for="push-tasks" class="font-normal">Push notifications</FieldLabel>
                </Field>
                <Field orientation="horizontal">
                    <Checkbox id="email-tasks" />
                    <FieldLabel for="email-tasks" class="font-normal">Email notifications</FieldLabel>
                </Field>
            </FieldGroup>
        </FieldSet>
    </FieldGroup>
</div>
