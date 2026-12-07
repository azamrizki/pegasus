/**
 * define types
 */
export type TreeItem = string | TreeItem[];

export interface Change {
    file: string;
    state: string;
}

interface Data {
    changes: Change[];
    tree: TreeItem[];
}

/**
 * define variable
 *
 * The block's sample data (shadcn's `data` object): a folder is `[name, ...children]`, a file a plain name.
 */
export const data: Data = {
    changes: [
        {
            file: 'README.md',
            state: 'M',
        },
        {
            file: 'api/hello/route.ts',
            state: 'U',
        },
        {
            file: 'app/layout.tsx',
            state: 'M',
        },
    ],
    tree: [
        ['app', ['api', ['hello', ['route.ts']], 'page.tsx', 'layout.tsx', ['blog', ['page.tsx']]]],
        ['components', ['ui', 'button.tsx', 'card.tsx'], 'header.tsx', 'footer.tsx'],
        ['lib', ['util.ts']],
        ['public', 'favicon.ico', 'vercel.svg'],
        '.eslintrc.json',
        '.gitignore',
        'next.config.js',
        'tailwind.config.js',
        'package.json',
        'README.md',
    ],
};

/**
 * the name of a tree item (a folder's first entry), used as its key
 */
export function treeName(item: TreeItem): string {
    return Array.isArray(item) ? treeName(item[0]) : item;
}
