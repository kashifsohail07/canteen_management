<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesBookshopItem;
use App\Models\BookshopItem;
use Illuminate\Foundation\Http\FormRequest;

class UpdateBookshopItemRequest extends FormRequest
{
    use ValidatesBookshopItem;

    public function authorize(): bool
    {
        $item = $this->route('bookshopItem');

        return $item instanceof BookshopItem && ($this->user()?->can('update', $item) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->prepareBookshopItemInput([
            'is_active' => $this->boolean('is_active'),
            'remove_image' => $this->boolean('remove_image'),
        ]);
    }

    public function rules(): array
    {
        return $this->bookshopItemRules() + [
            'is_active' => ['boolean'],
            'remove_image' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return $this->bookshopItemMessages();
    }
}
