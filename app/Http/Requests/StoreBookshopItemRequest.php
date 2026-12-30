<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesBookshopItem;
use App\Models\BookshopItem;
use Illuminate\Foundation\Http\FormRequest;

class StoreBookshopItemRequest extends FormRequest
{
    use ValidatesBookshopItem;

    public function authorize(): bool
    {
        return $this->user()?->can('create', BookshopItem::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareBookshopItemInput();
    }

    public function rules(): array
    {
        return $this->bookshopItemRules();
    }

    public function messages(): array
    {
        return $this->bookshopItemMessages();
    }
}
