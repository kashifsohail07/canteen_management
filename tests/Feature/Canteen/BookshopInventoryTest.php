<?php

namespace Tests\Feature\Canteen;

use App\Enums\BookshopCategory;
use App\Models\BookshopItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\SeedsCanteenBasics;
use Tests\TestCase;

class BookshopInventoryTest extends TestCase
{
    use RefreshDatabase, SeedsCanteenBasics;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seedCanteenBasics();
    }

    public function test_inventory_page_is_named_bookshop_inventory(): void
    {
        $this->actingAs($this->staff)
            ->get(route('bookshop-inventory.index'))
            ->assertOk()
            ->assertSee('Bookshop Inventory')
            ->assertSee('Books')
            ->assertSee('Copies')
            ->assertSee('Uniform')
            ->assertSee('Shoes')
            ->assertSee('Stationery');
    }

    public function test_staff_can_add_an_item_with_a_photo(): void
    {
        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'name' => 'English Book Class 5',
            'category' => BookshopCategory::Books->value,
            'details' => 'Class 5',
            'quantity' => '24',
            'cost_price' => '180',
            'sale_price' => '220',
            'image' => UploadedFile::fake()->image('book.jpg', 800, 600),
        ])->assertRedirect();

        $item = BookshopItem::sole();
        $this->assertSame('English Book Class 5', $item->name);
        $this->assertSame(BookshopCategory::Books, $item->category);
        $this->assertSame(24, $item->quantity);
        $this->assertNotNull($item->image_path);
        $this->assertStringStartsWith('bookshop/', $item->image_path);
        Storage::disk('local')->assertExists($item->image_path);

        $this->actingAs($this->staff)
            ->get(route('bookshop-inventory.show', $item))
            ->assertOk()
            ->assertSee('English Book Class 5')
            ->assertSee('Class 5')
            ->assertSee('Cost price')
            ->assertSee('Show cost price', false)
            ->assertSee('••••');
    }

    public function test_item_can_be_saved_without_a_photo(): void
    {
        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'name' => 'A4 Copy',
            'category' => BookshopCategory::Copies->value,
            'quantity' => '50',
        ])->assertRedirect();

        $item = BookshopItem::sole();
        $this->assertNull($item->image_path);
        $this->actingAs($this->staff)
            ->get(route('bookshop-inventory.image', $item))
            ->assertNotFound();
    }

    public function test_authenticated_user_can_view_item_photo_guest_cannot(): void
    {
        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'name' => 'School shoes',
            'category' => BookshopCategory::Shoes->value,
            'quantity' => '8',
            'image' => UploadedFile::fake()->image('shoes.png'),
        ])->assertRedirect();

        $item = BookshopItem::sole();

        $response = $this->actingAs($this->staff)->get(route('bookshop-inventory.image', $item));
        $response->assertOk();
        $this->assertStringContainsString('image/', (string) $response->headers->get('Content-Type'));

        auth()->logout();
        $this->get(route('bookshop-inventory.image', $item))->assertRedirect(route('login'));
    }

    public function test_non_image_upload_is_rejected(): void
    {
        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'name' => 'Pencil box',
            'category' => BookshopCategory::Stationery->value,
            'quantity' => '10',
            'image' => UploadedFile::fake()->create('notes.pdf', 40, 'application/pdf'),
        ])->assertSessionHasErrors('image');

        $this->assertSame(0, BookshopItem::count());
    }

    public function test_category_filter_and_search(): void
    {
        BookshopItem::create([
            'name' => 'White shirt',
            'category' => BookshopCategory::Uniform,
            'quantity' => 12,
            'is_active' => true,
        ]);
        BookshopItem::create([
            'name' => 'Maths book',
            'category' => BookshopCategory::Books,
            'quantity' => 4,
            'is_active' => true,
        ]);

        $this->actingAs($this->staff)
            ->get(route('bookshop-inventory.index', ['category' => 'uniform']))
            ->assertOk()
            ->assertSee('White shirt')
            ->assertDontSee('Maths book');

        $this->actingAs($this->staff)
            ->get(route('bookshop-inventory.index', ['q' => 'Maths']))
            ->assertOk()
            ->assertSee('Maths book')
            ->assertDontSee('White shirt');
    }

    public function test_photo_can_be_replaced_and_old_file_removed(): void
    {
        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'name' => 'Geometry box',
            'category' => BookshopCategory::Stationery->value,
            'quantity' => '6',
            'image' => UploadedFile::fake()->image('old.jpg'),
        ])->assertRedirect();

        $item = BookshopItem::sole();
        $old = $item->image_path;

        $this->actingAs($this->staff)->put(route('bookshop-inventory.update', $item), [
            'name' => 'Geometry box',
            'category' => BookshopCategory::Stationery->value,
            'quantity' => '6',
            'is_active' => '1',
            'image' => UploadedFile::fake()->image('new.png'),
        ])->assertRedirect(route('bookshop-inventory.show', $item));

        $item->refresh();
        $this->assertNotSame($old, $item->image_path);
        Storage::disk('local')->assertMissing($old);
        Storage::disk('local')->assertExists($item->image_path);
    }

    public function test_staff_cannot_delete_but_admin_can(): void
    {
        $item = BookshopItem::create([
            'name' => 'Old copy',
            'category' => BookshopCategory::Copies,
            'quantity' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($this->staff)
            ->delete(route('bookshop-inventory.destroy', $item))
            ->assertForbidden();

        $this->assertSame(1, BookshopItem::count());

        $this->actingAs($this->admin)
            ->delete(route('bookshop-inventory.destroy', $item))
            ->assertRedirect(route('bookshop-inventory.index'));

        $this->assertSame(0, BookshopItem::count());
    }

    public function test_save_and_next_returns_to_add_form(): void
    {
        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'name' => 'Blue uniform',
            'category' => BookshopCategory::Uniform->value,
            'quantity' => '3',
            'next' => '1',
        ])->assertRedirect(route('bookshop-inventory.create'));
    }
}
