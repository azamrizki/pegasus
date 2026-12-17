---
name: forms
description: "The form kit under resources/frontend/components/form/ (AppForm + elements + FieldScope + ButtonElement + FormSchema, Vueform-like) on top of Inertia useForm() with Laravel Precognition, plus its backend helpers (direct S3 uploads with PendingUploadRule/UploadService, rich text with RichText/SanitizedHtml). Use when building or changing any form, dialog form, filter or toolbar input, form button, wizard, file upload or rich text field. Triggers: form, useForm, AppForm, element, FieldScope, ButtonElement, FormActions, input, filter, precognition, validation, upload, file, editor, wizard, steps, tabs, repeater, list, schema."
---

# Forms (form kit)

Every form is a `useForm()` store from `@inertiajs/svelte` rendered with `AppForm` and the kit's elements, all imported
from `@/frontend/components/form`. No Inertia `<Form>` component, no hand-written `<input>` / `<select>` /
`<textarea>` in pages or modules. The live reference is the Showcase module: `/showcase/elements` (one or more examples
per element) and `/showcase/forms` (layout, schema, validation); each example is a file under
`modules/Showcase/views/examples/<group>/` shown with its source (backend `ShowcaseController::submit` +
`ElementShowcaseRequest`, `ShowcaseFormController` + `ProfileShowcaseRequest` / `WizardShowcaseRequest`). Each
component's docblock lists its props and value format: read it before using the component. Page structure and the
`crud-*` layout are in the `module-development` skill, Svelte and Inertia style in `svelte-style` / `inertia-style`,
validation messages and attribute names in `i18n`.

## The store

```svelte
<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import BrandController from '@/frontend/wayfinder/actions/Modules/Brand/Http/Controllers/BrandController';
    import { AppForm, SelectElement, SwitchElement, TextElement } from '@/frontend/components/form';

    let { brand, types }: Props = $props();

    // values prefilled from Laravel props; every key the request reads is in the defaults
    const form = useForm(BrandController.update(brand.id), {
        name: brand.name,
        type: brand.type ?? '',
        active: brand.active,
    });
</script>

<AppForm {form} cancelHref={BrandController.index.url()} saveShortcut confirmLeave>
    <TextElement name="name" label={t('brand.fields.name')} required />
    <SelectElement name="type" label={t('brand.fields.type')} options={types} />
    <SwitchElement name="active" label={t('common.status')} text={t('brand.fields.active')} />
</AppForm>
```

- Create the store with the **Wayfinder route** (`XController.store()`, `XController.update(id)`): that makes it a
  Precognition store and `AppForm` submits to it. A store made without a route needs `action={route}` on `AppForm`
  (dialogs whose target changes, like the session revoke dialog).
- **Prefill from Laravel:** the defaults come from page props. `useForm` only sends the keys of its defaults, so put
  every key in them, also nested objects and lists (`address: { street: '', city: '' }`, `contacts: []`); an element
  that adds a missing key makes the form dirty.
- The payload is JSON: switches and checkboxes send `true`/`false` (read them with `$request->boolean()` / the
  `boolean` rule), lists are arrays, an empty select is `''` (the `ConvertEmptyStringsToNull` middleware makes it null).
- Pass the typed store straight in: `<AppForm {form}>` (no cast).

## AppForm

- Props: `form`, `action`, `options` (visit options: `preserveScroll`, `onSuccess`, `onError`, ...), `precognitive`
  (`'blur'` default, `'change'`, `false`), `layout` (`grid` = 12 columns, `stack` = one column), `columns` (default `columns` of every element), `disabled`,
  `saveShortcut` (Ctrl/Cmd+S), `confirmLeave`, `submitLabel`, `submitIcon`, `cancelHref` / `oncancel`, `actions`, `onsubmit`.
- Buttons: by default Save (+ Cancel when `cancelHref`/`oncancel`). `actions` replaces them with a snippet that receives
  the form (`{#snippet actions(form: AnyForm)}`) and renders inside the `FormActions` row, so it holds `ButtonElement`s;
  `actions={null}` renders none (wizards, button-only forms). See "Buttons" below.
- Dialogs: put `AppForm` inside the dialog, footer buttons (`ButtonElement`) in `actions`, close the dialog in
  `options.onSuccess`, and reset/clear the store when the dialog opens.
- Reset after an answer (the old `resetOnSuccess` / `resetOnError`): `options = { onSuccess: () => form.reset(), onError: () => form.reset('password') }`.
- Auto-submit (OTP/PIN complete): call `form.submit(options)` from the element's `onComplete`.

## Precognition (live validation)

- Global `HandlePrecognitiveRequests` middleware; the FormRequest is the only source of rules. Text fields validate on
  blur, choices on change. Side effects (throttling, logging, writes) live in the controller/service, never in the
  FormRequest, so a precognitive request costs nothing.
- Rules in `after()` that check one field must only run when that field is being validated (a precognitive request
  only carries the rules of the fields it validates): guard with `array_key_exists('about', $validator->getRules())`,
  see `ProfileShowcaseRequest::after()` (`modules/Showcase/app/Http/Requests/`).
- A `confirmed` pair is handled by the kit: `password` is not validated live while `password_confirmation` is empty,
  and leaving the confirmation validates `password`.
- Turn it off (`precognitive={false}`) for credentials and codes (login, passcode, OTP, PIN, password-confirm dialogs):
  they are only worth checking on submit, and some routes are rate limited.
- Wizard steps (`FormSteps` / `type: 'steps'`) validate their `fields` (exact rule keys, `*` allowed) before Next.

## Elements

All take `name` (dot path: `address.city`, `contacts.0.email`), `label`, `description`, `info` (tooltip), `columns`,
`horizontal`, `required`, `disabled`, `showIf(values)`, `class`. Errors show under the field from `form.errors[name]`
(or its first nested `name.*` error). A field without a visible label (toolbar search) takes `ariaLabel`.

| Element | Value |
|---|---|
| `TextElement` (`type` text/email/url/tel/search, prefix/suffix `icon:<name>`, `maxlength` counter), `PasswordElement`, `TextareaElement` | `string` |
| `NumberElement` (min/max/step, −/+ buttons) | `number \| null` |
| `MoneyElement` (locale thousands separators, `currency`, `decimals`, `min`/`max`) | `number \| null` |
| `PhoneElement` (country dial-code chooser, `defaultCountry`, `countries`) | `string` E.164-like (`+628123456789`), `''` when empty |
| `ColorElement` (hex field + picker popover, `swatches`) | `#rrggbb` \| `null` |
| `SelectElement`, `ComboboxElement` (searchable), `RadioGroupElement` (`itemColumns`), `ToggleGroupElement` | `string` (ids as strings) |
| `CardRadioElement` (options as cards with `icon`/`badge`, `itemColumns`) | `string`, `''` while none |
| `IconElement` (typed name with a preview, or picked from a searchable grid of every Tabler icon (fetched on first open) like an emoji picker; `suggestions` prefix, `fallback`, `tone`) | `string` (`tabler:users`) |
| `MultiSelectElement`, `CheckboxGroupElement` (layout column/row/cards, `itemColumns`, `searchable`, option `group` headings), `TagsElement` (`separators`, `max`, `lowercase`, `suggestions`) | `string[]` |
| `CardCheckboxElement` (cards, `itemColumns`, `min`/`max`) | `string[]` in check order |
| `MatrixElement` (`rows` × `cols`, `type` radio/checkbox) | `Record<row, col \| null>` / `Record<row, col[]>` |
| `PermissionMatrixElement` (`items`, `modules`) | `string[]` of permission names |
| `CheckboxElement`, `SwitchElement` (`label` above + `text` beside, like Vueform; in forms always give both, so the field lines up with its neighbours) | `boolean` |
| `SliderElement` (single or range) | `number` / `[number, number]` |
| `DateElement`, `DateRangeElement` (`endName`), `TimeElement`, `DateTimeElement` | `Y-m-d`, `H:i`, `Y-m-d H:i:s` strings |

The date fields (`DateElement`, `DateRangeElement`, `DateTimeElement`) are **text inputs**: they show `DD/MM/YYYY`
(`DD/MM/YYYY HH:mm` with a time, `DD/MM/YYYY - DD/MM/YYYY` for a range) so operators can copy a value from one date
field and paste it into another. Pasted text is taken at once; typed text on Enter or blur. Both accept `13/12/2026`,
`13-12-2026`, `2026-12-13`, `13 Des 2026`, `Dec 13, 2026`, with an optional `14:30`, and a range split by ` - `, `–`,
`s/d`, `to` or `sampai`. A pasted range in a single date field takes its start; one day pasted into a range is a
one-day range. Text that is not a date keeps the old value and shows `form.date.invalid`. `DateRangeElement` opens a
panel with quick ranges (`presets`: `true`, `false` or keys from `today`, `yesterday`, `last7`, `last30`, `thisMonth`,
`lastMonth`), two calendars and Cancel / Apply (a bottom sheet with one calendar on phones); `time` adds a start and an
end time (00:00 / 23:59 by default, values `Y-m-d H:i:s`). `DateTimeElement` is one field with a calendar, an hour and
a minute select (`minuteStep`) and Apply. The parsing and formatting live in `lib/form/controls/dates.ts`.
| `DatesElement` (several separate days, `min`/`max`, `maxDates`) | sorted `Y-m-d` `string[]` |
| `PinElement`, `OtpElement` (`onComplete`) | `string` of digits |
| `FileElement` (`multiple`, `accept`, `maxSize` KB, `maxFiles`, `existing`) | upload token or stored path; `string[]` with `multiple` |
| `EditorElement` (Tiptap, `toolbar`) | HTML `string` |
| `SignatureElement` (`height`, `penColor`) | PNG data URL \| `null` |
| `HiddenElement`, `StaticElement` (`content`, `value` in a read-only input, or children) | any / display only |
| `ButtonElement` (see "Buttons") | none |

Options are `ChoiceOption[]`: `{ value, label, description?, disabled?, group? }`; the card elements take
`CardOption[]` (`ChoiceOption` + `icon?`, `badge?`).

**Pages use elements only (PATENT RULE).** Every input of a page, layout, app component or module view (the Showcase
module included) is a kit element, in an `AppForm` or a `FieldScope`. No raw `<input>` / `<select>` / `<textarea>`,
no picker partials, no `FormField` + control hand-built in a page. The shadcn input primitives (input, input-group,
textarea, select, native-select, checkbox, radio-group, switch, slider, input-otp, calendar, combobox, field, label)
and the composite controls (`DatePicker`, `DateRangePicker`, `TimePicker`, `TimeSelect`, `FormSelect`, `PinInput`,
`PermissionMatrix`) live in the
**internal** `components/form/controls/`: they are not exported from the barrel, and only library code
(`components/{form,table,ui,core}`) imports them. `tests/Unit/Architecture/FrontendElementsTest.php` enforces it: it
scans `resources/frontend/{pages,layouts}`, `components/{app,stat}` and `modules/*/views` for `<input`, `<select`,
`<textarea` and any import from `components/form/controls`. A file picker without a visible input is
`pickFiles({ accept, multiple })` from `@/frontend/utils/files` (FileManager upload).

The form of `modules/Notification/views/Create.svelte` is the reference (every field an element, buttons from
`AppForm`: `submitLabel`, `submitIcon`, `cancelHref`). Typical replacements: a read-only value → `StaticElement value`;
an icon name → `IconElement`; a long searchable checklist (recipients, permissions) → `CheckboxGroupElement searchable`
(+ option `group`); free-form lists (IPs, keywords) → `TagsElement separators`; a server error on another key → copy it
in `options.onError` (`form.setError('name', errors.path)`).

When the kit has nothing for a control, add a new element to the kit (`components/form/elements/<Name>Element.svelte`,
exported from `index.ts`, registered in `types/components/form/schema.ts` + `schema/FormSchema.svelte`, styled in `css/components/form/`, with
a Showcase example under `modules/Showcase/views/examples/<group>/`): take `ElementProps`, bind with
`useField(() => name, () => disabled)` (`field.value` get/set, `field.error`, `field.blur()`), render inside
`FormField` with `{columns}` (plus `auto` when compact), like `IconElement` or `MoneyElement`. Then use it from the
page.

## FieldScope (elements without a form)

`FieldScope` binds the same elements to any `$state` object instead of a `useForm()` store: table filters, a toolbar
search, a settings or chart bar. Each element reads and writes `value` by its `name` (dot paths work) in place; nothing
is sent.

```svelte
<script lang="ts">
    const toolbar = $state({ search: '', archived: false });
</script>

<FieldScope bind:value={toolbar} layout="inline" onchange={() => table.reload()}>
    <TextElement name="search" type="search" placeholder={t('common.search')} prefix="icon:search" ariaLabel={t('common.search')} />
    <SwitchElement name="archived" label={t('common.archived')} />
</FieldScope>
```

- Props: `value` (the object), `layout` (`grid` = 12 columns sized by `columns` like AppForm, `inline` = one wrapping
  row for toolbars, `stack` = one column), `columns`, `disabled`, `processing` (disables the elements during a reload),
  `errors` (by dot path), `onchange(name, value, values)`, `onreset(values)` (after a `ButtonElement reset`), `id`.
- DataTable filters already sit in a FieldScope the table provides (see the `module-development` skill, "Frontend").

## Buttons (PATENT RULE)

**Every button of a form, a FieldScope or a dialog is a `ButtonElement`.**

```svelte
<ButtonElement submit icon="send" label={t('notification.send')} />
<ButtonElement reset variant="outline" label={t('common.reset')} />
<ButtonElement href={OperatorController.index.url()} variant="ghost" icon="arrow-left" label={t('common.back')} />
<ButtonElement icon="refresh" variant="outline" loading={reloading} onclick={reload} label={t('common.refresh')} />
```

- `submit` sends the AppForm (spinner and disabled while it is sent or an upload runs); `reset` puts the AppForm /
  FieldScope values back; `href` visits through Inertia (`external` / `target` for a full load); `onclick` runs
  anything else. Also `loading`, `icon` / `iconRight`, `variant`, `size`, `full`, `align`, `columns`, `ariaLabel`
  (icon-only), `disabled`.
- In a form grid it takes `columns` like any element (the whole row without it). Inside `FormActions` it renders the
  bare button.
- `FormActions` is the button row: without children it renders Save / Cancel (`submitLabel`, `submitIcon`,
  `cancelHref`, `oncancel`, `saveShortcut`), with children any `ButtonElement`s; `align` start/center/end/between.
  AppForm's `actions` snippet is rendered inside it; use `<FormActions>` directly in a dialog footer or a FieldScope.
- Chrome buttons outside forms (topbar, menus, card headers, DataTable `toolbar` / `bulk` snippets) keep
  `Button` from `@/frontend/components/ui/button`.

## Columns (Vueform port) (PATENT RULE)

**Leave `columns` out and the system columns lay the form out; set it only to override, exactly as Vueform's
`columns`.** Logic in `lib/form/core/columns.ts` (port of Vueform's Columns service), CSS in
`css/components/form/base.css`.

- **`auto`** (Helios' `columnState`), the default of the compact elements (text, password, number, money, phone,
  color, select, combobox, multiselect, tags, icon, checkbox, switch, toggle group, slider, date / date range / date
  time / dates, time, pin, otp, static): one field per row in a narrow grid, then 2, 3, 4, 6 and 12 per row as the
  grid widens (36/56/72/96/192rem), so a field stays around 16-20rem wide even on an ultra-wide screen. It follows the grid the field sits in (container queries), so a dialog
  stays one column. Textarea, editor, file, signature, checkbox/radio/card groups, matrix, permission matrix, buttons,
  `FormField` and group/object/list take the whole row.
- **Override** (viewport breakpoints like Vueform/Tailwind: `default`, `sm`, `md`, `lg`, `xl`, `2xl`):

  ```svelte
  <TextElement name="street" columns={6} />                                       <!-- container 6 of 12 -->
  <TextElement name="city" columns={{ default: 12, sm: 8, md: 4 }} />             <!-- container per breakpoint -->
  <TextElement name="code" columns={{ container: { default: 12, lg: 6 }, label: 3, wrapper: 8 }} />
  <TextareaElement name="bio" columns={{ label: { default: 12, md: 3 } }} />       <!-- label beside from md -->
  <TextElement name="x" columns={{ default: { container: 12 }, md: { container: 6, label: 4 } }} />
  <SelectElement name="y" columns="auto" />                                       <!-- back to the system columns -->
  ```

  `container` = columns of the form grid; `label` = the label's columns inside it (12 = above the control, less =
  beside it); `wrapper` = the control's columns in the space the label leaves. Like Vueform, the first key decides the
  form (`container`/`label`/`wrapper` = per part, otherwise per breakpoint, a number meaning the container).
- **Merging** as Vueform's getCols(): `{ container: 12, label: 12, wrapper: 12 }` < `<AppForm columns>` < the element's
  `columns`, per breakpoint and part. Sizing the container (at any breakpoint) turns `auto` off; `'auto'` /
  `container: 'auto'` turns it back on. A label or wrapper override keeps `auto` for the container.
- A custom control in `FormField` takes `columns` too (`columns="auto"` when compact, or `auto` to default to it);
  `CheckboxGroupElement` / `RadioGroupElement` / `CardRadioElement` / `CardCheckboxElement` split their options with
  `itemColumns` (1-4).
- `layout="stack"` ignores the container sizes (one column).

## Layout and structure

- `FormSection` (title, description, separated) groups fields; `FormTabs` / `FormTab` (`fields` = error badge keys;
  the tab holding a browser-invalid or server-rejected field opens by itself); `FormSteps` / `FormStep` with
  `<AppForm actions={null}>`.
- `GroupElement` puts several elements in one labelled cell with a 12-column grid of its own; names are not nested
  (`street` stays `street`).
- `ObjectElement name="address"` prefixes its children (`street` → `address.street`); `ListElement name="contacts"`
  repeats its `item` snippet (`{index, name, remove}`), with `newItem`, `min`, `max`, `sortable`.
- **Schema mode:** `<FormSchema items={schema} />` renders the same from data (`FormSchemaItem[]`, a page constant or a
  prop from Laravel). Items are `{ type, ...props }`: one per element (`text`, `password`, `number`, `money`, `phone`,
  `color`, `textarea`, `editor`, `select`, `combobox`, `multiselect`, `tags`, `checkbox`, `checkboxgroup`, `radiogroup`,
  `cardradio`, `cardcheckbox`, `matrix`, `switch`, `togglegroup`, `slider`, `date`, `daterange`, `dates`, `time`,
  `datetime`, `pin`, `otp`, `file`, `signature`, `hidden`, `icon`, `permissionmatrix`, `static`, `button`) and the
  structures `section`, `group`, `object`, `list` (`item`), `tabs` (`tabs`), `steps` (`steps`). `type` picks the
  element, so the input type of a text item is `inputType` and the kind of a matrix is `matrixType`.

## Files (direct to S3)

1. Frontend: `FileElement` asks `POST /uploads/presign` (`uploads.presign`) for a presigned PUT, uploads to the bucket
   with progress, and puts an encrypted **upload token** in the form. The form waits for running uploads before it saves.
2. Request: `new PendingUploadRule($uploadService, $this->user(), maxKb: 2048, mimes: ['image/*'], allowExisting: $currentPath)`
   (inject `UploadService` in `rules()`); for many files `'files' => ['array', 'max:5'], 'files.*' => [$rule]`.
3. Save in the service/action: `$uploadService->sync($current, $submitted, $operator, 'brands')` moves a new token's file
   out of `tmp/uploads` and deletes the replaced one; `syncMany()` for lists. Never store a token.
4. Unused uploads under `tmp/uploads` are removed by `uploads:prune` (hourly). Disk `bucket`, settings in
   `config/uploads.php` (`UPLOAD_MAX_KB`). The bucket needs CORS for `PUT` from `APP_URL` exposing `ETag`.

## Rich text

`EditorElement` sends HTML. Validate with `string|max:...` plus `RichText::isEmpty()` for "required", and never trust
the HTML: cast the model attribute with `App\Casts\SanitizedHtml` (or call `RichText::sanitize()` before saving). Render
stored HTML only from a sanitised attribute.

## Verification

`pnpm run types:check` and `pnpm exec vp check` for the page; `php artisan test --compact --filter=FrontendElements`
for the elements-only rule; the Pest feature test of the controller covers the
FormRequest (valid payload, a dataset of invalid ones, and a Precognition request with `Precognition: true` +
`Precognition-Validate-Only` answering 204/422).
