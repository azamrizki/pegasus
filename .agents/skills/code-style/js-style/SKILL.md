---
name: js-style
description: "TypeScript/JS code style of this project. Use whenever you create, edit or review a .ts/.js module (composables, stores, utils, types, app.ts) or the <script> block of a Svelte component: file and symbol names, import ordering, /** */ comments and sections, formatting by hand where vp fmt does not reach. Triggers: typescript, ts, js, composable, store, util, import order, comment, section, vp fmt."
---

# TypeScript / JS code style

Rules for `.ts`/`.js` modules (composables, stores, utils, types, `app.ts`, `modules/*/views/**/*.ts`) and
for the `<script>` blocks of `.svelte` files. Component rules are in the `svelte-style` skill, Inertia wiring
in the `inertia-style` skill.

## Files and names

- File names are camelCase: `useTable.svelte.ts`, `echo.ts`, `confirm.svelte.ts`. A file that uses runes
  must be named `*.svelte.ts`; import it without the `.ts`: `'@/frontend/composables/useTable.svelte'`.
- Composables are `useX` functions in `resources/frontend/composables/`, each with a docblock that says
  what it does and shows a short ` ```ts ` example (see `useCan.ts`, `useI18n.ts`).
- Shared state is a class with `$state` fields in `stores/<name>.svelte.ts`, handed out through
  `createContext` (`[getConfirmContext, setConfirmContext]`), never a module-level singleton.
- `utils/` holds pure helpers without component state (`cn`, `toIconName`, `xsrfHeaders`).
- Shared app types go in `resources/frontend/types/app/<area>.ts`, re-exported from `types/index.ts`
  (`import type { Operator } from '@/frontend/types'`). Component types go in
  `resources/frontend/types/components/<path>.ts`, mirroring `components/` (`types/components/ui/button.ts`,
  `types/components/form/index.ts`), and the component's barrel re-exports them. Types used by one module's
  pages go in `modules/<Module>/views/partials/types.ts`; types used by one file stay in it. Never
  `export type` from a `<script module>` block (the type-aware linter cannot read it).
- `resources/frontend/components/` holds only `.svelte` files and `index.ts` barrels. A component's logic
  (contexts, `$state` classes, composables, helpers, data such as the icon list) lives under the same path in
  `resources/frontend/lib/` (`lib/ui/tooltip/provider.ts`, `lib/form/core/useField.svelte.ts`). Guarded by
  `tests/Unit/Architecture/FrontendStructureTest.php`.
- Identifiers: camelCase for variables and functions, PascalCase for types, interfaces, classes and
  components, UPPER_SNAKE_CASE for module constants (`MAX_FAILED_ATTEMPTS`). Private class members use
  `#name` (`#resolve`, `#settle()`); methods handed out as callbacks are arrow-function fields
  (`open = (options: ConfirmOptions): Promise<boolean> => { ... }`).
- Mark promises you do not await with `void`: `void table.reload();`, `void createInertiaApp({ ... })`.

## Imports

- Import through the `@` alias (it points at `resources/`): `@/frontend/...`, `@/assets/...`. Relative
  imports only inside one feature folder (`./partials/OperatorFields.svelte`, `./types`).
- `verbatimModuleSyntax` is on: type-only imports must be `import type { ... }`.
- No column alignment: one space before `from`.

### Import ordering

Three groups, in this order, separated by one blank line:

1. `import type { ... }`: type-only imports.
2. Named imports of code: vendor packages, composables, stores, utils, core building blocks
   (`{ page, router } from '@inertiajs/svelte'`, `{ onMount } from 'svelte'`, `{ useI18n } from '@/frontend/composables/useI18n'`).
3. Components and Wayfinder controllers: every default import (`.svelte` files, Wayfinder controllers),
   plus the component barrels of `components/ui/<name>`.

Inside each group: vendor packages first, then `@/` paths, then relative paths, each sorted alphabetically
by path.

```ts
import type { RowKey, TableColumn } from '@/frontend/composables/useTable.svelte';
import type { OperatorRow as Row } from './partials/types';

import { page, router } from '@inertiajs/svelte';
import { useCan } from '@/frontend/composables/useCan';
import { useConfirm } from '@/frontend/composables/useConfirm';
import { useI18n } from '@/frontend/composables/useI18n';
import { useTable } from '@/frontend/composables/useTable.svelte';

import OperatorController from '@/frontend/wayfinder/actions/Modules/Operator/Http/Controllers/OperatorController';
import DataTable from '@/frontend/components/table/DataTable.svelte';
import { Badge } from '@/frontend/components/ui/badge';
import { Button } from '@/frontend/components/ui/button';
import OperatorFields from './partials/OperatorFields.svelte';
```

## Comments

- English, always the `/** ... */` block form. Never `//`.
- Every function gets its own `/** ... */` saying what it does or why, usually one line, starting in lower
  case (`/** bring an archived row back */`). Do not restate what a well-named identifier says.
- Type members that are not self-explanatory get a one-line `/** ... */` above them.
- A comment must stay true: fix it in the same change as the code.

### Sections

Group declarations in a `<script>` block or a `.ts` module under section headers, in this order, skipping
the ones that do not apply:

| Header | Holds |
|---|---|
| `define layout` | only in `<script module>` of a page: the layout import and `export const layout` |
| `define import` | all imports |
| `define types` | types and interfaces |
| `define props` | the `$props()` destructure, callback props included |
| `define initialization` | composable calls (`useI18n`, `useCan`, `useConfirm`, `useTable`, `useForm`), `setLayoutProps` |
| `define injection` | context reads and writes (`setConfirmContext(confirm)`) |
| `define variable` | `$state`, `$derived`, plain constants and module-level `let` |
| `define effect` | `$effect` calls, when one is unavoidable |
| `define expose` | functions a component exports to its parent |
| `define export` | re-exports and exported context pairs in `.ts` files (barrels, `createContext`) |

Functions come after the sections, each with its own docblock. Write headers in the multi-line form; a
header may carry a paragraph explaining a non-obvious choice:

```ts
/**
 * define variable
 *
 * The signed-in operator's own row can be neither selected for a bulk action nor deleted.
 */
const currentId = $derived(page.props.auth?.user?.id ?? null);
```

Large internal files (the chart port in `components/core/chart/`) use extra `define <topic>` headers for
their own areas; keep the standard ones above for everything else.

## Formatting

`vp fmt` (the `fmt` block in `vite.config.ts`) formats TS, JS and CSS: 4 spaces, single quotes,
semicolons, print width 120. `pnpm run check` fails on unformatted files; `pnpm run check:fix` or
`pnpm exec vp fmt <files>` fixes them. `vp lint` runs type-aware with warnings denied (the `lint` block).

`vp fmt` does not touch `.svelte` or `.md` files. In a `.svelte` `<script>` write the same style by hand:
4-space indentation (markup too), single quotes, semicolons, trailing commas in multi-line literals, no
column alignment of object keys:

```ts
const table = useTable<Row>({
    url: OperatorController.index.url(),
    sortColumn: 'created_at',
    sortDir: 'desc',
});
```

## Verification

Every command must finish with zero errors and zero warnings.

```sh
pnpm run types:check   # svelte-check, includes .ts modules
pnpm run check         # vp check: lint (type-aware) + format check
pnpm run check:fix     # the same, fixing what it can
```
