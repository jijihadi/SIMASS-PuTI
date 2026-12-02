<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BulkHolidayDeleteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage-holiday');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', 'exists:holidays,id'],
        ];
    }
}
