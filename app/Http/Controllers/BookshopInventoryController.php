<?php

namespace App\Http\Controllers;

use App\Enums\BookshopCategory;
use App\Http\Requests\StoreBookshopItemRequest;
use App\Http\Requests\UpdateBookshopItemRequest;
use App\Models\BookshopItem;
use App\Models\BookshopSchool;
use App\Services\ImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BookshopInventoryController extends Controller
{
    public function __construct(private ImageService $images) {}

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

    public function create(): View
    {
        Gate::authorize('create', BookshopItem::class);

        return view('bookshop.create', [
            'categories' => BookshopCategory::cases(),
            'schools' => BookshopSchool::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(StoreBookshopItemRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $imagePath = null;

        if ($request->hasFile('image')) {
            $imagePath = $this->images->store($request->file('image'), 'bookshop/'.now()->format('Y/m'), 'image');
        }

        try {
            $item = BookshopItem::create($this->itemAttributes($data) + [
                'image_path' => $imagePath,
                'is_active' => true,
                'created_by' => $request->user()?->id,
            ]);
        } catch (Throwable $e) {
            $this->images->delete($imagePath);
            throw $e;
        }

        $message = "Inventory add: {$item->name}";

        if ($request->boolean('next')) {
            return redirect()
                ->route('bookshop-inventory.create')
                ->with('success', $message.' — agla item add karein.');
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

        return redirect()->route('bookshop-inventory.show', $bookshopItem)->with('success', 'Item update ho gaya.');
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
            ->with('success', "Item \"{$name}\" delete ho gaya.");
    }

    /** @param  array<string, mixed>  $data */
    private function itemAttributes(array $data): array
    {
        return [
            'name' => trim($data['name']),
            'category' => $data['category'],
            'details' => $data['details'] ?? null,
            'size' => $data['size'] ?? null,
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
        abort_unless($this->images->exists($bookshopItem->image_path), 404, 'Is item ki photo maujood nahi.');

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
