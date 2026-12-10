/**
 * Columns — a port of Vueform's `columns` option (services/columns of @vueform/vueform): how many of the 12 grid
 * columns an element takes (`container`), and inside it the label (`label`) and the control (`wrapper`, out of the
 * space the label leaves). Breakpoints are Vueform's / Tailwind's viewport ones: `default`, `sm` 40rem, `md` 48rem,
 * `lg` 64rem, `xl` 80rem, `2xl` 96rem.
 *
 * Accepted forms, as in Vueform:
 *   6                                             container 6
 *   { container: 6, label: 3, wrapper: 8 }        per part
 *   { container: { default: 12, md: 6 } }         a part per breakpoint
 *   { default: 12, md: 6 }                        container per breakpoint
 *   { default: { container: 12 }, md: { container: 6, label: 4 } }
 * plus `'auto'` (or `container: 'auto'`): the system columns (Helios' columnState), the default of the compact
 * elements. Layers merge like Vueform's getCols(): { container: 12, label: 12, wrapper: 12 } < AppForm `columns` <
 * element `columns`, per breakpoint and part.
 */

/**
 * define types
 */
export const COLUMN_BREAKPOINTS = ['default', 'sm', 'md', 'lg', 'xl', '2xl'] as const;

export type ColumnBreakpoint = (typeof COLUMN_BREAKPOINTS)[number];
export type ColumnPart = 'container' | 'label' | 'wrapper';

/** a size for each breakpoint: `{ default: 12, md: 6 }` */
export type ColumnSizes = Partial<Record<ColumnBreakpoint, number>>;

/** the parts at one breakpoint */
export type ColumnParts = Partial<Record<ColumnPart, number>>;

/** `{ container: 6, label: { default: 12, md: 3 } }` */
export interface ColumnsByPart {
    container?: number | 'auto' | ColumnSizes;
    label?: number | ColumnSizes;
    wrapper?: number | ColumnSizes;
}

/** `{ default: 12, md: { container: 6, label: 4 } }` */
export type ColumnsByBreakpoint = Partial<Record<ColumnBreakpoint, number | ColumnParts>>;

/** the `columns` prop of an element or of AppForm */
export type ElementColumns = number | 'auto' | ColumnsByPart | ColumnsByBreakpoint;

/** columns serialized per breakpoint; `auto` = the container follows the system columns */
interface SerializedColumns {
    cols: Partial<Record<ColumnBreakpoint, ColumnParts>>;
    auto: boolean;
}

/** what an element renders: tokens for `data-col` and the CSS variables they read */
export interface ColumnsLayout {
    /** `auto`, `c`, `c-md`, `grid`, `l`, `l-md`, `w`, ... (see base.css) */
    tokens: string;
    style: string;
}

/**
 * define constants
 */
const PARTS: ColumnPart[] = ['container', 'label', 'wrapper'];

/**
 * a size kept inside 1-12
 */
function clamp(size: number): number {
    return Math.min(12, Math.max(1, Math.round(size)));
}

/**
 * the variable / token suffix of a breakpoint: `` for default, `-md` for md
 */
function suffix(breakpoint: ColumnBreakpoint): string {
    return breakpoint === 'default' ? '' : `-${breakpoint}`;
}

/**
 * serialize any accepted form to sizes per breakpoint and part (Vueform's Columns.serialize)
 */
export function serializeColumns(columns: ElementColumns | undefined): SerializedColumns {
    const result: SerializedColumns = { cols: {}, auto: false };
    if (columns === undefined) return result;
    const put = (breakpoint: ColumnBreakpoint, part: ColumnPart, size: number) => {
        result.cols[breakpoint] = { ...result.cols[breakpoint], [part]: size };
    };

    if (columns === 'auto') {
        result.auto = true;
        return result;
    }
    if (typeof columns === 'number') {
        put('default', 'container', columns);
        return result;
    }

    // like Vueform, the first key decides between the per-part and the per-breakpoint form
    const first = Object.keys(columns)[0];
    if ((PARTS as string[]).includes(first)) {
        for (const [part, size] of Object.entries(columns as ColumnsByPart) as [
            ColumnPart,
            ColumnsByPart[ColumnPart],
        ][]) {
            if (size === 'auto') result.auto = true;
            else if (typeof size === 'number') put('default', part, size);
            else if (size)
                for (const [breakpoint, value] of Object.entries(size))
                    put(breakpoint as ColumnBreakpoint, part, value);
        }
        return result;
    }

    for (const [breakpoint, size] of Object.entries(columns as ColumnsByBreakpoint)) {
        if (typeof size === 'number') put(breakpoint as ColumnBreakpoint, 'container', size);
        else if (size)
            result.cols[breakpoint as ColumnBreakpoint] = { ...result.cols[breakpoint as ColumnBreakpoint], ...size };
    }
    return result;
}

/**
 * Merge the layers (Vueform's getCols): the defaults, then each layer per breakpoint and part. The container starts
 * on the system columns when `auto`; a layer that sizes the container (at any breakpoint) switches them off, a layer
 * with `'auto'` switches them back on and drops the container sizes below it.
 */
export function resolveColumns(layers: (ElementColumns | undefined)[], auto: boolean): SerializedColumns {
    const cols: SerializedColumns['cols'] = { default: { container: 12, label: 12, wrapper: 12 } };
    let isAuto = auto;

    for (const layer of layers) {
        const serialized = serializeColumns(layer);
        const sizesContainer = Object.values(serialized.cols).some((parts) => parts?.container !== undefined);
        if (serialized.auto) {
            isAuto = true;
            for (const breakpoint of COLUMN_BREAKPOINTS) {
                if (cols[breakpoint]) delete cols[breakpoint].container;
            }
            cols.default = { ...cols.default, container: 12 };
        } else if (sizesContainer) {
            isAuto = false;
        }
        for (const [breakpoint, parts] of Object.entries(serialized.cols) as [ColumnBreakpoint, ColumnParts][]) {
            cols[breakpoint] = { ...cols[breakpoint], ...parts };
        }
    }

    return { cols, auto: isAuto };
}

/**
 * The tokens and CSS variables an element renders for its columns. The container sizes go on every element; the
 * label / wrapper ones only when one of them is below 12 somewhere (the field then lays itself out on a grid).
 * Without a label, the label takes no room and the control the whole row (Vueform's innerContainer).
 */
export function columnsLayout(
    layers: (ElementColumns | undefined)[],
    options: { auto: boolean; hasLabel: boolean; inner?: boolean },
): ColumnsLayout {
    const { cols, auto } = resolveColumns(layers, options.auto);
    const tokens: string[] = [];
    const style: string[] = [];

    if (auto) tokens.push('auto');
    for (const breakpoint of COLUMN_BREAKPOINTS) {
        const size = cols[breakpoint]?.container;
        if (auto || size === undefined) continue;
        tokens.push(`c${suffix(breakpoint)}`);
        style.push(`--col-c${suffix(breakpoint)}: ${clamp(size)}`);
    }

    const split =
        options.inner !== false &&
        COLUMN_BREAKPOINTS.some((breakpoint) => {
            const parts = cols[breakpoint];
            return (
                (options.hasLabel && parts?.label !== undefined && parts.label < 12) ||
                (parts?.wrapper !== undefined && parts.wrapper < 12)
            );
        });
    if (split) {
        tokens.push('grid');
        for (const breakpoint of COLUMN_BREAKPOINTS) {
            const parts = cols[breakpoint];
            if (options.hasLabel && parts?.label !== undefined) {
                const label = clamp(parts.label);
                tokens.push(`l${suffix(breakpoint)}`);
                style.push(`--col-l${suffix(breakpoint)}: ${label}`);
                style.push(`--col-i${suffix(breakpoint)}: ${label >= 12 ? 12 : 12 - label}`);
                style.push(`--col-lh${suffix(breakpoint)}: ${label >= 12 ? 'auto' : 'calc(var(--spacing) * 9)'}`);
            }
            if (parts?.wrapper !== undefined) {
                tokens.push(`w${suffix(breakpoint)}`);
                style.push(`--col-w${suffix(breakpoint)}: ${clamp(parts.wrapper)}`);
            }
        }
    }

    return { tokens: tokens.join(' '), style: style.join('; ') };
}
