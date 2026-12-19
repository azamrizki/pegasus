<?php

namespace Modules\Operator\Services;

use App\Contracts\CommandSearchProvider;
use App\Models\Operator;
use Illuminate\Contracts\Translation\Translator;
use Modules\Operator\Actions\SearchOperators;

/**
 * The "Operators" group of the command palette: username, "Full name · email", the initials and the status
 * badge of the table (blocked over inactive). The row opens the edit form for an operator holding
 * `operator.update`, else the operator list searched for the username.
 */
final readonly class OperatorCommandSearch implements CommandSearchProvider
{
    public function __construct(
        private SearchOperators $searchOperators,
        private Translator $translator,
    ) {}

    /**
     * The group's key: the module slug.
     */
    public function key(): string
    {
        return 'operator';
    }

    /**
     * The group's heading.
     */
    public function label(): string
    {
        return $this->translate('messages.operator.title');
    }

    /**
     * Listing operators needs `operator.read`.
     */
    public function permission(): string
    {
        return 'operator.read';
    }

    /**
     * The matching operators, shaped for the palette.
     *
     * {@inheritDoc}
     */
    public function search(Operator $actor, string $term, int $limit): array
    {
        $operators = $this->searchOperators
            ->handle($term, $limit);
        $canEdit = $actor->can('operator.update');

        return array_values($operators->map(function (Operator $operator) use ($canEdit): array {
            $status = match (true) {
                $operator->blocked => ['status' => 'blocked', 'tone' => 'warning'],
                $operator->active => ['status' => 'active', 'tone' => 'success'],
                default => ['status' => 'inactive', 'tone' => 'neutral'],
            };
            $subtitle = implode(' · ', array_filter([$operator->fullname, $operator->email], fn (?string $value): bool => $value !== null && $value !== ''));

            return [
                'id' => $operator->id,
                'title' => $operator->username,
                'subtitle' => $subtitle === '' ? null : $subtitle,
                'url' => $canEdit
                    ? route('operator.edit', $operator, false)
                    : route('operator.index', ['search' => $operator->username], false),
                'initials' => $this->initials($operator->fullname ?: $operator->username),
                'badge' => ['label' => $this->translate("messages.common.{$status['status']}"), 'tone' => $status['tone']],
            ];
        })->all());
    }

    /**
     * The first letters of the first two words, upper case (`Regular Operator` → `RO`), as the user menu shows them.
     */
    private function initials(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];
        $letters = implode('', array_map(fn (string $word): string => mb_substr($word, 0, 1), $words));

        return mb_strtoupper(mb_substr($letters, 0, 2)) ?: '?';
    }

    /**
     * A translated string, the key itself when missing.
     */
    private function translate(string $key): string
    {
        $text = $this->translator
            ->get($key);

        return is_string($text) ? $text : $key;
    }
}
