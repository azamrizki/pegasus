<?php

namespace App\Http\Requests\Dashboard;

use App\Services\DashboardService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The range of the dashboard's signup chart.
 */
class DashboardChartRequest extends FormRequest
{
    /**
     * Every signed-in operator sees the dashboard.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'range' => ['nullable', 'string', Rule::in(array_keys(DashboardService::RANGES))],
        ];
    }

    /**
     * The requested range, or null for the default one.
     */
    public function range(): ?string
    {
        return $this->filled('range') ? $this->string('range')->toString() : null;
    }
}
