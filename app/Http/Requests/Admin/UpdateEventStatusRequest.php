<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateEventStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(['draft', 'published', 'inactive'])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            foreach (array_diff(array_keys($this->all()), ['status']) as $field) {
                $validator->errors()->add($field, 'Only the event status can be changed through this operation.');
            }

            if ($this->input('status') !== 'published') {
                return;
            }

            $event = $this->route('event');
            if (! $event instanceof \App\Models\Event) {
                return;
            }

            if ($event->source_url === null) {
                $validator->errors()->add('status', 'Add a source URL before publishing this event.');
            }

            if ($event->destination_id === null && $event->venue_name === null) {
                $validator->errors()->add('status', 'Add a destination or venue before publishing this event.');
            }
        });
    }
}
