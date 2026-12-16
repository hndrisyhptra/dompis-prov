<?php

namespace App\Http\Requests;

use App\Models\OwnerGroup;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PriorityOrderListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('priority-orders') ?? false;
    }

    public function rules(): array
    {
        return self::filterRules($this->user()->role->areaScope(), $this->routeIs('priorities.monitoring'));
    }

    public static function filterRules(bool $area, bool $monitoring): array
    {
        return ['q' => 'nullable|string|max:191', 'branch' => 'nullable|integer',
            'region' => 'nullable|integer|exists:regions,id_regions|prohibits:without_region',
            'without_region' => 'nullable|boolean',
            'progress_category' => 'nullable|string|max:40|prohibits:progress_missing',
            'progress_missing' => 'nullable|boolean',
            'unassigned' => 'nullable|boolean|prohibits:branch',
            'source' => ['nullable', Rule::in($area ? ['area'] : ['all', 'area', 'branch'])],
            'state' => ['nullable', Rule::in(['all', 'outstanding', 'issues', 'waiting_bima', 'closed'])],
            'sort' => ['nullable', Rule::in(['selected', 'age', 'updated'])],
            'owner_group' => ['bail', 'nullable', 'string', 'max:80', OwnerGroup::validateFilter(...)],
            'bima_status' => 'nullable|string|max:255', 'bima_task' => 'nullable|string|max:255',
            'bima_status_missing' => 'nullable|boolean|prohibits:bima_status',
            'bima_task_missing' => 'nullable|boolean|prohibits:bima_task']
            + ($monitoring ? ['tab' => ['nullable', Rule::in(['branch', 'owner-group', 'progress-region', 'issues'])]] : []);
    }

    public function messages(): array
    {
        return ['unassigned.prohibits' => 'Pilih satu cakupan: Branch tertentu atau hanya order belum ditugaskan.'];
    }
}
