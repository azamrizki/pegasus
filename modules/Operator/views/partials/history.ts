/**
 * define import
 */
import type { I18n } from '@/frontend/composables/useI18n';

/** the labels of an operator's attributes in its history (Index sheet and Edit tab) */
export function operatorHistoryFields(t: I18n['t']): Record<string, string> {
    return {
        username: t('operator.columns.username'),
        fullname: t('operator.columns.fullname'),
        email: t('operator.columns.email'),
        phone: t('operator.fields.phone'),
        active: t('operator.columns.status'),
        blocked: t('operator.fields.blocked'),
        blocked_reason: t('operator.fields.blockedReason'),
        roles: t('operator.columns.role'),
        permissions: t('operator.fields.permissions'),
    };
}
