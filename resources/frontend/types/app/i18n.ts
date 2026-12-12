/**
 * The `messages` catalog of one locale (lang/<locale>/messages.php), shared as the `translations` once prop.
 * Leaves are strings with `{name}` placeholders; `a | b` separates plural forms.
 */
export type Messages = { [key: string]: string | Messages };
