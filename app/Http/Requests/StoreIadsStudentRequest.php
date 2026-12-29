<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreIadsStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_active;
    }

    protected function prepareForValidation(): void
    {
        $value = $this->input('monthly_fee');
        if (is_string($value)) {
            $trimmed = str_replace([',', ' '], '', trim($value));
            $this->merge(['monthly_fee' => $trimmed === '' ? '0' : $trimmed]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'class_name' => ['nullable', 'string', 'max:80'],
            'monthly_fee' => ['nullable', 'numeric', 'min:0', 'max:999999999', 'decimal:0,2'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
