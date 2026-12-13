---
name: tailwind-style
description: "CSS and Tailwind v4 style of this project. Use whenever you touch a .css file under resources/assets or a class attribute: where CSS lives, one semantic class per element with @apply in CSS, the Tailwind v4 scale and tokens, variants, group/peer markers, backdrop-filter. Triggers: css, tailwind, class, @apply, style, theme, dark mode, variant."
---

# CSS and Tailwind v4

Rules for `resources/assets/css/**` and for `class` attributes. Files under
`resources/assets/css/components/ui/` and `components/form/controls/` follow the `ui-components` skill, which wins there (verbatim shadcn
class strings in `@layer components`, brackets included). Component markup rules are in
the `svelte-style` skill.

## Where CSS lives

```
resources/assets/css/
├── app.css            Tailwind entry: @import order, @source, @custom-variant dark, @theme; imports every file below
├── tokens.css         shadcn design tokens (oklch) for :root and .dark
├── base.css           @layer base: border/outline colours, body, pointer cursor on clickable elements
├── vendors/           vendored verbatim (shadcn.css); never edit, not formatted
├── components/ui/     one file per shadcn component (ui-components skill)
├── components/form/   the form kit (forms skill): base grid (base.css), controls.css, structure.css, one file per
│   │                  element family (choices, pickers, file, editor, group, cards, money, color, dates, matrix, phone, signature, ...)
│   └── controls/      one file per internal input primitive, shadcn port (input, select, checkbox, calendar, field, ...)
├── components/        other app components, one file each: table.css (DataTable), page.css (StatCard, StatGrid),
│                      chart.css (the chart wrappers of components/chart)
├── layouts/           app chrome and app pages: sidebar, header, footer, notification, login (AuthLayout), settings, ...
│   └── crud.css       classes shared by every module's Index/Create/Edit page
└── modules/           one file per module, kebab-case: operator.css, file-manager.css, web-config.css;
                       the Showcase module has showcase.css, showcase-ui.css, showcase-blocks.css
```

- A new file is imported from `app.css` in its group (`/** App components */`, `/** Layouts */`,
  `/** Module pages */`). There is no `tailwind.config.js`; configuration is CSS-first in `app.css`.
- Each file starts with a `/** ... */` comment saying what it styles and where it is used.

## Styling in CSS (PATENT RULE)

**Styling lives in `.css`, not in templates.**

- The baseline look of a component, layout or page is a scoped, nested class in its CSS file, written with
  `@apply`. The template uses one semantic class per element.
- Inline utilities in markup only for a one-off, instance-specific tweak (a single `col-span-12`, a per-use
  `mt-2`). Two elements sharing a utility set means it belongs in a class.
- No `<style>` blocks in components.
- A module's CSS nests everything under one page class named after the module (`.operator-page`,
  `.web-config-page`); class names inside carry the same prefix. Markup rendered outside the page element
  (dialogs, sheets, portals) gets its own top-level class with the module prefix.
- CRUD pages reuse `crud.css` (`crud-page`, `crud-card`) and add module classes only for what differs:
  `<div class="crud-page operator-page">`. Field widths and the button row come from the form kit (`columns`,
  `FormActions`; the `forms` skill), not from CSS classes.
- Variants and states are data or ARIA attributes selected in CSS, not classes computed in JS.

```css
/**
 * operator module pages (modules/Operator/views). Nested under one page class, @apply only.
 */
.operator-page {
    .operator-roles {
        @apply flex flex-wrap gap-1;
    }

    .operator-status {
        &[data-status='active'] {
            @apply border-emerald-500/30 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400;
        }

        &[data-status='archived'] {
            @apply border-destructive/30 bg-destructive/10 text-destructive;
        }
    }
}
```

```svelte
<div class="operator-page">
    <div class="operator-roles">...</div>
    <Badge variant="outline" class="operator-status" data-status={value}>{t(`common.${value}`)}</Badge>
</div>
```

## Tailwind rules

- **Theme colours, not raw ones.** Use the token utilities (`bg-background`, `text-muted-foreground`,
  `border-border`, `bg-primary`, `text-destructive`, `bg-sidebar`) so light and dark follow `tokens.css`.
  Palette colours (`emerald-500/10`) only for semantic accents such as status badges, always with their
  `dark:` counterpart. Dark mode is the `.dark` class on `<html>` (`@custom-variant dark` in `app.css`).
- **Scale values, not brackets.** The spacing unit is 0.25rem (4px), so px ÷ 4 is the scale number:
  `w-[356px]` → `w-89`, `max-h-[300px]` → `max-h-75`, `bottom-[-1.5rem]` → `-bottom-6`. Brackets only for
  off-scale values (`backdrop-blur-[6px]`), `calc()`, viewport units, grid templates
  (`grid-cols-[auto_1fr]`), `transition-[width]`, multi-layer `shadow-[...]`.
- **Font sizes are named tokens**, never `text-[11px]`. Use `text-xs` and up; for a smaller size add a
  token to a `@theme` block in `app.css` (`--text-2xs: 0.6875rem;`) and use `text-2xs`.
- **Utilities, not raw declarations.** Inside a CSS file write `@apply`, not `background:`, `box-shadow:`,
  `animation:`, `border-radius:` when a utility exists. A missing value becomes a `@theme` token so it turns
  into a utility (`--animate-pulse-slow: ...` → `@apply animate-pulse-slow;`). Gradients are
  `bg-linear-*` (`bg-linear-135 from-violet-500 to-cyan-400`). Raw declarations only where no utility can
  express it: `@keyframes` bodies, `@font-face`, image `url(...)` backgrounds, `scrollbar-*`,
  vendor-only properties, `content: ''`, `font-synthesis-*`.
- **Never hand-write `backdrop-filter`.** The build keeps only the `-webkit-` form of a hand-written pair, so
  Firefox loses the effect. Use `@apply backdrop-blur-* backdrop-saturate-*`. After a build the prefixed
  and unprefixed counts must match:

  ```sh
  grep -o -- '-webkit-backdrop-filter:var(--tw-backdrop-blur' public/build/assets/app-*.css | wc -l
  grep -oP '(?<!-webkit-)backdrop-filter:var\(--tw-backdrop-blur' public/build/assets/app-*.css | wc -l
  ```
- **Native variants over arbitrary selectors**: `hover:`, `first:`, `has-[...]:`, `aria-*:`, `data-*:`,
  `group-*`, `peer-*`, `*:` before `[&...]:`. Example: `[&:has([role=checkbox])]:pr-0` →
  `has-[[role=checkbox]]:pr-0`. Inside nested CSS a plain nested selector (`svg { @apply size-5; }`) is
  fine.
- **`group` / `peer` markers go in markup.** Tailwind 4 cannot `@apply group` (or `peer`, or a named
  `group/sidebar`): put the marker in the `class` attribute next to the semantic class
  (`<Collapsible class="group/collapsible">`) and keep the `group-*:` utilities in CSS.
- v4 names: `shrink-*`, `grow-*`, `bg-black/50` (not `flex-shrink-*`, `flex-grow-*`, `bg-opacity-*`);
  `gap-*` for spacing between siblings.
- No `cursor-pointer` on clickable elements: `base.css` gives them the pointer cursor.

## Verification

Every command must finish with zero errors and zero warnings.

```sh
pnpm run check   # vp check covers .css formatting
pnpm run build   # Tailwind compiles every @apply; an unknown utility fails the build
```
