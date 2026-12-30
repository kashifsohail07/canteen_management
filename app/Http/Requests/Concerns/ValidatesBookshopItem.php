<?php

namespace App\Http\Requests\Concerns;

use App\Enums\BookshopCategory;
use App\Enums\BookshopGender;
use App\Enums\BookshopShoeQuality;
use App\Enums\BookshopUniformType;
use App\Models\BookshopItem;
use App\Models\BookshopSchool;
use Illuminate\Validation\Rule;

trait ValidatesBookshopItem
{
    protected function prepareBookshopItemInput(array $extra = []): void
    {
        $merge = $extra;

        foreach (['cost_price', 'sale_price'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $trimmed = str_replace([',', ' '], '', trim($value));
                $merge[$field] = $trimmed === '' ? null : $trimmed;
            }
        }

        foreach (['name', 'details', 'notes', 'size'] as $field) {
            if ($this->has($field) && is_string($this->input($field)) && trim($this->input($field)) === '') {
                $merge[$field] = null;
            } elseif ($this->has($field) && is_string($this->input($field))) {
                $merge[$field] = trim($this->input($field));
            }
        }

        $quantity = $this->input('quantity');
        if (is_string($quantity)) {
            $merge['quantity'] = str_replace([',', ' '], '', trim($quantity));
        }

        $category = BookshopCategory::tryFrom((string) $this->input('category'));
        $size = $merge['size'] ?? $this->input('size');
        $gender = BookshopGender::tryFrom((string) ($this->input('gender') ?? ''));
        $type = BookshopUniformType::tryFrom((string) ($this->input('uniform_type') ?? ''));
        $quality = BookshopShoeQuality::tryFrom((string) ($this->input('quality') ?? ''));
        $school = BookshopSchool::query()->find($this->input('bookshop_school_id'));
        $schoolName = $school?->name;

        if ($category?->usesApparelSpecs()) {
            $parts = array_filter([
                filled($size) ? 'Size '.$size : null,
                $gender?->label(),
                $schoolName,
            ]);
            $merge['details'] = $parts !== [] ? implode(' · ', $parts) : null;
            $merge['school'] = $schoolName;
            $merge['bookshop_school_id'] = $school?->id;
            $merge['quality'] = null;

            if ($category === BookshopCategory::Sweater) {
                $merge['name'] = BookshopItem::sweaterName();
                $merge['uniform_type'] = null;
            }

            if ($category === BookshopCategory::Uniform) {
                $merge['uniform_type'] = $type?->value;
                $merge['name'] = BookshopItem::uniformName($type);
            }
        } elseif ($category?->usesShoeSpecs()) {
            $parts = array_filter([
                filled($size) ? 'Size '.$size : null,
                $gender?->label(),
                $quality?->label(),
            ]);
            $merge['details'] = $parts !== [] ? implode(' · ', $parts) : null;
            $merge['name'] = BookshopItem::shoesName();
            $merge['quality'] = $quality?->value;
            $merge['uniform_type'] = null;
            $merge['school'] = null;
            $merge['bookshop_school_id'] = null;
        } else {
            $merge['size'] = null;
            $merge['gender'] = null;
            $merge['uniform_type'] = null;
            $merge['quality'] = null;
            $merge['school'] = null;
            $merge['bookshop_school_id'] = null;
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /** @return array<string, mixed> */
    protected function bookshopItemRules(): array
    {
        $category = BookshopCategory::tryFrom((string) $this->input('category'));
        $apparel = $category?->usesApparelSpecs() ?? false;
        $shoes = $category?->usesShoeSpecs() ?? false;
        $sweater = $category === BookshopCategory::Sweater;
        $uniform = $category === BookshopCategory::Uniform;
        $hidesName = $category?->hidesName() ?? false;
        $needsGender = $category?->usesGender() ?? false;
        $needsSize = $category?->usesSize() ?? false;
        $gender = BookshopGender::tryFrom((string) ($this->input('gender') ?? ''));
        $allowedTypes = array_map(
            fn (BookshopUniformType $type) => $type->value,
            BookshopUniformType::forGender($gender),
        );

        return [
            'name' => [$hidesName ? 'nullable' : 'required', 'string', 'max:120'],
            'category' => ['required', Rule::enum(BookshopCategory::class)],
            'details' => ['nullable', 'string', 'max:120'],
            'size' => [$needsSize ? 'required' : 'nullable', 'string', 'max:40'],
            'gender' => [$needsGender ? 'required' : 'nullable', Rule::enum(BookshopGender::class)],
            'uniform_type' => array_values(array_filter([
                $uniform ? 'required' : 'nullable',
                Rule::enum(BookshopUniformType::class),
                $uniform ? Rule::in($allowedTypes) : null,
            ])),
            'quality' => [$shoes ? 'required' : 'nullable', Rule::enum(BookshopShoeQuality::class)],
            'school' => ['nullable', 'string', 'max:120'],
            'bookshop_school_id' => [$apparel ? 'required' : 'nullable', 'integer', Rule::exists('bookshop_schools', 'id')],
            'quantity' => ['required', 'integer', 'min:0', 'max:999999'],
            'cost_price' => ['nullable', 'numeric', 'min:0', 'max:999999999', 'decimal:0,2'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'max:999999999', 'decimal:0,2'],
            'notes' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }

    /** @return array<string, string> */
    protected function bookshopItemMessages(): array
    {
        return [
            'name.required' => 'Item ka naam likhein.',
            'category.required' => 'Category chunein: books, copies, uniform, sweater, shoes ya stationery.',
            'size.required' => 'Size likhein.',
            'gender.required' => 'Boys ya Girls chunein.',
            'uniform_type.required' => 'Uniform type chunein.',
            'uniform_type.enum' => 'Is gender ke liye sahi uniform type chunein.',
            'uniform_type.in' => 'Is gender ke liye sahi uniform type chunein.',
            'quality.required' => 'Normal ya High Quality chunein.',
            'bookshop_school_id.required' => 'School chunein.',
            'bookshop_school_id.exists' => 'Pehle Schools mein yeh school add karein.',
            'quantity.required' => 'Kitni quantity hai, woh likhein.',
            'quantity.integer' => 'Quantity poora number honi chahiye.',
            'image.image' => 'Sirf photo (JPG, PNG, WebP) upload karein.',
            'image.max' => 'Photo 10 MB se choti honi chahiye.',
        ];
    }
}
