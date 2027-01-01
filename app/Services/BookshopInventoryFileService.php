<?php

namespace App\Services;

use App\Enums\BookshopCategory;
use App\Enums\BookshopGender;
use App\Enums\BookshopShoeQuality;
use App\Enums\BookshopShoeSizeGroup;
use App\Enums\BookshopUniformType;
use App\Models\BookshopItem;
use App\Models\BookshopSchool;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookshopInventoryFileService
{
    /** @return list<string> */
    public function headers(): array
    {
        return [
            'category',
            'name',
            'class',
            'details',
            'size',
            'size_group',
            'gender',
            'uniform_type',
            'quality',
            'school',
            'quantity',
            'cost_price',
            'sale_price',
            'notes',
        ];
    }

    /** @return list<list<string>> */
    public function sampleRows(?string $category = null): array
    {
        $rows = [
            ['books', 'English Book', 'Class 5', '', '', '', '', '', '', '', '10', '180', '220', ''],
            ['copies', 'A4 Copy', '', '100 pages', '', '', '', '', '', '', '50', '40', '60', ''],
            ['uniform', '', '', '', '32', '', 'boys', 'shirt', '', 'Beaconhouse', '8', '400', '600', ''],
            ['sweater', '', '', '', '22', '', 'girls', '', '', 'Beaconhouse', '4', '1500', '1800', ''],
            ['shoes', '', '', '', '8', 'kids', 'boys', '', 'normal', '', '5', '800', '1200', ''],
            ['shoes', '', '', '', '4', 'adult', 'girls', '', 'high', '', '3', '1400', '1800', ''],
            ['stationery', 'Pencil Box', '', '', '', '', '', '', '', '', '20', '50', '80', ''],
        ];

        if ($category === null || $category === 'all') {
            return $rows;
        }

        return array_values(array_filter($rows, fn (array $row) => $row[0] === $category));
    }

    public function sampleCsv(?string $category = null): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $this->headers());
        foreach ($this->sampleRows($category) as $row) {
            fputcsv($handle, $row);
        }
        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        return $csv;
    }

    /**
     * @return array{created: int, restocked: int, failed: list<array{row: int, message: string}>}
     */
    public function import(UploadedFile $file, ?User $user): array
    {
        $path = $file->getRealPath();
        if ($path === false) {
            throw ValidationException::withMessages(['file' => 'Could not read the CSV file.']);
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw ValidationException::withMessages(['file' => 'Could not read the CSV file.']);
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);
            throw ValidationException::withMessages(['file' => 'The CSV file is empty.']);
        }

        $header = $this->normalizeHeader($header);
        $missing = array_diff(['category', 'quantity'], $header);
        if ($missing !== []) {
            fclose($handle);
            throw ValidationException::withMessages([
                'file' => 'CSV must include category and quantity columns. Download the sample file and try again.',
            ]);
        }

        $created = 0;
        $restocked = 0;
        $failed = [];
        $rowNumber = 1;

        while (($values = fgetcsv($handle)) !== false) {
            $rowNumber++;
            if ($this->rowIsEmpty($values)) {
                continue;
            }

            $row = $this->combineRow($header, $values);

            try {
                $result = DB::transaction(fn () => $this->importRow($row, $user));
                if ($result === 'restocked') {
                    $restocked++;
                } else {
                    $created++;
                }
            } catch (ValidationException $e) {
                $failed[] = [
                    'row' => $rowNumber,
                    'message' => collect($e->errors())->flatten()->first() ?: 'Invalid row.',
                ];
            }
        }

        fclose($handle);

        return compact('created', 'restocked', 'failed');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function report(array $filters): array
    {
        $q = trim((string) ($filters['q'] ?? ''));
        $category = (string) ($filters['category'] ?? 'all');
        $filter = (string) ($filters['filter'] ?? 'all');

        $items = BookshopItem::query()
            ->when($q !== '', function ($query) use ($q) {
                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q);
                $like = '%'.$escaped.'%';
                $query->where(function ($inner) use ($like) {
                    $inner->whereRaw("name LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("details LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("size LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("size_group LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("gender LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("uniform_type LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("quality LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("school LIKE ? ESCAPE '!'", [$like]);
                });
            })
            ->when($category !== 'all', fn ($query) => $query->where('category', $category))
            ->when($filter === 'low', fn ($query) => $query->where('quantity', '<=', 0)->where('is_active', true))
            ->when($filter === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        $stockValue = $items->reduce(function (float $sum, BookshopItem $item) {
            $price = $item->cost_price ?? $item->sale_price ?? 0;

            return $sum + ((float) $price * $item->quantity);
        }, 0.0);

        $categoryLabel = $category !== 'all'
            ? (BookshopCategory::tryFrom($category)?->label() ?? 'All categories')
            : 'All categories';

        return [
            'items' => $items,
            'q' => $q,
            'category' => $category,
            'filter' => $filter,
            'category_label' => $categoryLabel,
            'item_count' => $items->count(),
            'stock_count' => (int) $items->sum('quantity'),
            'out_of_stock' => $items->where('quantity', '<=', 0)->count(),
            'stock_value' => $stockValue,
            'generated_at' => now(),
        ];
    }

    /** @param  list<string|null>  $header */
    private function normalizeHeader(array $header): array
    {
        return array_map(function ($column) {
            $column = strtolower(trim((string) $column));
            $column = preg_replace('/^\xEF\xBB\xBF/', '', $column) ?? $column;

            return str_replace([' ', '-'], '_', $column);
        }, $header);
    }

    /** @param  list<string|null>  $values */
    private function rowIsEmpty(array $values): bool
    {
        return collect($values)->every(fn ($value) => trim((string) $value) === '');
    }

    /**
     * @param  list<string>  $header
     * @param  list<string|null>  $values
     * @return array<string, string>
     */
    private function combineRow(array $header, array $values): array
    {
        $row = [];
        foreach ($header as $index => $column) {
            if ($column === '') {
                continue;
            }
            $row[$column] = trim((string) ($values[$index] ?? ''));
        }

        return $row;
    }

    /** @param  array<string, string>  $row */
    private function importRow(array $row, ?User $user): string
    {
        $category = $this->resolveCategory($row['category'] ?? '');
        if (! $category) {
            throw ValidationException::withMessages(['category' => 'Select a valid category.']);
        }

        $quantity = $this->normalizeNumber($row['quantity'] ?? '');
        if ($quantity === null || ! preg_match('/^\d+$/', $quantity)) {
            throw ValidationException::withMessages(['quantity' => 'Enter the quantity.']);
        }

        $attributes = [
            'category' => $category->value,
            'name' => $row['name'] ?? '',
            'details' => $row['details'] ?? '',
            'size' => $row['size'] ?? '',
            'size_group' => $this->normalizeSizeGroup($row['size_group'] ?? ''),
            'gender' => $this->normalizeGender($row['gender'] ?? ''),
            'uniform_type' => $this->normalizeUniformType($row['uniform_type'] ?? ''),
            'quality' => $this->normalizeQuality($row['quality'] ?? ''),
            'quantity' => $quantity,
            'cost_price' => $this->normalizeMoney($row['cost_price'] ?? ''),
            'sale_price' => $this->normalizeMoney($row['sale_price'] ?? ''),
            'notes' => ($row['notes'] ?? '') !== '' ? $row['notes'] : null,
        ];

        if ($category->usesClass()) {
            $class = $row['class'] !== '' ? $row['class'] : ($row['details'] ?? '');
            $attributes['details'] = $this->normalizeClass($class);
            if (! in_array($attributes['details'], BookshopItem::bookClasses(), true)) {
                throw ValidationException::withMessages(['details' => 'Select a valid class.']);
            }
            if ($attributes['name'] === '') {
                throw ValidationException::withMessages(['name' => 'Enter the item name.']);
            }
        } elseif (! $category->hidesName() && $attributes['name'] === '') {
            throw ValidationException::withMessages(['name' => 'Enter the item name.']);
        }

        if ($category->usesApparelSpecs()) {
            $schoolName = $row['school'] ?? '';
            if ($schoolName === '') {
                throw ValidationException::withMessages(['school' => 'Select a school.']);
            }
            $school = BookshopSchool::query()->firstOrCreate(
                ['name' => $schoolName],
                ['is_active' => true],
            );
            $attributes['bookshop_school_id'] = $school->id;
            $attributes['school'] = $school->name;
        }

        $this->assertCategoryFields($category, $attributes);
        $prepared = $this->prepareAttributes($category, $attributes);

        $existing = $this->matchingStockItem($prepared);
        if ($existing) {
            $updates = [
                'quantity' => $existing->quantity + (int) $prepared['quantity'],
                'is_active' => true,
            ];
            if ($prepared['cost_price'] !== null) {
                $updates['cost_price'] = $prepared['cost_price'];
            }
            if ($prepared['sale_price'] !== null) {
                $updates['sale_price'] = $prepared['sale_price'];
            }
            $existing->update($updates);

            return 'restocked';
        }

        BookshopItem::create($prepared + [
            'is_active' => true,
            'created_by' => $user?->id,
        ]);

        return 'created';
    }

    private function resolveCategory(string $value): ?BookshopCategory
    {
        $value = strtolower(trim($value));

        return BookshopCategory::tryFrom($value)
            ?? collect(BookshopCategory::cases())->first(
                fn (BookshopCategory $category) => strtolower($category->label()) === $value
            );
    }

    private function normalizeGender(string $value): ?string
    {
        $value = strtolower(trim($value));

        return match ($value) {
            'boys', 'boy' => BookshopGender::Boys->value,
            'girls', 'girl' => BookshopGender::Girls->value,
            '' => null,
            default => $value,
        };
    }

    private function normalizeSizeGroup(string $value): ?string
    {
        $value = strtolower(trim($value));

        return $value === '' ? null : $value;
    }

    private function normalizeQuality(string $value): ?string
    {
        $value = strtolower(trim($value));

        return match ($value) {
            'normal' => BookshopShoeQuality::Normal->value,
            'high', 'high quality', 'high_quality' => BookshopShoeQuality::High->value,
            '' => null,
            default => $value,
        };
    }

    private function normalizeUniformType(string $value): ?string
    {
        $raw = strtolower(trim($value));
        if ($raw === '') {
            return null;
        }

        $slug = str_replace([' ', '-'], '_', $raw);
        if (BookshopUniformType::tryFrom($slug)) {
            return $slug;
        }

        foreach (BookshopUniformType::cases() as $type) {
            if (strtolower($type->label()) === $raw) {
                return $type->value;
            }
        }

        return $slug;
    }

    private function normalizeClass(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        if (in_array($value, BookshopItem::bookClasses(), true)) {
            return $value;
        }

        if (preg_match('/^(class\s*)?(\d{1,2})$/i', $value, $matches)) {
            return 'Class '.$matches[2];
        }

        foreach (BookshopItem::bookClasses() as $class) {
            if (strcasecmp($class, $value) === 0) {
                return $class;
            }
        }

        return $value;
    }

    private function normalizeNumber(string $value): ?string
    {
        $value = str_replace([',', ' '], '', trim($value));

        return $value === '' ? null : $value;
    }

    private function normalizeMoney(string $value): ?string
    {
        $value = $this->normalizeNumber($value);
        if ($value === null) {
            return null;
        }
        if (! is_numeric($value) || (float) $value < 0) {
            throw ValidationException::withMessages(['cost_price' => 'Enter a valid price.']);
        }

        return $value;
    }

    /** @param  array<string, mixed>  $attributes */
    private function assertCategoryFields(BookshopCategory $category, array $attributes): void
    {
        if ($category->usesGender() && ! BookshopGender::tryFrom((string) $attributes['gender'])) {
            throw ValidationException::withMessages(['gender' => 'Select Boys or Girls.']);
        }

        if ($category->usesApparelSpecs() && ! in_array((string) $attributes['size'], BookshopItem::numberedSizes(), true)) {
            throw ValidationException::withMessages(['size' => 'Select an even size from 16 to 50.']);
        }

        if ($category === BookshopCategory::Uniform) {
            $gender = BookshopGender::tryFrom((string) $attributes['gender']);
            $type = BookshopUniformType::tryFrom((string) $attributes['uniform_type']);
            $allowed = array_map(fn (BookshopUniformType $item) => $item->value, BookshopUniformType::forGender($gender));
            if (! $type || ! in_array($type->value, $allowed, true)) {
                throw ValidationException::withMessages(['uniform_type' => 'Select a valid uniform type for this gender.']);
            }
        }

        if ($category->usesShoeSpecs()) {
            if (! BookshopShoeSizeGroup::tryFrom((string) $attributes['size_group'])) {
                throw ValidationException::withMessages(['size_group' => 'Select Kids or Adult.']);
            }
            if (! in_array((string) $attributes['size'], BookshopItem::shoeSizes((string) $attributes['size_group']), true)) {
                throw ValidationException::withMessages(['size' => 'Select a valid size for Kids or Adult.']);
            }
            if (! BookshopShoeQuality::tryFrom((string) $attributes['quality'])) {
                throw ValidationException::withMessages(['quality' => 'Select Normal or High Quality.']);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function prepareAttributes(BookshopCategory $category, array $attributes): array
    {
        $gender = BookshopGender::tryFrom((string) ($attributes['gender'] ?? ''));
        $type = BookshopUniformType::tryFrom((string) ($attributes['uniform_type'] ?? ''));
        $quality = BookshopShoeQuality::tryFrom((string) ($attributes['quality'] ?? ''));
        $sizeGroup = BookshopShoeSizeGroup::tryFrom((string) ($attributes['size_group'] ?? ''));

        if ($category->usesApparelSpecs()) {
            $parts = array_filter([
                filled($attributes['size'] ?? null) ? 'Size '.$attributes['size'] : null,
                $gender?->label(),
                $attributes['school'] ?? null,
            ]);

            return [
                'name' => $category === BookshopCategory::Sweater
                    ? BookshopItem::sweaterName()
                    : BookshopItem::uniformName($type),
                'category' => $category->value,
                'details' => $parts !== [] ? implode(' · ', $parts) : null,
                'size' => $attributes['size'],
                'size_group' => null,
                'gender' => $gender?->value,
                'uniform_type' => $category === BookshopCategory::Uniform ? $type?->value : null,
                'quality' => null,
                'school' => $attributes['school'] ?? null,
                'bookshop_school_id' => $attributes['bookshop_school_id'] ?? null,
                'quantity' => (int) $attributes['quantity'],
                'cost_price' => $attributes['cost_price'],
                'sale_price' => $attributes['sale_price'],
                'notes' => $attributes['notes'],
            ];
        }

        if ($category->usesShoeSpecs()) {
            $parts = array_filter([
                filled($attributes['size'] ?? null)
                    ? trim(($sizeGroup?->label() ? $sizeGroup->label().' ' : '').'Size '.$attributes['size'])
                    : null,
                $gender?->label(),
                $quality?->label(),
            ]);

            return [
                'name' => BookshopItem::shoesName(),
                'category' => $category->value,
                'details' => $parts !== [] ? implode(' · ', $parts) : null,
                'size' => $attributes['size'],
                'size_group' => $sizeGroup?->value,
                'gender' => $gender?->value,
                'uniform_type' => null,
                'quality' => $quality?->value,
                'school' => null,
                'bookshop_school_id' => null,
                'quantity' => (int) $attributes['quantity'],
                'cost_price' => $attributes['cost_price'],
                'sale_price' => $attributes['sale_price'],
                'notes' => $attributes['notes'],
            ];
        }

        return [
            'name' => trim((string) $attributes['name']),
            'category' => $category->value,
            'details' => filled($attributes['details'] ?? null) ? $attributes['details'] : null,
            'size' => null,
            'size_group' => null,
            'gender' => null,
            'uniform_type' => null,
            'quality' => null,
            'school' => null,
            'bookshop_school_id' => null,
            'quantity' => (int) $attributes['quantity'],
            'cost_price' => $attributes['cost_price'],
            'sale_price' => $attributes['sale_price'],
            'notes' => $attributes['notes'],
        ];
    }

    /** @param  array<string, mixed>  $attributes */
    private function matchingStockItem(array $attributes): ?BookshopItem
    {
        $category = BookshopCategory::tryFrom((string) $attributes['category']);
        if (! $category) {
            return null;
        }

        if (! $category->usesSize()) {
            return BookshopItem::query()
                ->where('category', $category)
                ->where('name', $attributes['name'])
                ->where('details', $attributes['details'])
                ->orderBy('id')
                ->first();
        }

        $query = BookshopItem::query()
            ->where('category', $category)
            ->where('size', $attributes['size'])
            ->where('gender', $attributes['gender'])
            ->orderBy('id');

        if ($category->usesApparelSpecs()) {
            $query->where('bookshop_school_id', $attributes['bookshop_school_id']);
        }

        if ($category === BookshopCategory::Uniform) {
            $query->where('uniform_type', $attributes['uniform_type']);
        }

        if ($category === BookshopCategory::Shoes) {
            $query->where('quality', $attributes['quality'])->where('size_group', $attributes['size_group']);
        }

        return $query->first();
    }
}
