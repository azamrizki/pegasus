/**
 * define import
 */
import type { IconName } from '@/frontend/components/ui/icon';

import { icons } from '@/frontend/lib/ui/icon/icons';
import { isTablerName } from '@/frontend/lib/ui/icon/tabler.svelte';

/**
 * a name that comes from data (menu rows, page headers, the icon picker) as an Icon name, or the fallback when it is
 * neither in icons.ts nor a Tabler icon. A Tabler name outside icons.ts passes as IconName on purpose: Icon fetches
 * the full Tabler set for it, while names written in code stay checked against icons.ts.
 */
export function toIconName(name: string | null | undefined, fallback: IconName = 'tabler:point'): IconName {
    return name && (name in icons || isTablerName(name)) ? (name as IconName) : fallback;
}
