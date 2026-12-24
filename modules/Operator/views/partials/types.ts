/**
 * define import
 */
import type { ModuleOption, PermissionItem } from '@/frontend/components/form';

/**
 * define types
 */

/** a role the actor may assign */
export interface RoleOption {
    id: number;
    name: string;
}

/** what OperatorService::formOptions() sends to the create and edit pages */
export interface OperatorFormOptions {
    roles: RoleOption[];
    permissions: PermissionItem[];
    modules: ModuleOption[];
}

/** the edit form's values, from OperatorService::editable() */
export interface EditableOperator {
    id: number;
    username: string;
    fullname: string | null;
    email: string | null;
    phone: string | null;
    active: boolean;
    blocked: boolean;
    blocked_reason: string | null;
    login_attempt: number;
    role: string | null;
    permissions: string[];
}

/** one row of the operator table (`/operator/table`); dates are shown verbatim */
export interface OperatorRow {
    id: number;
    username: string;
    fullname: string | null;
    email: string | null;
    active: boolean;
    blocked: boolean;
    can_update: boolean;
    can_delete: boolean;
    /** whether the signed-in operator may sign in as this one (superadmin only, from OperatorService::table()) */
    impersonable: boolean;
    roles: RoleOption[];
    created_at: string | null;
    deleted_at: string | null;
}
