<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['all', 'pending', 'succeeded', 'failed'])],
            'type' => ['nullable', Rule::in(['all', 'charge', 'refund'])],
            'currency' => ['nullable', 'string', 'size:3', 'alpha'],
            'method' => ['nullable', Rule::in(['all', 'card', 'cliq', 'wallet', 'cash'])],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
            'sort' => ['nullable', Rule::in(['transaction_date', 'amount', 'status', 'type', 'currency'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }
}
