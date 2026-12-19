/**
 * define import
 */
import type { I18n } from '@/frontend/composables/useI18n';

/** the labels of a role's attributes in its history (Index sheet and Edit tab) */
export function roleHistoryFields(t: I18n['t']): Record<string, string> {
    return {
        name: t('role.fields.name'),
        requires_2fa: t('role.fields.twoFactor'),
        permissions: t('role.fields.permissions'),
    };
}
