<script lang="ts">
    /**
     * define import
     */
    import { Field, FieldDescription, FieldGroup, FieldLabel, FieldSet } from '@/frontend/components/ui/field';
    import { Input } from '@/frontend/components/ui/input';
</script>

<div class="w-full max-w-md">
    <FieldSet>
        <FieldGroup>
            <Field>
                <FieldLabel for="username">Username</FieldLabel>
                <Input id="username" type="text" placeholder="Max Leiter" />
                <FieldDescription>Choose a unique username for your account.</FieldDescription>
            </Field>
            <Field>
                <FieldLabel for="password">Password</FieldLabel>
                <FieldDescription>Must be at least 8 characters long.</FieldDescription>
                <Input id="password" type="password" placeholder="••••••••" />
            </Field>
        </FieldGroup>
    </FieldSet>
</div>
