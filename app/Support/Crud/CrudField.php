<?php

namespace App\Support\Crud;

use InvalidArgumentException;

/**
 * One field of a `make:crud` spec (`name:type[:modifier...]`) and what it becomes in every layer of the
 * generated module: migration column, cast, `@property`, validation rule and typed getter, factory value,
 * table column, export column, form element, TypeScript type and the sample values of the generated test.
 */
final readonly class CrudField
{
    /** Field types the generator knows. */
    public const TYPES = ['string', 'text', 'integer', 'decimal', 'boolean', 'date', 'datetime', 'email'];

    /** Field modifiers the generator knows. */
    public const MODIFIERS = ['nullable', 'unique'];

    /** Names taken by the table columns every module has or by the DataTable query string. */
    public const RESERVED = ['id', 'created_at', 'updated_at', 'deleted_at', 'search', 'page', 'format', 'archive'];

    /** Indonesian labels of common field names; any other name keeps its English label. */
    private const INDONESIAN = [
        'name' => 'Nama', 'code' => 'Kode', 'price' => 'Harga', 'stock' => 'Stok', 'description' => 'Deskripsi',
        'active' => 'Aktif', 'email' => 'Email', 'phone' => 'Telepon', 'address' => 'Alamat', 'title' => 'Judul',
        'type' => 'Jenis', 'status' => 'Status', 'quantity' => 'Jumlah', 'amount' => 'Nominal', 'note' => 'Catatan',
        'notes' => 'Catatan', 'category' => 'Kategori', 'date' => 'Tanggal', 'weight' => 'Berat', 'color' => 'Warna',
        'city' => 'Kota', 'country' => 'Negara', 'website' => 'Situs web', 'featured' => 'Unggulan',
        'published' => 'Terbit', 'published_at' => 'Diterbitkan pada', 'start_date' => 'Tanggal mulai',
        'end_date' => 'Tanggal selesai', 'birth_date' => 'Tanggal lahir', 'sort_order' => 'Urutan', 'order' => 'Urutan',
        'visible' => 'Tampil', 'content' => 'Konten', 'summary' => 'Ringkasan', 'image' => 'Gambar',
        'fullname' => 'Nama lengkap', 'full_name' => 'Nama lengkap', 'first_name' => 'Nama depan',
        'last_name' => 'Nama belakang', 'company' => 'Perusahaan', 'discount' => 'Diskon', 'tax' => 'Pajak',
        'total' => 'Total', 'year' => 'Tahun', 'month' => 'Bulan',
    ];

    public function __construct(
        public string $name,
        public string $type,
        public bool $nullable = false,
        public bool $unique = false,
    ) {}

    /**
     * The fields of a comma-separated spec, in order.
     *
     * @return list<self>
     *
     * @throws InvalidArgumentException When the spec is empty or a field is invalid.
     */
    public static function parseList(string $spec): array
    {
        $fields = [];

        foreach (explode(',', $spec) as $part) {
            $part = trim($part);

            if ($part === '') {
                continue;
            }

            $field = self::parse($part);

            if (isset($fields[$field->name])) {
                throw new InvalidArgumentException("Field [{$field->name}] is listed twice.");
            }

            $fields[$field->name] = $field;
        }

        if ($fields === []) {
            throw new InvalidArgumentException('No fields given: write them as --fields="name:string:unique,active:boolean".');
        }

        return array_values($fields);
    }

    /**
     * One `name:type[:modifier...]` field.
     *
     * @throws InvalidArgumentException
     */
    public static function parse(string $part): self
    {
        $segments = array_map(trim(...), explode(':', $part));
        $name = $segments[0];
        $type = $segments[1] ?? '';
        $modifiers = array_slice($segments, 2);

        if (preg_match('/^[a-z][a-z0-9_]*$/', $name) !== 1 || str_ends_with($name, '_') || str_contains($name, '__')) {
            throw new InvalidArgumentException("Field name [{$name}] must be snake_case: lowercase letters, digits and single underscores, starting with a letter.");
        }

        if (in_array($name, self::RESERVED, true)) {
            throw new InvalidArgumentException("Field name [{$name}] is reserved (".implode(', ', self::RESERVED).').');
        }

        if ($type === '') {
            throw new InvalidArgumentException("Field [{$name}] has no type: write it as {$name}:<type>.");
        }

        if (! in_array($type, self::TYPES, true)) {
            throw new InvalidArgumentException("Field [{$name}] has an unknown type [{$type}]; use one of: ".implode(', ', self::TYPES).'.');
        }

        foreach ($modifiers as $modifier) {
            if (! in_array($modifier, self::MODIFIERS, true)) {
                throw new InvalidArgumentException("Field [{$name}] has an unknown modifier [{$modifier}]; use ".implode(' or ', self::MODIFIERS).'.');
            }
        }

        $nullable = in_array('nullable', $modifiers, true);
        $unique = in_array('unique', $modifiers, true);

        if ($unique && in_array($type, ['text', 'boolean'], true)) {
            throw new InvalidArgumentException("Field [{$name}]: unique is not supported on a {$type} field.");
        }

        if ($nullable && $type === 'boolean') {
            throw new InvalidArgumentException("Field [{$name}]: a boolean field cannot be nullable.");
        }

        return new self($name, $type, $nullable, $unique);
    }

    /**
     * Whether the field is text the table search looks into.
     */
    public function isSearchable(): bool
    {
        return in_array($this->type, ['string', 'email'], true);
    }

    /**
     * Whether the field is a yes/no switch.
     */
    public function isBoolean(): bool
    {
        return $this->type === 'boolean';
    }

    /**
     * Whether the field is the record's on/off status (`active`), shown as a status badge.
     */
    public function isStatus(): bool
    {
        return $this->isBoolean() && $this->name === 'active';
    }

    /**
     * Whether the form cannot be saved without the field.
     */
    public function isRequired(): bool
    {
        return ! $this->nullable && ! $this->isBoolean();
    }

    /**
     * Whether the field is a date or a date and time.
     */
    public function isDate(): bool
    {
        return in_array($this->type, ['date', 'datetime'], true);
    }

    /**
     * Whether the field is a moment (date and time), stored in the storage timezone and shown and typed in the
     * operator's display timezone. A date-only field is never converted.
     */
    public function isDateTime(): bool
    {
        return $this->type === 'datetime';
    }

    /**
     * The English label: the name with spaces, first letter capitalised.
     */
    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->name));
    }

    /**
     * The Indonesian label: a translation for common names, else the English label.
     */
    public function indonesianLabel(): string
    {
        return self::INDONESIAN[$this->name] ?? $this->label();
    }

    /**
     * The migration line.
     */
    public function column(): string
    {
        $column = match ($this->type) {
            'string', 'email' => "\$table->string('{$this->name}', 191)",
            'text' => "\$table->text('{$this->name}')",
            'integer' => "\$table->integer('{$this->name}')",
            'decimal' => "\$table->decimal('{$this->name}', 15, 2)",
            'boolean' => "\$table->boolean('{$this->name}')->default(".($this->isStatus() ? 'true' : 'false').')',
            'date' => "\$table->date('{$this->name}')",
            default => "\$table->dateTime('{$this->name}')",
        };

        return $column.($this->nullable ? '->nullable()' : '').($this->unique ? '->unique()' : '').';';
    }

    /**
     * The model cast, null for plain strings. Dates cast to `date:Y-m-d` so they serialize without a time.
     */
    public function cast(): ?string
    {
        return match ($this->type) {
            'integer' => 'integer',
            'decimal' => 'decimal:2',
            'boolean' => 'boolean',
            'date' => 'date:Y-m-d',
            'datetime' => 'datetime',
            default => null,
        };
    }

    /**
     * The `@property` type of the model attribute.
     */
    public function propertyType(): string
    {
        $type = match ($this->type) {
            'integer' => 'int',
            'boolean' => 'bool',
            'date', 'datetime' => 'CarbonImmutable',
            default => 'string',
        };

        return $type.($this->nullable ? '|null' : '');
    }

    /**
     * The PHPStan type of the field in the validated form data.
     */
    public function dataType(): string
    {
        $type = match ($this->type) {
            'integer' => 'int',
            'decimal' => 'float',
            'boolean' => 'bool',
            default => 'string',
        };

        return $type.($this->nullable ? '|null' : '');
    }

    /**
     * The validation rule list, as PHP code. A unique rule ignores `$ignore`, the edited record (the request's
     * route model, or the id a restore from the history passes).
     */
    public function rules(string $model): string
    {
        $rules = [$this->isBoolean() || $this->nullable ? "'nullable'" : "'required'"];
        $rules = [...$rules, ...match ($this->type) {
            'string' => ["'string'", "'max:191'"],
            'email' => ["'string'", "'email'", "'max:191'"],
            'text' => ["'string'", "'max:5000'"],
            'integer' => ["'integer'"],
            'decimal' => ["'numeric'"],
            'boolean' => ["'boolean'"],
            default => ["'date'"],
        }];

        if ($this->unique) {
            $rules[] = "Rule::unique({$model}::class, '{$this->name}')->ignore(\$ignore)";
        }

        return "'{$this->name}' => [".implode(', ', $rules).'],';
    }

    /**
     * The typed getter of the FormRequest, as PHP code.
     */
    public function getter(): string
    {
        $read = match ($this->type) {
            'integer' => "\$this->integer('{$this->name}')",
            'decimal' => "\$this->float('{$this->name}')",
            'boolean' => "\$this->boolean('{$this->name}')",
            'date', 'datetime' => "\$this->string('{$this->name}')->toString()",
            default => "\$this->string('{$this->name}')->trim()->toString()",
        };

        if ($this->nullable) {
            $read = "\$this->filled('{$this->name}') ? {$read} : null";
        }

        return "'{$this->name}' => {$read},";
    }

    /**
     * The value a restore from the history saves, as PHP code: the validated value read like the FormRequest's
     * getter (dates in the storage timezone, the app's default one, also from older audit snapshots that hold
     * them as UTC ISO strings), or the present value when the restore leaves the field alone.
     */
    public function restoreValue(): string
    {
        $read = match ($this->type) {
            'integer' => "\$input->integer('{$this->name}')",
            'decimal' => "\$input->float('{$this->name}')",
            'boolean' => "\$input->boolean('{$this->name}')",
            'date' => "\$input->date('{$this->name}')?->setTimezone(date_default_timezone_get())->format('Y-m-d')",
            'datetime' => "\$input->date('{$this->name}')?->setTimezone(date_default_timezone_get())->format('Y-m-d H:i:s')",
            default => "\$input->string('{$this->name}')->trim()->toString()",
        };

        if (in_array($this->type, ['date', 'datetime'], true)) {
            $read = $this->nullable ? $read : "{$read} ?? \$form['{$this->name}']";
        } elseif ($this->nullable) {
            $read = "\$input->filled('{$this->name}') ? {$read} : null";
        }

        return "'{$this->name}' => \$input->has('{$this->name}') ? ({$read}) : \$form['{$this->name}'],";
    }

    /**
     * The factory line.
     */
    public function factory(): string
    {
        $value = match ($this->type) {
            'string' => $this->unique ? 'fake()->unique()->words(2, true)' : 'fake()->words(2, true)',
            'email' => $this->unique ? 'fake()->unique()->safeEmail()' : 'fake()->safeEmail()',
            'text' => 'fake()->paragraph()',
            'integer' => 'fake()->numberBetween(1, 1000)',
            'decimal' => 'fake()->randomFloat(2, 1, 10000)',
            'boolean' => $this->isStatus() ? 'true' : 'fake()->boolean()',
            'date' => 'fake()->date()',
            default => 'fake()->dateTime()',
        };

        return "'{$this->name}' => {$value},";
    }

    /**
     * The edit form value of the field, as PHP code reading `$variable`; a date-time in the display timezone.
     */
    public function editValue(string $variable): string
    {
        if ($this->isDateTime()) {
            return "'{$this->name}' => \$this->displayTimezoneService\n    ->format(\${$variable}->{$this->name}),";
        }

        return $this->liveValue($variable);
    }

    /**
     * The present value of the field as the audit snapshots hold it (a date-time in the storage timezone), as PHP
     * code reading `$variable`.
     */
    public function liveValue(string $variable): string
    {
        $read = "\${$variable}->{$this->name}";
        $value = match ($this->type) {
            'decimal' => $this->nullable ? "{$read} === null ? null : (float) {$read}" : "(float) {$read}",
            'date' => $read.($this->nullable ? '?' : '')."->format('Y-m-d')",
            'datetime' => $read.($this->nullable ? '?' : '')."->format('Y-m-d H:i:s')",
            default => $read,
        };

        return "'{$this->name}' => {$value},";
    }

    /**
     * The line turning the typed value of a date-time field (display timezone) into the storage timezone, as PHP
     * code on `$data`; null for any other field.
     */
    public function storageValue(): ?string
    {
        if (! $this->isDateTime()) {
            return null;
        }

        $convert = "\$this->displayTimezoneService\n    ->toStorage(\$data['{$this->name}'])";

        return "\$data['{$this->name}'] = {$convert}".($this->nullable ? '' : " ?? \$data['{$this->name}']").';';
    }

    /**
     * The PHPStan type of the field in the edit form props.
     */
    public function editType(): string
    {
        return $this->dataType();
    }

    /**
     * The export column, as PHP code (a `messages.*` key and a closure over the model).
     */
    public function exportColumn(string $model, string $variable, string $section): string
    {
        $read = "\${$variable}->{$this->name}";
        $nullable = $this->nullable ? '?' : '';

        return match ($this->type) {
            'integer' => "'messages.{$section}.fields.{$this->name}' => fn ({$model} \${$variable}): {$nullable}int => {$read},",
            'boolean' => $this->isStatus()
                ? "'messages.common.status' => fn ({$model} \${$variable}): string => \$this->tableExportService\n    ->activeText({$read}),"
                : "'messages.{$section}.fields.{$this->name}' => fn ({$model} \${$variable}): string => \$this->flagText({$read}),",
            'date' => "'messages.{$section}.fields.{$this->name}' => fn ({$model} \${$variable}): {$nullable}string => {$read}{$nullable}->format('Y-m-d'),",
            'datetime' => "'messages.{$section}.fields.{$this->name}' => fn ({$model} \${$variable}): mixed => {$read},",
            default => "'messages.{$section}.fields.{$this->name}' => fn ({$model} \${$variable}): {$nullable}string => {$read},",
        };
    }

    /**
     * The export column header in English, as the generated test expects it.
     */
    public function exportLabel(): string
    {
        return $this->isStatus() ? 'Status' : $this->label();
    }

    /**
     * The TypeScript type of the field in a table row (the model JSON).
     */
    public function rowType(): string
    {
        $type = match ($this->type) {
            'integer' => 'number',
            'boolean' => 'boolean',
            default => 'string',
        };

        return "{$this->name}: {$type}".($this->nullable ? ' | null' : '').';';
    }

    /**
     * The TypeScript type of the field in the form values (the edit form props); a number field may be empty
     * while the form is filled in.
     */
    public function valueType(): string
    {
        $type = match ($this->type) {
            'integer', 'decimal' => 'number',
            'boolean' => 'boolean',
            default => 'string',
        };

        $nullable = $this->nullable || $type === 'number';

        return "{$this->name}: {$type}".($nullable ? ' | null' : '').';';
    }

    /**
     * The value of the field in an empty create form, as TypeScript.
     */
    public function emptyValue(): string
    {
        $value = match ($this->type) {
            'integer', 'decimal' => 'null',
            'boolean' => $this->isStatus() ? 'true' : 'false',
            default => "''",
        };

        return "{$this->name}: {$value}";
    }

    /**
     * The form store default, as TypeScript reading `variable`.
     */
    public function formDefault(string $variable): string
    {
        $read = "{$variable}.{$this->name}";
        $textual = ! in_array($this->type, ['integer', 'decimal', 'boolean'], true);

        return "{$this->name}: {$read}".($this->nullable && $textual ? " ?? ''" : '').',';
    }

    /**
     * The form kit element of the field.
     */
    public function element(): string
    {
        return match ($this->type) {
            'text' => 'TextareaElement',
            'integer', 'decimal' => 'NumberElement',
            'boolean' => 'SwitchElement',
            'date' => 'DateElement',
            'datetime' => 'DateTimeElement',
            default => 'TextElement',
        };
    }

    /**
     * The form kit element tag of the field.
     */
    public function elementTag(string $section): string
    {
        $label = "label={t('{$section}.fields.{$this->name}')}";
        $required = $this->isRequired() ? ' required' : '';

        return match ($this->type) {
            'email' => "<TextElement name=\"{$this->name}\" type=\"email\" {$label}{$required} />",
            'integer' => "<NumberElement name=\"{$this->name}\" {$label} decimals={0}{$required} />",
            'decimal' => "<NumberElement name=\"{$this->name}\" {$label} decimals={2}{$required} />",
            'boolean' => $this->isStatus()
                ? "<SwitchElement name=\"{$this->name}\" label={t('common.status')} text={t('{$section}.fields.{$this->name}')} />"
                : "<SwitchElement name=\"{$this->name}\" {$label} text={t('{$section}.filter.yes')} />",
            default => '<'.$this->element()." name=\"{$this->name}\" {$label}{$required} />",
        };
    }

    /**
     * The DataTable column of the field, null for long text, which the table leaves out.
     */
    public function tableColumn(string $section, bool $copy): ?string
    {
        if ($this->type === 'text') {
            return null;
        }

        if ($this->isStatus()) {
            return "{ key: '{$this->name}', label: 'common.status', cell: status, card: 'head' },";
        }

        $options = match ($this->type) {
            'integer', 'decimal' => ", align: 'right'",
            'boolean' => ", align: 'center', cell: flag",
            default => $copy ? ', copy: true' : '',
        };

        return "{ key: '{$this->name}', label: '{$section}.fields.{$this->name}'{$options} },";
    }

    /**
     * The chip label of the field's table filter, as TypeScript.
     */
    public function filterLabel(string $section): string
    {
        if ($this->isStatus()) {
            return "{$this->name}: { label: 'common.status', format: (value) => t(value === 'true' ? 'common.active' : 'common.inactive') },";
        }

        return "{$this->name}: { label: '{$section}.fields.{$this->name}', format: (value) => t(value === 'true' ? '{$section}.filter.yes' : '{$section}.filter.no') },";
    }

    /**
     * The table filter element of the field.
     */
    public function filterElement(string $section): string
    {
        [$label, $yes, $no] = $this->isStatus()
            ? ['common.status', 'common.active', 'common.inactive']
            : ["{$section}.fields.{$this->name}", "{$section}.filter.yes", "{$section}.filter.no"];

        return "<SelectElement name=\"{$this->name}\" label={t('{$label}')} emptyLabel={t('common.placeholderAll')} options={[{ value: 'true', label: t('{$yes}') }, { value: 'false', label: t('{$no}') }]} />";
    }

    /**
     * A valid form value for the generated test, as PHP code.
     */
    public function sample(): string
    {
        return match ($this->type) {
            'string' => "'Sample {$this->labelLower()}'",
            'email' => "'sample@example.com'",
            'text' => "'Sample {$this->labelLower()}.'",
            'integer' => '42',
            'decimal' => '1234.5',
            'boolean' => 'true',
            'date' => "'2026-01-15'",
            default => "'2026-01-15 10:30:00'",
        };
    }

    /**
     * The stored value of {@see self::sample()} as the model returns it, as PHP code; null for dates, which
     * the test does not compare.
     */
    public function storedSample(): ?string
    {
        return match ($this->type) {
            'decimal' => "'1234.50'",
            'date', 'datetime' => null,
            default => $this->sample(),
        };
    }

    /**
     * A value the form rejects for the generated test, as PHP code.
     */
    public function invalidSample(): string
    {
        return match ($this->type) {
            'string' => "str_repeat('a', 192)",
            'email' => "'not-an-email'",
            'text' => "str_repeat('a', 5001)",
            'integer', 'decimal', 'boolean' => "'abc'",
            default => "'not-a-date'",
        };
    }

    /**
     * The label in lower case, for sentences.
     */
    public function labelLower(): string
    {
        return str_replace('_', ' ', $this->name);
    }
}
