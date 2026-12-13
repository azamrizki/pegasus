/**
 * One module group of `/api/modules.json` (a sidebar section).
 */
export type ModuleGroupRow = {
    id: number;
    alias: string;
    label: string;
    order: number;
    active: boolean;
};

/**
 * One module of `/api/modules.json`: a top-level menu entry (`module_groups_id`) or a child (`parent_id`).
 * `icon` is an Icon name such as `tabler:users`; `permission` lists abilities, any of which shows the entry.
 */
export type ModuleRow = {
    id: number;
    parent_id: number | null;
    module_groups_id: number | null;
    permission: string[] | null;
    name: string;
    alias: string;
    label: string;
    icon: string | null;
    url: string | null;
    route_name: string | null;
    badge: boolean;
    badge_source: string | null;
    active: boolean;
    external: boolean;
    order: number;
};

export type ModulesPayload = {
    module_groups: ModuleGroupRow[];
    modules: ModuleRow[];
};

/**
 * A sidebar entry after the permission filter: a link, or a parent with visible children.
 */
export type MenuItem = {
    id: number;
    label: string;
    icon: string | null;
    href: string | null;
    external: boolean;
    children: MenuItem[];
};

export type MenuGroup = {
    alias: string;
    label: string;
    items: MenuItem[];
};

/**
 * The `pageHeader` prop module controllers pass: the menu label (and icon) of the current page, and the line under
 * it when the controller gives one (else the page header derives it from the page's action).
 */
export type PageHeader = {
    label: string;
    icon: string | null;
    description?: string;
};
