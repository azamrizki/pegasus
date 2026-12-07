/**
 * define types
 */

/** a choice of the parent and group selects */
export interface ModuleOption {
    id: number;
    label: string;
}

/** the values the module form opens with */
export interface ModuleValues {
    parent_id: number | null;
    module_groups_id: number | null;
    name: string;
    label: string;
    icon: string | null;
    url: string | null;
    route_name: string | null;
    permission: string[];
    external: boolean;
    active: boolean;
}

/** the choices of the module form, sent by the controller */
export interface ModuleFormOptions {
    groupOptions: ModuleOption[];
    parentOptions: ModuleOption[];
    permissionOptions: string[];
}

/** the group or parent an entry of the Modules table sits in */
export interface ModulePlacement {
    id: number;
    label: string;
}

/** one row of the Modules table */
export interface ModuleRow {
    id: number;
    name: string;
    label: string;
    icon: string | null;
    url: string | null;
    order: number;
    active: boolean;
    group: ModulePlacement | null;
    parent: ModulePlacement | null;
    deleted_at: string | null;
}
