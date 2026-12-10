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
    <TextElement name="name" label={t('brand.fields.name')} span="half" required />
    <SelectElement name="type" label={t('brand.fields.type')} span="half" options={types} />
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
  (`'blur'` default, `'change'`, `false`), `layout` (`grid` = 12 columns on md+, `stack` = one column), `disabled`,
  `saveShortcut` (Ctrl/Cmd+S), `confirmLeave`, `submitLabel`, `cancelHref` / `oncancel`, `actions`, `onsubmit`.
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

All take `name` (dot path: `address.city`, `contacts.0.email`), `label`, `description`, `info` (tooltip), `span`
(`full` | `half` | `third` | `two-thirds` | `quarter`), `horizontal`, `required`, `disabled`, `showIf(values)`, `class`.
Errors show under the field from `form.errors[name]` (or its first nested `name.*` error).

| Element | Value |
|---|---|
| `TextElement` (`type` text/email/url/tel/search, prefix/suffix `icon:<name>`, `maxlength` counter), `PasswordElement`, `TextareaElement` | `string` |
| `NumberElement` (min/max/step, −/+ buttons) | `number \| null` |
| `SelectElement`, `ComboboxElement` (searchable), `RadioGroupElement`, `ToggleGroupElement` | `string` (ids as strings) |
| `MultiSelectElement`, `CheckboxGroupElement` (layout column/row/cards), `TagsElement` | `string[]` |
| `CheckboxElement`, `SwitchElement` | `boolean` |
| `SliderElement` (single or range) | `number` / `[number, number]` |
| `DateElement`, `DateRangeElement` (`endName`), `TimeElement`, `DateTimeElement` | `Y-m-d`, `H:i`, `Y-m-d H:i:s` strings |
| `PinElement`, `OtpElement` (`onComplete`) | `string` of digits |
| `FileElement` (`multiple`, `accept`, `maxSize` KB, `maxFiles`, `existing`) | upload token or stored path; `string[]` with `multiple` |
| `EditorElement` (Tiptap, `toolbar`) | HTML `string` |
| `HiddenElement`, `StaticElement` | any / display only |

Options are `ChoiceOption[]`: `{ value, label, description?, disabled?, group? }`.

Something the kit has no element for (icon picker, permission matrix, recipient picker): wrap your control in
`FormField` and bind it with `useField(() => name)` (`field.value` get/set, `field.error`, `field.blur()`), like
`modules/Module/views/module/partials/IconField.svelte`.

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
