<?php

namespace App\Http\Requests;

use App\Models\BookshopSchool;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookshopSchoolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', BookshopSchool::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('bookshop_schools', 'name')],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'School ka naam likhein.',
            'name.unique' => 'Yeh school pehle se add hai.',
        ];
    }
}
