<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DashboardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->active && $this->user()->role !== Role::Bot;
    }

    public function rules(): array
    {
        return self::filterRules($this->routeIs('area.*'));
    }

    public static function filterRules(bool $area): array
    {
        return ['branch' => 'nullable|integer', 'jenis_pekerjaan' => 'nullable|string|max:80'] + ($area
            ? ['dashboard_service' => ['nullable', Rule::in(['wibs', 'indihome'])], 'report_date' => 'nullable|date_format:Y-m-d', 'region' => 'nullable|integer|exists:regions,id_regions', 'service' => 'nullable|string|max:255', 'month' => 'nullable|date_format:Y-m|after_or_equal:2000-01|before_or_equal:2100-12',
                'ps_view' => ['nullable', Rule::in(['recent', 'month'])], 'tab' => ['nullable', Rule::in(['progress', 'owner-group', 'ach-ps', 'mapping-order', 'open-stuck'])]]
            : ['days' => ['nullable', Rule::in([7, 14, 30])]]);
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('jenis_pekerjaan') && $this->has('job_type')) {
            $this->merge(['jenis_pekerjaan' => $this->input('job_type')]);
        }
    }
}
