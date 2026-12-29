<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreIadsFeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_active;
    }

    protected function prepareForValidation(): void
    {
        $value = $this->input('amount');
        if (is_string($value)) {
            $this->merge(['amount' => str_replace([',', ' '], '', trim($value))]);
        }
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999', 'decimal:0,2'],
            'fee_month' => ['nullable', 'date_format:Y-m'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
