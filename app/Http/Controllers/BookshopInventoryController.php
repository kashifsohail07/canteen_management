<?php

namespace App\Http\Controllers;

use App\Enums\BookshopCategory;
use App\Enums\BookshopGender;
use App\Enums\BookshopShoeQuality;
use App\Enums\BookshopShoeSizeGroup;
use App\Enums\BookshopUniformType;
use App\Http\Requests\StoreBookshopItemRequest;
use App\Http\Requests\UpdateBookshopItemRequest;
use App\Models\BookshopItem;
use App\Models\BookshopSchool;
use App\Services\BookshopInventoryFileService;
use App\Services\ImageService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BookshopInventoryController extends Controller
{
    public function __construct(
        private ImageService $images,
        private BookshopInventoryFileService $files,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', BookshopItem::class);

        $q = trim((string) $request->query('q', ''));
        $category = (string) $request->query('category', 'all');
        $filter = (string) $request->query('filter', 'all');

        $validCategories = array_column(BookshopCategory::cases(), 'value');
        if ($category !== 'all' && ! in_array($category, $validCategories, true)) {
            $category = 'all';
        }

        $query = BookshopItem::query()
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
            ->orderBy('name');

        $itemCount = BookshopItem::where('is_active', true)->count();
        $stockCount = (int) BookshopItem::where('is_active', true)->sum('quantity');
        $outOfStock = BookshopItem::where('is_active', true)->where('quantity', '<=', 0)->count();

        return view('bookshop.index', [
            'items' => $query->paginate(40)->withQueryString(),
            'q' => $q,
            'category' => $category,
            'filter' => $filter,
            'categories' => BookshopCategory::cases(),
            'itemCount' => $itemCount,
            'stockCount' => $stockCount,
            'outOfStock' => $outOfStock,
        ]);
    }

    public function sample(Request $request): StreamedResponse
    {
        Gate::authorize('create', BookshopItem::class);

        $category = (string) $request->query('category', 'all');
        $valid = array_column(BookshopCategory::cases(), 'value');
        if ($category !== 'all' && ! in_array($category, $valid, true)) {
            $category = 'all';
        }

        $filename = $category === 'all'
            ? 'bookshop-inventory-sample.csv'
            : 'bookshop-'.$category.'-sample.csv';

        return response()->streamDownload(function () use ($category) {
            echo $this->files->sampleCsv($category === 'all' ? null : $category);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function importForm(): View
    {
        Gate::authorize('create', BookshopItem::class);

        return view('bookshop.import', [
            'categories' => BookshopCategory::cases(),
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        Gate::authorize('create', BookshopItem::class);

        $request->validate([
            'file' => [
                'required',
                'file',
                'max:2048',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $ext = strtolower((string) $value?->getClientOriginalExtension());
                    if (! in_array($ext, ['csv', 'txt'], true)) {
                        $fail('Upload a CSV file.');
                    }
                },
            ],
        ], [
            'file.required' => 'Choose a CSV file.',
            'file.max' => 'CSV file must be smaller than 2 MB.',
        ]);

        $result = $this->files->import($request->file('file'), $request->user());
        $parts = [];
        if ($result['created'] > 0) {
            $parts[] = $result['created'].' added';
        }
        if ($result['restocked'] > 0) {
            $parts[] = $result['restocked'].' restocked';
        }
        if ($result['failed'] !== []) {
            $parts[] = count($result['failed']).' failed';
        }

        $message = $parts !== []
            ? 'CSV import complete: '.implode(', ', $parts).'.'
            : 'No rows were imported.';

        return redirect()
            ->route('bookshop-inventory.import')
            ->with('success', $message)
            ->with('import_failed', $result['failed']);
    }

    public function report(Request $request): Response
    {
        Gate::authorize('viewAny', BookshopItem::class);

        $category = (string) $request->query('category', 'all');
        $valid = array_column(BookshopCategory::cases(), 'value');
        if ($category !== 'all' && ! in_array($category, $valid, true)) {
            $category = 'all';
        }

        $data = $this->files->report([
            'q' => $request->query('q', ''),
            'category' => $category,
            'filter' => $request->query('filter', 'all'),
        ]);

        $name = 'bookshop-inventory-'.now()->toDateString();

        return Pdf::loadView('bookshop.pdf.inventory', $data)
            ->setPaper('a4', 'landscape')
            ->download($name.'.pdf');
    }

    public function create(): View
    {
        Gate::authorize('create', BookshopItem::class);

        return view('bookshop.create', [
            'categories' => BookshopCategory::cases(),
            'schools' => BookshopSchool::query()->where('is_active', true)->orderBy('name')->get(),
            'defaultSchoolId' => BookshopItem::query()
                ->whereNotNull('bookshop_school_id')
                ->latest('id')
                ->value('bookshop_school_id'),
        ]);
    }

    public function store(StoreBookshopItemRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $imagePath = null;

        if ($request->hasFile('image')) {
            $imagePath = $this->images->store($request->file('image'), 'bookshop/'.now()->format('Y/m'), 'image');
        }

        $attributes = $this->itemAttributes($data);
        $addedQty = (int) $attributes['quantity'];
        $restocked = false;
        $replacedStock = false;

        try {
            $item = DB::transaction(function () use ($attributes, $imagePath, $addedQty, $request, &$restocked, &$replacedStock) {
                $existing = $this->matchingStockItem($attributes, lock: true);

                if ($existing) {
                    $restocked = true;
                    $postedId = (int) ($request->input('existing_item_id') ?: $request->input('sweater_item_id'));
                    $replacedStock = $postedId === (int) $existing->id;
                    $updates = [
                        'quantity' => $replacedStock ? $addedQty : $existing->quantity + $addedQty,
                        'is_active' => true,
                    ];

                    if ($attributes['cost_price'] !== null) {
                        $updates['cost_price'] = $attributes['cost_price'];
                    }
                    if ($attributes['sale_price'] !== null) {
                        $updates['sale_price'] = $attributes['sale_price'];
                    }
                    if (filled($attributes['notes'])) {
                        $updates['notes'] = $attributes['notes'];
                    }
                    if ($imagePath) {
                        $updates['image_path'] = $imagePath;
                    }

                    $oldPath = $existing->image_path;
                    $existing->update($updates);

                    if ($imagePath && $oldPath && $oldPath !== $imagePath) {
                        $this->images->delete($oldPath);
                    }

                    return $existing->refresh();
                }

                return BookshopItem::create($attributes + [
                    'image_path' => $imagePath,
                    'is_active' => true,
                    'created_by' => $request->user()?->id,
                ]);
            });
        } catch (Throwable $e) {
            $this->images->delete($imagePath);
            throw $e;
        }

        $sizeLabel = $item->usesShoeSpecs() && $item->size_group
            ? strtolower($item->size_group->label()).' size '.$item->size
            : 'size '.$item->size;

        $message = $restocked
            ? ($replacedStock
                ? "{$item->name} {$sizeLabel} updated. Quantity is now {$item->quantity} pcs."
                : "{$item->name} {$sizeLabel} restocked by {$addedQty}. Quantity is now {$item->quantity} pcs.")
            : "Item added: {$item->name}";

        if ($request->boolean('next')) {
            return redirect()
                ->route('bookshop-inventory.create')
                ->with('success', $message.' Add the next item.');
        }

        return redirect()->route('bookshop-inventory.show', $item)->with('success', $message);
    }

    public function show(BookshopItem $bookshopItem): View
    {
        Gate::authorize('view', $bookshopItem);

        return view('bookshop.show', [
            'item' => $bookshopItem,
            'isAdmin' => (bool) request()->user()?->isAdmin(),
        ]);
    }

    public function edit(BookshopItem $bookshopItem): View
    {
        Gate::authorize('update', $bookshopItem);

        return view('bookshop.edit', [
            'item' => $bookshopItem,
            'categories' => BookshopCategory::cases(),
            'schools' => BookshopSchool::query()->where('is_active', true)->orderBy('name')->get(),
            'isAdmin' => (bool) request()->user()?->isAdmin(),
        ]);
    }

    public function update(UpdateBookshopItemRequest $request, BookshopItem $bookshopItem): RedirectResponse
    {
        $data = $request->validated();
        $oldPath = $bookshopItem->image_path;
        $newPath = $oldPath;

        if ($request->hasFile('image')) {
            $newPath = $this->images->store($request->file('image'), 'bookshop/'.now()->format('Y/m'), 'image');
        } elseif ($request->boolean('remove_image')) {
            $newPath = null;
        }

        try {
            $bookshopItem->update($this->itemAttributes($data) + [
                'image_path' => $newPath,
                'is_active' => $request->boolean('is_active'),
            ]);
        } catch (Throwable $e) {
            if ($newPath && $newPath !== $oldPath) {
                $this->images->delete($newPath);
            }
            throw $e;
        }

        if ($oldPath && $oldPath !== $newPath) {
            $this->images->delete($oldPath);
        }

        return redirect()->route('bookshop-inventory.show', $bookshopItem)->with('success', 'Item updated.');
    }

    public function destroy(BookshopItem $bookshopItem): RedirectResponse
    {
        Gate::authorize('delete', $bookshopItem);

        $name = $bookshopItem->name;
        $path = $bookshopItem->image_path;
        $bookshopItem->delete();
        $this->images->delete($path);

        return redirect()
            ->route('bookshop-inventory.index')
            ->with('success', "Item \"{$name}\" deleted.");
    }

    public function sweaterStock(Request $request): JsonResponse
    {
        $request->merge(['category' => BookshopCategory::Sweater->value]);

        return $this->itemStock($request);
    }

    public function itemStock(Request $request): JsonResponse
    {
        Gate::authorize('create', BookshopItem::class);

        $category = BookshopCategory::tryFrom((string) $request->input('category'));
        $apparel = $category?->usesApparelSpecs() ?? false;
        $uniform = $category === BookshopCategory::Uniform;
        $shoes = $category?->usesShoeSpecs() ?? false;

        $allowedSizes = $shoes
            ? BookshopItem::shoeSizes((string) $request->input('size_group'))
            : BookshopItem::numberedSizes();

        $data = $request->validate([
            'category' => ['required', Rule::in([
                BookshopCategory::Sweater->value,
                BookshopCategory::Uniform->value,
                BookshopCategory::Shoes->value,
            ])],
            'size' => ['required', 'string', Rule::in($allowedSizes)],
            'size_group' => [$shoes ? 'required' : 'nullable', Rule::enum(BookshopShoeSizeGroup::class)],
            'gender' => ['required', Rule::enum(BookshopGender::class)],
            'bookshop_school_id' => [$apparel ? 'required' : 'nullable', 'integer', 'exists:bookshop_schools,id'],
            'uniform_type' => [$uniform ? 'required' : 'nullable', Rule::enum(BookshopUniformType::class)],
            'quality' => [$shoes ? 'required' : 'nullable', Rule::enum(BookshopShoeQuality::class)],
        ]);

        $item = $this->matchingStockItem([
            'category' => $data['category'],
            'size' => $data['size'],
            'size_group' => $data['size_group'] ?? null,
            'gender' => $data['gender'],
            'bookshop_school_id' => $data['bookshop_school_id'] ?? null,
            'uniform_type' => $data['uniform_type'] ?? null,
            'quality' => $data['quality'] ?? null,
        ]);

        if (! $item) {
            return response()->json(['found' => false]);
        }

        return response()->json([
            'found' => true,
            'id' => $item->id,
            'quantity' => $item->quantity,
            'cost_price' => $this->plainMoney($item->cost_price),
            'sale_price' => $this->plainMoney($item->sale_price),
        ]);
    }

    /** @param  array<string, mixed>  $attributes */
    private function matchingStockItem(array $attributes, bool $lock = false): ?BookshopItem
    {
        $category = $attributes['category'] instanceof BookshopCategory
            ? $attributes['category']
            : BookshopCategory::tryFrom((string) $attributes['category']);

        if (! $category?->usesSize()) {
            return null;
        }

        $gender = $attributes['gender'] instanceof BookshopGender
            ? $attributes['gender']->value
            : $attributes['gender'];

        $query = BookshopItem::query()
            ->where('category', $category)
            ->where('size', $attributes['size'])
            ->where('gender', $gender)
            ->orderBy('id');

        if ($category->usesApparelSpecs()) {
            $query->where('bookshop_school_id', $attributes['bookshop_school_id']);
        }

        if ($category === BookshopCategory::Uniform) {
            $type = $attributes['uniform_type'] instanceof BookshopUniformType
                ? $attributes['uniform_type']->value
                : $attributes['uniform_type'];
            $query->where('uniform_type', $type);
        }

        if ($category === BookshopCategory::Shoes) {
            $quality = $attributes['quality'] instanceof BookshopShoeQuality
                ? $attributes['quality']->value
                : $attributes['quality'];
            $sizeGroup = $attributes['size_group'] instanceof BookshopShoeSizeGroup
                ? $attributes['size_group']->value
                : $attributes['size_group'];
            $query->where('quality', $quality)->where('size_group', $sizeGroup);
        }

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    private function plainMoney(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $normalized = number_format((float) $value, 2, '.', '');

        return str_ends_with($normalized, '.00')
            ? (string) (int) $normalized
            : rtrim(rtrim($normalized, '0'), '.');
    }

    /** @param  array<string, mixed>  $data */
    private function itemAttributes(array $data): array
    {
        return [
            'name' => trim($data['name']),
            'category' => $data['category'],
            'details' => $data['details'] ?? null,
            'size' => $data['size'] ?? null,
            'size_group' => $data['size_group'] ?? null,
            'gender' => $data['gender'] ?? null,
            'uniform_type' => $data['uniform_type'] ?? null,
            'quality' => $data['quality'] ?? null,
            'school' => $data['school'] ?? null,
            'bookshop_school_id' => $data['bookshop_school_id'] ?? null,
            'quantity' => (int) $data['quantity'],
            'cost_price' => $data['cost_price'] ?? null,
            'sale_price' => $data['sale_price'] ?? null,
            'notes' => $data['notes'] ?? null,
        ];
    }

    /** Stream the private item photo (login required). */
    public function image(BookshopItem $bookshopItem): StreamedResponse
    {
        Gate::authorize('view', $bookshopItem);
        abort_unless($this->images->exists($bookshopItem->image_path), 404, 'This item has no photo.');

        return Storage::disk(ImageService::DISK)->response(
            $bookshopItem->image_path,
            'item-'.$bookshopItem->id.'.'.pathinfo($bookshopItem->image_path, PATHINFO_EXTENSION),
            [
                'Cache-Control' => 'private, max-age=3600',
                'X-Content-Type-Options' => 'nosniff',
            ],
            'inline',
        );
    }
}
