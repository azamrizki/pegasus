---
name: ui-components
description: "Rules for the hand-written Svelte 5 port of shadcn/ui (new-york-v4 style) under resources/frontend/components/ui/, its CSS under resources/assets/css/components/ui/, and its demos under resources/frontend/components/demo/ and resources/frontend/pages/demo/. Use when adding, changing, or reviewing any ui component, demo, icon, or the /components showcase. Triggers: shadcn, ui component, button, dialog, popover, sheet, select, table, chart, icon, demo, /components."
---

# UI components (shadcn/ui new-york-v4 → Svelte 5, no UI library)

The look must be **1:1 with shadcn/ui new-york-v4**. Everything is written by hand: no shadcn-svelte, no bits-ui, no Radix port, no headless library. Allowed runtime dependencies: `tw-animate-css` (animations) and, for charts, `d3-scale` + `d3-shape` (the math recharts itself is built on). Nothing else without the owner's approval: react-day-picker, embla, input-otp, react-resizable-panels, @tanstack/table, cmdk, base-ui and the like are re-implemented by hand.

Also follow the `svelte-style`, `js-style` and `inertia-style` skills (Svelte 5 runes, folder/comment/import style, SSR). Where it conflicts with this skill, this skill wins for files under `components/ui/` and `css/components/ui/`.

Deliberate deviations from shadcn are written in the file header as a `Rexus:` line (`Rexus: tight spacing on purpose — padding 16px (shadcn: 24px).` in `card.css`, `accordion.css`, ...). Keep them; add a new deviation only when the owner asks, documented the same way.

## Reference material

- **Sources (React):** `https://ui.shadcn.com/r/styles/new-york-v4/<name>.json` (component, example or block; the files' code is in `files[].content`, dependencies in `dependencies` / `registryDependencies`). These are the truth for class strings, DOM structure, `data-slot` names and defaults.
- **Behaviour:** the component is built on a Radix primitive (`radix-ui`). Reproduce Radix's DOM attributes (`data-state`, `data-orientation`, `data-disabled`, `data-side`, `aria-*`, roles) and its keyboard interactions. Radix docs: `https://www.radix-ui.com/primitives/docs/components/<name>` (keyboard tables); WAI-ARIA APG patterns where Radix follows them.
- **Visual reference:** `https://ui.shadcn.com/view/new-york-v4/<example-id>` renders the React example (or block) alone.
- **Chat set** (attachment, bubble, marker, message, message-scroller): the components are in new-york-v4, but their examples exist only in the docs, written for another style: `apps/v4/examples/radix/<id>.tsx` in github.com/shadcn-ui/ui. There is no `/view/new-york-v4/<id>` page for them: check them against the class strings and DOM of the sources. The headless `@shadcn/react` scroller that `message-scroller` wraps is `packages/react/src/message-scroller/` in the same repository.

## File layout

```
resources/frontend/components/ui/<name>/      one folder per shadcn component (kebab-case, same as shadcn)
├── <Part>.svelte                             one file per exported part: Card.svelte, CardHeader.svelte, ...
└── index.ts                                  barrel: export { default as CardHeader } from './CardHeader.svelte';
resources/assets/css/components/ui/<name>.css one CSS file per component, imported in resources/assets/css/app.css
resources/frontend/components/demo/<name>/<PascalExampleId>.svelte   button-demo → button/ButtonDemo.svelte
resources/frontend/pages/demo/<block-id>/Page.svelte                 a block's page.tsx (sidebar-07 → pages/demo/sidebar-07/Page.svelte),
                                              with its other files next to it in PascalCase (AppSidebar.svelte, NavMain.svelte, data.ts)
resources/frontend/components/core/           shared internals (Portal, chart, menu, message-scroller)
resources/frontend/components/core/composables/  behaviour (runes) shared by ui components (usePopper, usePresence, ...)
resources/frontend/composables/               app composables used by pages (useTable, useI18n, useCan, ...)
```

- Demos and blocks are picked up automatically by `resources/frontend/components/demo/registry.ts` (`import.meta.glob`; blocks load lazily), so the showcase finds them without any registration. The showcase is the `/components` route (`resources/frontend/pages/components/Index.svelte` → `components/demo/Showcase.svelte`); `/components?example=<id>` renders one example alone.
- Static files a source references by absolute path (`/avatars/shadcn.jpg`, `/placeholder.svg`) are served from `public/` with the same path.
- Types shared by a component's parts or its consumers (variants, sizes, states) live in `<name>/types.ts` and are re-exported from `index.ts`. Never `export type` from a `<script module>` block: the type-aware linter (`vp lint`) cannot read `.svelte` module exports.
- Part names mirror the shadcn exports (`CardHeader`, `AccordionTrigger`, `ToggleGroupItem`). Import from the barrel: `import { Card, CardHeader } from '@/frontend/components/ui/card';`.

## Markup rules

- Every element that has `data-slot="…"` in shadcn keeps **the same `data-slot`** and the same element type (div/span/button/nav/ol/…), so shadcn's cross-component selectors (`has-data-[slot=card-action]`, `*:data-[slot=alert-description]`, `in-data-[slot=button-group]`) keep working.
- The styling hook is one class per part: `ui-<data-slot>` (`ui-card`, `ui-card-header`, `ui-accordion-trigger`). Put it first in the class array, then the consumer's class: `class={['ui-card-header', className]}`.
- Variants and sizes are data attributes, exactly like shadcn new-york-v4 sets them: `data-variant={variant}`, `data-size={size}`. CSS selects them with `&[data-variant='outline']`.
- Behaviour state goes in Radix's attributes (`data-state="open|closed|checked|unchecked|active|inactive|on|off"`, `data-orientation`, `data-disabled=""` when disabled), because the class strings target them.
- Tailwind group/peer markers (`group`, `group/switch`, `peer`, `@container/card-header` when it is a container *name* on the element) are **markup**, not CSS: put them in the class array next to `ui-*`, since `@apply group` is not allowed.
- Icons: `import { Icon } from '@/frontend/components/ui/icon';` then `<Icon name="chevron-down" />` (lucide kebab-case names; Tabler ones as `tabler:<name>`, Tabler's filled set as `tabler:<name>-filled`). It renders the same `<svg class="lucide lucide-…">` as lucide-react, so `[&_svg:not([class*='size-'])]:size-4` still works. All icons used by the new-york-v4 sources, examples and blocks and by the chat-set examples are already in `resources/frontend/components/ui/icon/icons.ts`. If one is missing, add it with `node scripts/icons.mjs <Name>...` (it rewrites `icons.ts`; when agents work in parallel, report the missing icon instead of running it). Names follow the latest lucide release; the artwork is lucide 0.474.0, the version ui.shadcn.com pins. Menu entries in `ModuleSeeder` use the same names (`tabler:users`).

## Component API rules

- Props: shadcn/Radix prop names and defaults (`variant`, `size`, `orientation`, `disabled`, `defaultValue`, `type="single|multiple"`, `collapsible`, …). React-only names translate: `className` → `class`, `htmlFor` → `for`, `onCheckedChange` / `onValueChange` / `onOpenChange` stay as callback props.
- Always accept and spread `...rest` (typed with `svelte/elements` attributes) onto the root element, accept `class`, and expose `ref = $bindable(null)`.
- Content is the `children` snippet.
- Controlled + uncontrolled state: a `$bindable` prop (`value`, `checked`, `open`, `pressed`) whose initial value comes from `defaultValue` / `defaultChecked` / `defaultOpen` / `defaultPressed` when the caller doesn't bind it, plus the `on…Change` callback fired on every user change.
- Parts talk to their root through a typed context created with `createContext` from `svelte` (one `context.ts` per component folder when it has parts), never through module-level state.
- **asChild**: Radix's `asChild` becomes an optional `child` snippet that receives the props the part would have put on its own element: `child?: Snippet<[{ props: Record<string, unknown> }]>`. When given, render `{@render child({ props })}` instead of the default element. For a plain link, `Button` takes `href` and renders `<a>`.
- Ids: `$props.id()` for generated ids (aria-controls, aria-labelledby).

## SSR safety

Pages are server-rendered (`pnpm run build:ssr`), and `onDestroy` and teardown functions also run on the server. In teardown code:

- Never touch `window`, `document` or `requestAnimationFrame` / `cancelAnimationFrame`. Put browser-only cleanup in the cleanup returned by `onMount` / `$effect` / an attachment, which never runs on the server (`TooltipTrigger.svelte`).
- Clear timers with the global `clearTimeout(timer)` / `clearInterval(timer)`, never `window.clearTimeout` (`Tooltip.svelte`, `tooltip/provider.ts`).
- Guard anything that reads the browser at setup time with `typeof window !== 'undefined'`. The full rules are in the `inertia-style` skill ("SSR").

## Overlay primitives

Overlays are built from shared, hand-written equivalents of Radix's internals. Use them; do not re-implement them inside a component. `ui/popover/` (non-modal, positioned) and `ui/dialog/` (modal) are the reference implementations: copy their structure.

| Need | Use | Radix equivalent |
| --- | --- | --- |
| Render at the end of `<body>` | `components/core/Portal.svelte` (`<Portal>…</Portal>`, keeps contexts) | Portal |
| Exit animations | `usePresence(() => forceMount \|\| open)`, `{#if presence.isPresent}`, `{@attach presence.attach}` (`components/core/composables/usePresence.svelte.ts`) | Presence |
| Escape / outside click / outside focus | `{@attach dismissableLayer(() => ({ onDismiss, onEscapeKeyDown, onPointerDownOutside, onFocusOutside, onInteractOutside, disableOutsidePointerEvents, branches }))}` (`components/core/composables/useDismissableLayer.svelte.ts`) | DismissableLayer |
| Focus trap, auto focus, focus return | `{@attach focusScope(() => ({ trapped, loop, onMountAutoFocus, onUnmountAutoFocus }))}` + `onMount(() => useFocusGuards())`; helpers `focus()`, `getTabbables()` (`components/core/composables/useFocusScope.svelte.ts`) | FocusScope, FocusGuards |
| Modal side effects | `lockScroll()` and `hideOthers([node])` (`components/core/composables/useScrollLock.ts`), both return their undo | react-remove-scroll, aria-hidden |
| Positioning next to an anchor | `usePopper()` → `Popper` (`components/core/composables/usePopper.svelte.ts`) | Popper (floating-ui) |

Positioned content (popover, tooltip, hover-card, menus, select popper mode) renders exactly like Radix:

```svelte
<Portal>
    <div data-radix-popper-content-wrapper="" style={popper.wrapperStyle} {@attach popper.floating(() => ({ side, sideOffset, align, alignOffset, avoidCollisions, collisionPadding, sticky, hideWhenDetached }))}>
        <div data-slot="…-content" data-state=… data-side={popper.placedSide} data-align={popper.placedAlign}
             style="--radix-<name>-content-transform-origin: var(--radix-popper-transform-origin); …; {popper.isPositioned ? '' : 'animation: none;'}" …>
```

- The root creates the `Popper` and shares it in its context. The trigger registers itself with `popper.anchor` (attachment); a virtual point anchor (context menu) goes in `popper.virtualAnchor = { getBoundingClientRect: () => new DOMRect(x, y, 0, 0) }`.
- Copy the component's own CSS variable aliases from Radix's source (`--radix-tooltip-content-transform-origin`, `--radix-select-trigger-width`, …): the shadcn class strings use them.
- Arrows: `{@attach popper.arrow}` on the arrow wrapper `<span style={popper.arrowStyle}>` holding Radix's `<svg width="10" height="5" viewBox="0 0 30 10" preserveAspectRatio="none"><polygon points="0,0 30,0 15,10" /></svg>` (the shadcn class goes on the svg).
- A trigger with a `child` snippet must still register its element: put an attachment in the props it hands to the child, `[createAttachmentKey()]: track` (see `PopoverTrigger.svelte`); `Button` spreads it onto its element.
- Attach `dismissableLayer` **before** `focusScope` on the same element (Radix's effect order): the focus scope's mount auto-focus must find the new layer already registered, or a parent non-modal layer sees "focus outside" and closes.
- Create a trigger's attachment key once (`const trackKey = createAttachmentKey();` outside `$derived`), so the attachment isn't torn down and re-run on every state change.
- Every overlay depends on the shared primitives: fix a bug or add a missing option in the primitive itself, not in a local copy, and check every overlay that uses it.

## CSS rules

```css
/**
 * Card — shadcn/ui new-york-v4.
 */
@layer components {
    .ui-card {
        @apply flex flex-col gap-6 rounded-xl border bg-card py-6 text-card-foreground shadow-sm;
    }

    .ui-card-header {
        @apply grid auto-rows-min grid-rows-[auto_auto] items-start gap-2 px-6 has-data-[slot=card-action]:grid-cols-[1fr_auto] [.border-b]:pb-6;
    }
}
```

- Everything lives inside `@layer components`, so a consumer's utility class (`class="rounded-full"`) overrides the component exactly like shadcn's `cn()` / tailwind-merge does. A new component CSS file gets its `@import` in `resources/assets/css/app.css` next to the others.
- **Copy shadcn's class strings verbatim** into `@apply` (including `ring-[3px]`, `h-[calc(...)]`, `text-[0.8rem]` and similar). Fidelity beats the "no brackets" rule of `tailwind-style` for ported components.
- The base class string goes on `.ui-<slot>`. Each variant and size gets its own nested rule (`&[data-variant='ghost'] { … }`, `&[data-size='sm'] { … }`) so the more specific selector wins where shadcn relied on tailwind-merge (for example `gap-2` in the base and `gap-1` in a size).
- When shadcn computes classes in JS (conditional `cn(...)` branches), express the branch as a data attribute or a modifier in CSS. Do not put long utility strings in the template.
- Do not write `<style>` blocks.
- Do not add `cursor-pointer` to a component: `resources/assets/css/base.css` gives every clickable element (buttons, ARIA widgets, selects, labels of checkbox/radio/switch) the pointer cursor in `@layer base`. Keep shadcn's own `cursor-*` classes (`cursor-not-allowed`, `cursor-default`) as they are; they win over the base rule.

## Demos

- Port **every** new-york-v4 example of a new component (the `registry:example` items whose name starts with `<name>-`), one Svelte file each, keeping the example's markup and utility classes as-is (demos are allowed inline utilities: they mirror shadcn's example code 1:1).
- Example code that uses `next/link` uses `<a href>`. Data that React keeps in `useState` becomes `$state`.
- An example that depends on a component that doesn't exist yet in `resources/frontend/components/ui/` is **skipped**: list it in your report with the missing component.
- Form examples built on react-hook-form / tanstack-form / formisch / zod (`form-*`) are out of scope.

## Verification

Required before you report done.

1. `pnpm run types:check` and `pnpm run check` (vp lint + format; `pnpm run check:fix` fixes what it can): zero errors and zero warnings. Run them from the project root.
2. Open `/components?example=<example-id>` next to `https://ui.shadcn.com/view/new-york-v4/<example-id>` in light and dark and check they look and behave the same, overlays open as well as closed, blocks at a narrow and a wide viewport.
3. For a component with timers, overlays or teardown code, check the SSR build: `pnpm run build:ssr`, then render a page using it with SSR on.
4. When several agents work in the same checkout, do **not** run `pnpm run build` / `pnpm run build:ssr` (they share `public/build` and `bootstrap/ssr`). Do not commit unless asked.
