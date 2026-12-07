/**
 * define import
 */
import type { IconName } from '@/frontend/components/ui/icon';

import { icons } from '@/frontend/components/ui/icon/icons';

/**
 * a name that comes from data (menu rows, page headers) as an Icon name, or the fallback when icons.ts lacks it
 */
export function toIconName(name: string | null | undefined, fallback: IconName = 'tabler:point'): IconName {
    return name && name in icons ? (name as IconName) : fallback;
}
