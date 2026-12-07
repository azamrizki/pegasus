<script lang="ts">
    /**
     * define import
     */
    import { Icon } from '@/frontend/components/ui/icon';
    import { InputGroup, InputGroupAddon, InputGroupInput } from '@/frontend/components/ui/input-group';
</script>

<div class="grid w-full max-w-sm gap-6">
    <InputGroup>
        <InputGroupInput placeholder="Search..." />
        <InputGroupAddon>
            <Icon name="search" />
        </InputGroupAddon>
    </InputGroup>
    <InputGroup>
        <InputGroupInput type="email" placeholder="Enter your email" />
        <InputGroupAddon>
            <Icon name="mail" />
        </InputGroupAddon>
    </InputGroup>
    <InputGroup>
        <InputGroupInput placeholder="Card number" />
        <InputGroupAddon>
            <Icon name="credit-card" />
        </InputGroupAddon>
        <InputGroupAddon align="inline-end">
            <Icon name="check" />
        </InputGroupAddon>
    </InputGroup>
    <InputGroup>
        <InputGroupInput placeholder="Card number" />
        <InputGroupAddon align="inline-end">
            <Icon name="star" />
            <Icon name="info" />
        </InputGroupAddon>
    </InputGroup>
</div>
