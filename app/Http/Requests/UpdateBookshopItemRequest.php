<?php

namespace App\Http\Requests;

use App\Enums\BookshopCategory;
use App\Models\BookshopItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookshopItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $item = $this->route('bookshopItem');

        return $item instanceof BookshopItem && ($this->user()?->can('update', $item) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $merge = ['is_active' => $this->boolean('is_active'), 'remove_image' => $this->boolean('remove_image')];

        foreach (['cost_price', 'sale_price'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $trimmed = str_replace([',', ' '], '', trim($value));
                $merge[$field] = $trimmed === '' ? null : $trimmed;
            }
        }

        foreach (['details', 'notes'] as $field) {
            if ($this->has($field) && is_string($this->input($field)) && trim($this->input($field)) === '') {
                $merge[$field] = null;
            }
        }

        $quantity = $this->input('quantity');
        if (is_string($quantity)) {
            $merge['quantity'] = str_replace([',', ' '], '', trim($quantity));
        }

        $this->merge($merge);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', Rule::enum(BookshopCategory::class)],
            'details' => ['nullable', 'string', 'max:120'],
            'quantity' => ['required', 'integer', 'min:0', 'max:999999'],
            'cost_price' => ['nullable', 'numeric', 'min:0', 'max:999999999', 'decimal:0,2'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'max:999999999', 'decimal:0,2'],
            'notes' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'remove_image' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Item ka naam likhein.',
            'category.required' => 'Category chunein: books, copies, uniform, shoes ya stationery.',
            'quantity.required' => 'Kitni quantity hai, woh likhein.',
            'quantity.integer' => 'Quantity poora number honi chahiye.',
            'image.image' => 'Sirf photo (JPG, PNG, WebP) upload karein.',
            'image.max' => 'Photo 10 MB se choti honi chahiye.',
        ];
    }
}
