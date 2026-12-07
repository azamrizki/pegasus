/**
 * define types
 */

/** one grantable permission; `value` is its name following `resource.action` (`operator.read`) */
export interface PermissionItem {
    value: string;
    label?: string;
}

/** one sidebar row (RbacService::menuRows()): a leaf carries its permission prefix, a container carries none */
export interface ModuleOption {
    label: string;
    slug: string | null;
    depth: number;
}

/** the two layouts of the matrix: sidebar order, or one row per permission resource */
export type PermissionMatrixMode = 'module' | 'permission';
