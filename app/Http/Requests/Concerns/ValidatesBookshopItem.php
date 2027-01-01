<?php

namespace App\Http\Requests\Concerns;

use App\Enums\BookshopCategory;
use App\Enums\BookshopGender;
use App\Enums\BookshopShoeQuality;
use App\Enums\BookshopShoeSizeGroup;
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
        $sizeGroup = BookshopShoeSizeGroup::tryFrom((string) ($this->input('size_group') ?? ''));
        $schoolId = $this->input('bookshop_school_id');
        $school = filled($schoolId) ? BookshopSchool::query()->find($schoolId) : null;
        $schoolName = $school?->name;

        if ($category?->usesApparelSpecs()) {
            $parts = array_filter([
                filled($size) ? 'Size '.$size : null,
                $gender?->label(),
                $schoolName,
            ]);
            $merge['details'] = $parts !== [] ? implode(' · ', $parts) : null;
            $merge['school'] = $schoolName;
            $merge['bookshop_school_id'] = $school?->id ?? (filled($schoolId) ? $schoolId : null);
            $merge['quality'] = null;
            $merge['size_group'] = null;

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
                filled($size) ? trim(($sizeGroup?->label() ? $sizeGroup->label().' ' : '').'Size '.$size) : null,
                $gender?->label(),
                $quality?->label(),
            ]);
            $merge['details'] = $parts !== [] ? implode(' · ', $parts) : null;
            $merge['name'] = BookshopItem::shoesName();
            $merge['quality'] = $quality?->value;
            $merge['size_group'] = $sizeGroup?->value;
            $merge['uniform_type'] = null;
            $merge['school'] = null;
            $merge['bookshop_school_id'] = null;
        } else {
            $merge['size'] = null;
            $merge['size_group'] = null;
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
        $uniform = $category === BookshopCategory::Uniform;
        $hidesName = $category?->hidesName() ?? false;
        $needsGender = $category?->usesGender() ?? false;
        $needsSize = $category?->usesSize() ?? false;
        $needsClass = $category?->usesClass() ?? false;
        $gender = BookshopGender::tryFrom((string) ($this->input('gender') ?? ''));
        $allowedTypes = array_map(
            fn (BookshopUniformType $type) => $type->value,
            BookshopUniformType::forGender($gender),
        );
        $allowedSizes = $shoes
            ? BookshopItem::shoeSizes((string) $this->input('size_group'))
            : BookshopItem::numberedSizes();

        return [
            'name' => [$hidesName ? 'nullable' : 'required', 'string', 'max:120'],
            'category' => ['required', Rule::enum(BookshopCategory::class)],
            'details' => array_values(array_filter([
                $needsClass ? 'required' : 'nullable',
                'string',
                'max:120',
                $needsClass ? Rule::in(BookshopItem::bookClasses()) : null,
            ])),
            'size' => array_values(array_filter([
                $needsSize ? 'required' : 'nullable',
                'string',
                'max:40',
                $needsSize ? Rule::in($allowedSizes) : null,
            ])),
            'size_group' => [$shoes ? 'required' : 'nullable', Rule::enum(BookshopShoeSizeGroup::class)],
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
        $category = BookshopCategory::tryFrom((string) $this->input('category'));
        $sized = $category?->usesSize() ?? false;
        $shoes = $category?->usesShoeSpecs() ?? false;

        return [
            'name.required' => 'Enter the item name.',
            'category.required' => 'Select a category.',
            'details.required' => 'Select a class.',
            'details.in' => 'Select a valid class.',
            'size.required' => $sized ? 'Select a size.' : 'Enter the size.',
            'size.in' => $shoes
                ? 'Select a valid size for Kids or Adult.'
                : 'Select an even size from 16 to 50.',
            'size_group.required' => 'Select Kids or Adult.',
            'size_group.enum' => 'Select Kids or Adult.',
            'gender.required' => 'Select Boys or Girls.',
            'uniform_type.required' => 'Select a uniform type.',
            'uniform_type.enum' => 'Select a valid uniform type for this gender.',
            'uniform_type.in' => 'Select a valid uniform type for this gender.',
            'quality.required' => 'Select Normal or High Quality.',
            'bookshop_school_id.required' => 'Select a school.',
            'bookshop_school_id.exists' => 'Add this school first.',
            'quantity.required' => 'Enter the quantity.',
            'quantity.integer' => 'Quantity must be a whole number.',
            'image.image' => 'Upload a JPG, PNG, or WebP photo.',
            'image.max' => 'Photo must be smaller than 10 MB.',
        ];
    }
}
