<script lang="ts">
    /**
     * define import
     */
    import { Field, FieldContent, FieldDescription, FieldGroup, FieldLabel, FieldSet, FieldTitle } from '@/frontend/components/ui/field';
    import { RadioGroup, RadioGroupItem } from '@/frontend/components/ui/radio-group';
</script>

<div class="w-full max-w-md">
    <FieldGroup>
        <FieldSet>
            <FieldLabel for="compute-environment-p8w">Compute Environment</FieldLabel>
            <FieldDescription>Select the compute environment for your cluster.</FieldDescription>
            <RadioGroup defaultValue="kubernetes">
                <FieldLabel for="kubernetes-r2h">
                    <Field orientation="horizontal">
                        <FieldContent>
                            <FieldTitle>Kubernetes</FieldTitle>
                            <FieldDescription>Run GPU workloads on a K8s configured cluster.</FieldDescription>
                        </FieldContent>
                        <RadioGroupItem value="kubernetes" id="kubernetes-r2h" />
                    </Field>
                </FieldLabel>
                <FieldLabel for="vm-z4k">
                    <Field orientation="horizontal">
                        <FieldContent>
                            <FieldTitle>Virtual Machine</FieldTitle>
                            <FieldDescription>Access a VM configured cluster to run GPU workloads.</FieldDescription>
                        </FieldContent>
                        <RadioGroupItem value="vm" id="vm-z4k" />
                    </Field>
                </FieldLabel>
            </RadioGroup>
        </FieldSet>
    </FieldGroup>
</div>
