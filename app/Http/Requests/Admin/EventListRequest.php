<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class EventListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['all', 'draft', 'published', 'inactive'])],
            'event_type' => ['nullable', Rule::in(['all', 'cultural', 'festival', 'exhibition', 'food_art', 'sports_entertainment', 'national'])],
            'destination_id' => ['nullable', 'integer', 'exists:destinations,id'],
            'governorate_id' => ['nullable', 'integer', 'exists:governorates,id'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
            'sort' => ['nullable', Rule::in(['name', 'start_date', 'status', 'created_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $from = $this->input('date_from');
            $to = $this->input('date_to');

            if ($from && $to && $from > $to) {
                $validator->errors()->add('date_to', 'The end date must be on or after the start date.');
            }
        });
    }
}
