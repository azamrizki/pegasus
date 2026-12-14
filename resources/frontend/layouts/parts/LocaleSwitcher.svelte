<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { Button } from '@/frontend/components/ui/button';
    import { DropdownMenu, DropdownMenuContent, DropdownMenuRadioGroup, DropdownMenuRadioItem, DropdownMenuTrigger } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     *
     * Not mounted yet: the endpoint that stores the choice comes later. The caller persists the picked locale
     * (for example `router.patch('/settings/locale', { locale })`); the next response carries the new
     * `locale` and its `translations` once prop.
     */
    interface Props {
        onchange: (locale: string) => void;
    }

    /**
     * define props
     */
    let { onchange }: Props = $props();

    /**
     * define initialization
     */
    const i18n = useI18n();
    const { t } = i18n;

    /**
     * report a different locale to the caller
     */
    function select(value: string) {
        if (value !== i18n.locale) onchange(value);
    }
</script>

<DropdownMenu>
    <DropdownMenuTrigger>
        {#snippet child({ props })}
            <Button {...props} variant="ghost" size="sm" class="locale-switcher" aria-label={t('language.title')}>
                <Icon name="tabler:language" />
                <span class="locale-switcher-code">{i18n.locale}</span>
            </Button>
        {/snippet}
    </DropdownMenuTrigger>
    <DropdownMenuContent align="end">
        <DropdownMenuRadioGroup value={i18n.locale} onValueChange={select}>
            {#each i18n.locales as code (code)}
                <DropdownMenuRadioItem value={code}>{t(`language.${code}`)}</DropdownMenuRadioItem>
            {/each}
        </DropdownMenuRadioGroup>
    </DropdownMenuContent>
</DropdownMenu>
