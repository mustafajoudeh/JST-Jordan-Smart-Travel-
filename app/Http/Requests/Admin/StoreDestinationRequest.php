<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

use Illuminate\Validation\Rule;


class StoreDestinationRequest extends FormRequest
{

    public function authorize(): bool
    {
        return true;
    }


    public function rules(): array
    {
        return [
            'governorate_id' => [
                'required',
                'integer',
                'exists:governorates,id',
            ],

            'category_id' => [
                'required',
                'integer',
                'exists:categories,id',
            ],

            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('destinations', 'name')
                    ->where(
                        fn($query) =>
                            $query->where(
                                'governorate_id',
                                $this->input('governorate_id')
                            )
                    ),
            ],

            'description' => [
                'required',
                'string',
            ],

            'latitude' => [
                'required',
                'numeric',
                'between:-90,90',
            ],

            'longitude' => [
                'required',
                'numeric',
                'between:-180,180',
            ],

            'address' => [
                'nullable',
                'string',
                'max:255',
            ],

            'suggested_duration_min' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'estimated_cost' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'opening_hours' => [
                'nullable',
                'array',
            ],

            'tags' => [
                'nullable',
                'array',
            ],

            'tags.*' => [
                'string',
                'max:50',
            ],

            'source_type' => [
                'required',
                Rule::in(['official', 'curated']),
            ],

            'source_url' => [
                'nullable',
                'url',
                'max:500',
            ],

            'last_verified_at' => [
                'nullable',
                'date',
            ],

            'status' => [
                'required',
                Rule::in(['draft', 'published', 'inactive']),
            ],
        ];
    }
}