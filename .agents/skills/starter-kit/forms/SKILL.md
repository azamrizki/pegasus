---
name: forms
description: "The form kit under resources/frontend/components/form/ (AppForm + elements + FormSchema, Vueform-like) on top of Inertia useForm() with Laravel Precognition, plus its backend helpers (direct S3 uploads with PendingUploadRule/UploadService, rich text with RichText/SanitizedHtml). Use when building or changing any form, dialog form, wizard, file upload or rich text field. Triggers: form, useForm, AppForm, element, precognition, validation, upload, file, editor, wizard, steps, tabs, repeater, list, schema."
---

# Forms (form kit)

Every form is a `useForm()` store from `@inertiajs/svelte` rendered with `AppForm` and the kit's elements, all imported
from `@/frontend/components/form`. No Inertia `<Form>` component, no hand-written `<input>` / `NativeSelect` /
native date inputs in pages or modules. The live example of every element is `/demo/form`
(`resources/frontend/pages/DemoForm.svelte`, backend `DemoFormController` + `DemoFormRequest`). Each component's
docblock lists its props and value format: read it before using the component. Page structure and the `crud-*` layout
are in the `module-development` skill, Svelte and Inertia style in `svelte-style` / `inertia-style`, validation
messages and attribute names in `i18n`.

## The store

```svelte
<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import BrandController from '@/frontend/actions/Modules/Brand/Http/Controllers/BrandController';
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
    <SwitchElement name="active" label={t('brand.fields.active')} />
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
  the form (`{#snippet actions(form: AnyForm)}`); `actions={null}` renders none (wizards, button-only forms).
- Dialogs: put `AppForm` inside the dialog, footer buttons in `actions`, close the dialog in `options.onSuccess`, and
  reset/clear the store when the dialog opens.
- Reset after an answer (the old `resetOnSuccess` / `resetOnError`): `options = { onSuccess: () => form.reset(), onError: () => form.reset('password') }`.
- Auto-submit (OTP/PIN complete): call `form.submit(options)` from the element's `onComplete`.

## Precognition (live validation)

- Global `HandlePrecognitiveRequests` middleware; the FormRequest is the only source of rules. Text fields validate on
  blur, choices on change. Side effects (throttling, logging, writes) live in the controller/service, never in the
  FormRequest, so a precognitive request costs nothing.
- Rules in `after()` that check one field must only run when that field is being validated (a precognitive request
  only carries the rules of the fields it validates): guard with `array_key_exists('about', $validator->getRules())`,
  see `DemoFormRequest::after()`.
- A `confirmed` pair is handled by the kit: `password` is not validated live while `password_confirmation` is empty,
  and leaving the confirmation validates `password`.
- Turn it off (`precognitive={false}`) for credentials and codes (login, passcode, OTP, PIN, password-confirm dialogs):
  they are only worth checking on submit, and some routes are rate limited.
- Wizard steps (`FormSteps` / `type: 'steps'`) validate their `fields` (exact rule keys, `*` allowed) before Next.

## Elements

All take `name` (dot path: `address.city`, `contacts.0.email`), `label`, `description`, `info` (tooltip), `columns`,
`horizontal`, `required`, `disabled`, `showIf(values)`, `class`. Errors show under the field from `form.errors[name]`
(or its first nested `name.*` error).

| Element | Value |
|---|---|
| `TextElement` (`type` text/email/url/tel/search, prefix/suffix `icon:<name>`, `maxlength` counter), `PasswordElement`, `TextareaElement` | `string` |
| `NumberElement` (min/max/step, −/+ buttons) | `number \| null` |
| `SelectElement`, `ComboboxElement` (searchable), `RadioGroupElement` (`itemColumns`), `ToggleGroupElement` | `string` (ids as strings) |
| `IconElement` (preview + suggestions of the registered icons, `fallback`, `tone`) | `string` (`tabler:users`) |
| `MultiSelectElement`, `CheckboxGroupElement` (layout column/row/cards, `itemColumns`, `searchable`, option `group` headings), `TagsElement` (`separators`, `max`, `lowercase`, `suggestions`) | `string[]` |
| `PermissionMatrixElement` (`items`, `modules`) | `string[]` of permission names |
| `CheckboxElement`, `SwitchElement` | `boolean` |
| `SliderElement` (single or range) | `number` / `[number, number]` |
| `DateElement`, `DateRangeElement` (`endName`), `TimeElement`, `DateTimeElement` | `Y-m-d`, `H:i`, `Y-m-d H:i:s` strings |
| `PinElement`, `OtpElement` (`onComplete`) | `string` of digits |
| `FileElement` (`multiple`, `accept`, `maxSize` KB, `maxFiles`, `existing`) | upload token or stored path; `string[]` with `multiple` |
| `EditorElement` (Tiptap, `toolbar`) | HTML `string` |
| `HiddenElement`, `StaticElement` (`content`, `value` in a read-only input, or children) | any / display only |

Options are `ChoiceOption[]`: `{ value, label, description?, disabled?, group? }`.

**Pages use elements only (PATENT RULE).** No `FormField` + `Input` / `Checkbox` / `Combobox` hand-built in a page
or module, no picker partials: the form of `modules/Notification/views/Create.svelte` is the reference (every field an
element, buttons from `AppForm`: `submitLabel`, `submitIcon`, `cancelHref`). Typical replacements: a read-only value
→ `StaticElement value`; an icon name → `IconElement`; a long searchable checklist (recipients, permissions) →
`CheckboxGroupElement searchable` (+ option `group`); free-form lists (IPs, keywords) → `TagsElement separators`; a
server error on another key → copy it in `options.onError` (`form.setError('name', errors.path)`).

When the kit has nothing for a control, add a new element to the kit (`components/form/elements/<Name>Element.svelte`,
exported from `index.ts`, registered in `schema/types.ts` + `FormSchema.svelte`, styled in `css/components/form/`):
take `ElementProps`, bind with `useField(() => name, () => disabled)` (`field.value` get/set, `field.error`,
`field.blur()`), render inside `FormField` with `{columns}` (plus `auto` when compact), like `IconElement` or
`PermissionMatrixElement`. Then use it from the page.

## Columns (Vueform port) (PATENT RULE)

**Leave `columns` out and the system columns lay the form out; set it only to override, exactly as Vueform's
`columns`.** Logic in `components/form/core/columns.ts` (port of Vueform's Columns service), CSS in
`css/components/form/base.css`.

- **`auto`** (Helios' `columnState`), the default of the compact elements (text, password, number, select, combobox,
  multiselect, tags, checkbox, switch, toggle group, slider, dates, time, pin, otp, static): one field per row in a
  narrow grid, then 2, 3, 4, 6 and 12 per row as the grid widens (36/56/72/96/192rem), so a field stays around
  16-20rem wide even on an ultra-wide screen. It follows the grid the field sits in (container queries), so a dialog
  stays one column. Textarea, editor, file, checkbox/radio groups, `FormField` and object/list take the whole row.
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
  `CheckboxGroupElement` / `RadioGroupElement` split their options with `itemColumns` (1-4).
- `layout="stack"` ignores the container sizes (one column).

## Layout and structure

- `FormSection` (title, description, separated) groups fields; `FormTabs` / `FormTab` (`fields` = error badge keys;
  the tab holding a browser-invalid or server-rejected field opens by itself); `FormSteps` / `FormStep` with
  `<AppForm actions={null}>`.
- `ObjectElement name="address"` prefixes its children (`street` → `address.street`); `ListElement name="contacts"`
  repeats its `item` snippet (`{index, name, remove}`), with `newItem`, `min`, `max`, `sortable`.
- **Schema mode:** `<FormSchema items={schema} />` renders the same from data (`FormSchemaItem[]`, a page constant or a
  prop from Laravel). Items are `{ type: 'text' | 'select' | ... | 'section' | 'object' | 'list' | 'tabs' | 'steps', ...props }`;
  the input type of a text item is `inputType` (`type` picks the element).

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

`pnpm run types:check` and `pnpm exec vp check` for the page; the Pest feature test of the controller covers the
FormRequest (valid payload, a dataset of invalid ones, and a Precognition request with `Precognition: true` +
`Precognition-Validate-Only` answering 204/422).
