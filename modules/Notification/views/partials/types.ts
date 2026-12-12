/**
 * define import
 */
import type { NotificationTarget } from '@/frontend/types/app/notification';

/**
 * define types
 */

/** the delivery figures of the monitoring panel (NotificationMonitorService::stats()) */
export interface NotificationStats {
    total: number;
    last_24h: number;
    recipients: number;
    global_total: number;
    global_reads: number;
    global_deliveries: number;
    global_pending: number;
    global_read_rate: number;
    global_fully_read: number;
    operator_total: number;
    operator_unread: number;
    operator_read: number;
    by_type: { type: string; count: number }[];
}

/** one row of the notification table */
export interface NotificationRow {
    id: number;
    type: string;
    icon: string;
    title: string;
    description: string | null;
    link: string | null;
    target: NotificationTarget;
    recipient: string | null;
    reads_count: number;
    audience: number;
    created_at: string | null;
}

/** an operator of the detail drawer's reader or pending list */
export interface AudienceMember {
    id: number;
    name: string;
    username: string | null;
    read_at?: string | null;
}

/** `GET /notification/{id}` */
export interface NotificationDetailResponse {
    notification: {
        id: number;
        type: string;
        icon: string;
        title: string;
        description: string | null;
        link: string | null;
        target: NotificationTarget;
        created_at: string | null;
        creator: string | null;
        recipient: string | null;
        audience: number;
        read_count: number;
    };
    readers: AudienceMember[];
    pending: AudienceMember[];
}
