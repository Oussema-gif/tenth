<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProgramRequest extends FormRequest
{
    public function rules(): array
    {
        $presence = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'name' => [$presence, 'string', 'max:120'],
            'type' => [$presence, Rule::in(['stamps', 'points'])],
            'target' => [$presence, 'integer', 'between:1,100000'],
            'reward' => [$presence, 'string', 'max:200'],
            'template' => ['sometimes', 'string', 'max:80'],
            'status' => ['sometimes', Rule::in(['active', 'archived', 'draft', 'inactive', 'published'])],
            'design' => ['nullable', 'array', 'max:30'],
            'design.*' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['nullable', 'date_format:Y-m-d'],
            'ends_at' => ['nullable', 'date_format:Y-m-d'],
            'max_award' => ['sometimes', 'integer', 'between:1,1000'],
            'min_interval' => ['sometimes', 'integer', 'between:0,86400'],
            'reward_days' => ['nullable', 'integer', 'between:1,3650'],
            'balance_days' => ['nullable', 'integer', 'between:1,3650'],
            'points_per_purchase' => ['sometimes', 'integer', 'between:1,100000'],
            'minor_units_per_point' => ['nullable', 'integer', 'between:1,1000000'],
            'eligible_branches' => ['nullable', 'array', 'max:100'],
            'eligible_branches.*' => ['integer', 'distinct'],
        ];
    }
}
