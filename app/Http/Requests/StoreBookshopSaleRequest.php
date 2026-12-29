<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookshopSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_active;
    }

    protected function prepareForValidation(): void
    {
        $items = $this->input('items', []);
        if (! is_array($items)) {
            return;
        }

        foreach ($items as $i => $item) {
            if (isset($item['quantity']) && is_string($item['quantity'])) {
                $items[$i]['quantity'] = str_replace([',', ' '], '', trim($item['quantity']));
            }
            if (isset($item['rate']) && is_string($item['rate'])) {
                $trimmed = str_replace([',', ' '], '', trim($item['rate']));
                $items[$i]['rate'] = $trimmed === '' ? null : $trimmed;
            }
        }

        $this->merge(['items' => $items]);
    }

    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.bookshop_item_id' => ['required', 'integer', 'exists:bookshop_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999999'],
            'items.*.rate' => ['nullable', 'numeric', 'min:0', 'max:999999999', 'decimal:0,2'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Kam az kam ek item select karein.',
            'items.min' => 'Kam az kam ek item select karein.',
        ];
    }
}
