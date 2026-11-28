<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class DestinationListRequest extends FormRequest
{
   
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],

            'status' => [
                'nullable',
                'in:all,draft,published,inactive',
            ],

            'category_id' => [
                'nullable',
                'integer',
                'exists:categories,id',
            ],

            'governorate_id' => [
                'nullable',
                'integer',
                'exists:governorates,id',
            ],

            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:50',
            ],

            'page' => ['nullable', 'integer', 'min:1'],

            'sort' => [
                'nullable',
                'in:name,status,estimated_cost,updated_at',
            ],

            'direction' => ['nullable', 'in:asc,desc'],
        ];
    }
}