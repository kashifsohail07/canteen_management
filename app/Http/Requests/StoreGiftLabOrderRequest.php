<?php

namespace App\Http\Requests;

use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;

class StoreGiftLabOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_active;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        foreach (['total_amount', 'advance_amount'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $trimmed = str_replace([',', ' '], '', trim($value));
                $merge[$field] = $trimmed === '' ? ($field === 'advance_amount' ? '0' : $trimmed) : $trimmed;
            }
        }
        $time = $this->input('delivery_time');
        if (is_string($time) && preg_match('/^\d{2}:\d{2}:\d{2}$/', $time)) {
            $merge['delivery_time'] = substr($time, 0, 5);
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'details' => ['nullable', 'string', 'max:200'],
            'total_amount' => ['required', 'numeric', 'gt:0', 'max:999999999', 'decimal:0,2'],
            'advance_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999', 'decimal:0,2'],
            'delivery_date' => ['required', 'date'],
            'delivery_time' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }

    public function after(): array
    {
        return [
            function ($validator) {
                $total = Money::of($this->input('total_amount', 0));
                $advance = Money::of($this->input('advance_amount', 0));
                if (Money::cmp($advance, $total) > 0) {
                    $validator->errors()->add('advance_amount', 'Advance total amount se zyada nahi ho sakta.');
                }
            },
        ];
    }
}
