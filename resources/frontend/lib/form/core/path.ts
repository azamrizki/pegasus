/**
 * Dot paths over form data, in the shape Laravel uses for nested fields and their errors: `address.city`,
 * `items.0.name`. Numeric segments index arrays.
 */

/**
 * define export
 */

/**
 * join a parent prefix and a field name: `joinName('items.0', 'name')` → `items.0.name`; an empty name is the prefix
 * itself, so a list of plain values binds each row with `name=""`
 */
export function joinName(prefix: string | undefined, name: string): string {
    if (!prefix) return name;
    return name ? `${prefix}.${name}` : prefix;
}

/**
 * the value at a dot path, or undefined when a segment is missing
 */
export function getPath(source: unknown, path: string): unknown {
    let current: unknown = source;
    for (const segment of path.split('.')) {
        if (current === null || typeof current !== 'object') return undefined;
        current = (current as Record<string, unknown>)[segment];
    }
    return current;
}

/**
 * write the value at a dot path, creating the objects or arrays on the way (an array when the next segment is numeric)
 */
export function setPath(target: Record<string, unknown>, path: string, value: unknown): void {
    const segments = path.split('.');
    let current: Record<string, unknown> = target;
    segments.slice(0, -1).forEach((segment, index) => {
        const next = current[segment];
        if (next === null || typeof next !== 'object') {
            current[segment] = /^\d+$/.test(segments[index + 1]) ? [] : {};
        }
        current = current[segment] as Record<string, unknown>;
    });
    current[segments[segments.length - 1]] = value;
}

/**
 * a field name as an HTML id fragment: `items.0.name` → `items-0-name`
 */
export function toIdFragment(name: string): string {
    return name.replace(/[^\w-]+/g, '-');
}
