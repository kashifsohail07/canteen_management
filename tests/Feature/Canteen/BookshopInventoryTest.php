<?php

namespace Tests\Feature\Canteen;

use App\Enums\BookshopCategory;
use App\Models\BookshopItem;
use App\Models\BookshopSchool;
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
            ->assertSee('Sweater')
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
            'category' => BookshopCategory::Shoes->value,
            'gender' => 'boys',
            'quality' => 'normal',
            'size' => '32',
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
        $school = BookshopSchool::create(['name' => 'City School', 'is_active' => true]);

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Uniform->value,
            'size' => '32',
            'gender' => 'boys',
            'uniform_type' => 'shirt',
            'bookshop_school_id' => $school->id,
            'quantity' => '3',
            'next' => '1',
        ])->assertRedirect(route('bookshop-inventory.create'));
    }

    public function test_staff_can_add_multiple_schools(): void
    {
        $this->actingAs($this->staff)
            ->get(route('bookshop-schools.index'))
            ->assertOk()
            ->assertSee('Schools')
            ->assertSee('Add School');

        $this->actingAs($this->staff)->post(route('bookshop-schools.store'), [
            'name' => 'City School',
        ])->assertRedirect(route('bookshop-schools.index'));

        $this->actingAs($this->staff)->post(route('bookshop-schools.store'), [
            'name' => 'Beaconhouse',
        ])->assertRedirect(route('bookshop-schools.index'));

        $this->assertSame(2, BookshopSchool::count());
        $this->actingAs($this->staff)
            ->get(route('bookshop-schools.index'))
            ->assertOk()
            ->assertSee('City School')
            ->assertSee('Beaconhouse');

        $this->actingAs($this->staff)->post(route('bookshop-schools.store'), [
            'name' => 'City School',
        ])->assertSessionHasErrors('name');
    }

    public function test_staff_cannot_delete_school_but_admin_can(): void
    {
        $school = BookshopSchool::create(['name' => 'Old School', 'is_active' => true]);

        $this->actingAs($this->staff)
            ->delete(route('bookshop-schools.destroy', $school))
            ->assertForbidden();

        $this->assertSame(1, BookshopSchool::count());

        $this->actingAs($this->admin)
            ->delete(route('bookshop-schools.destroy', $school))
            ->assertRedirect(route('bookshop-schools.index'));

        $this->assertSame(0, BookshopSchool::count());
    }

    public function test_sweater_form_hides_name_and_asks_gender_then_size(): void
    {
        BookshopSchool::create(['name' => 'Beaconhouse', 'is_active' => true]);

        $html = $this->actingAs($this->staff)
            ->get(route('bookshop-inventory.create'))
            ->assertOk()
            ->assertSee('Sweater')
            ->assertSee('Gender')
            ->assertSee('Size')
            ->assertSee('School')
            ->assertSee('Beaconhouse')
            ->getContent();

        $genderPos = strpos($html, 'name="gender"');
        $sizePos = strpos($html, 'id="size"');
        $this->assertNotFalse($genderPos);
        $this->assertNotFalse($sizePos);
        $this->assertLessThan($sizePos, $genderPos);
    }

    public function test_sweater_and_uniform_need_size_gender_and_school_not_class(): void
    {
        $school = BookshopSchool::create(['name' => 'Beaconhouse', 'is_active' => true]);

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Sweater->value,
            'quantity' => '5',
        ])->assertSessionHasErrors(['size', 'gender', 'bookshop_school_id']);

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Sweater->value,
            'size' => '34',
            'gender' => 'girls',
            'bookshop_school_id' => $school->id,
            'details' => 'Class 6',
            'quantity' => '5',
            'sale_price' => '1800',
        ])->assertRedirect();

        $item = BookshopItem::sole();
        $this->assertSame(BookshopCategory::Sweater, $item->category);
        $this->assertSame('Sweater', $item->name);
        $this->assertSame('34', $item->size);
        $this->assertSame('girls', $item->gender->value);
        $this->assertSame('Beaconhouse', $item->school);
        $this->assertSame($school->id, $item->bookshop_school_id);
        $this->assertSame('Size 34 · Girls · Beaconhouse', $item->details);
        $this->assertSame('Size 34 · Girls · Beaconhouse', $item->specSummary());

        $this->actingAs($this->staff)
            ->get(route('bookshop-inventory.show', $item))
            ->assertOk()
            ->assertSee('Size')
            ->assertSee('34')
            ->assertSee('Girls')
            ->assertSee('Beaconhouse')
            ->assertDontSee('Class 6');

        $this->actingAs($this->staff)
            ->get(route('bookshop-inventory.index', ['q' => 'Beaconhouse']))
            ->assertOk()
            ->assertSee('Sweater');

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Uniform->value,
            'size' => '32',
            'gender' => 'boys',
            'uniform_type' => 'shirt',
            'bookshop_school_id' => $school->id,
            'quantity' => '8',
        ])->assertRedirect();

        $uniform = BookshopItem::query()->where('category', BookshopCategory::Uniform)->sole();
        $this->assertSame('Shirt', $uniform->name);
        $this->assertSame('shirt', $uniform->uniform_type->value);
        $this->assertSame('Beaconhouse', $uniform->school);
    }

    public function test_uniform_form_asks_gender_then_type_then_size(): void
    {
        BookshopSchool::create(['name' => 'Beaconhouse', 'is_active' => true]);

        $html = $this->actingAs($this->staff)
            ->get(route('bookshop-inventory.create'))
            ->assertOk()
            ->assertSee('Shirt')
            ->assertSee('Pant')
            ->assertSee('Skirt')
            ->assertSee('Blouse Full Sleeves')
            ->assertSee('Blouse Half Sleeves')
            ->assertSee('Shalwar')
            ->assertSee('Scarf Small')
            ->assertSee('Scarf Large')
            ->assertSee('Dupatta')
            ->assertSee('Dupatta Piping')
            ->assertDontSee('>Blouse<', false)
            ->assertDontSee('>Full Sleeves<', false)
            ->assertDontSee('>Half Sleeves<', false)
            ->getContent();

        $genderPos = strpos($html, 'name="gender"');
        $typePos = strpos($html, 'name="uniform_type"');
        $sizePos = strpos($html, 'id="size"');
        $this->assertNotFalse($genderPos);
        $this->assertNotFalse($typePos);
        $this->assertNotFalse($sizePos);
        $this->assertLessThan($typePos, $genderPos);
        $this->assertLessThan($sizePos, $typePos);
    }

    public function test_uniform_type_must_match_gender(): void
    {
        $school = BookshopSchool::create(['name' => 'Beaconhouse', 'is_active' => true]);

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Uniform->value,
            'quantity' => '4',
        ])->assertSessionHasErrors(['size', 'gender', 'uniform_type', 'bookshop_school_id']);

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Uniform->value,
            'size' => '28',
            'gender' => 'boys',
            'uniform_type' => 'skirt',
            'bookshop_school_id' => $school->id,
            'quantity' => '4',
        ])->assertSessionHasErrors('uniform_type');

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Uniform->value,
            'size' => '28',
            'gender' => 'girls',
            'uniform_type' => 'blouse',
            'bookshop_school_id' => $school->id,
            'quantity' => '4',
        ])->assertSessionHasErrors('uniform_type');

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Uniform->value,
            'size' => '28',
            'gender' => 'girls',
            'uniform_type' => 'dupatta_piping',
            'bookshop_school_id' => $school->id,
            'quantity' => '6',
            'sale_price' => '900',
        ])->assertRedirect();

        $item = BookshopItem::sole();
        $this->assertSame('Dupatta Piping', $item->name);
        $this->assertSame('dupatta_piping', $item->uniform_type->value);
        $this->assertSame('girls', $item->gender->value);

        $this->actingAs($this->staff)
            ->get(route('bookshop-inventory.show', $item))
            ->assertOk()
            ->assertSee('Dupatta Piping')
            ->assertSee('Girls')
            ->assertSee('Beaconhouse');
    }

    public function test_shoes_need_gender_quality_and_size(): void
    {
        $html = $this->actingAs($this->staff)
            ->get(route('bookshop-inventory.create'))
            ->assertOk()
            ->assertSee('Normal')
            ->assertSee('High Quality')
            ->getContent();

        $genderPos = strpos($html, 'name="gender"');
        $qualityPos = strpos($html, 'name="quality"');
        $sizePos = strpos($html, 'id="size"');
        $this->assertNotFalse($genderPos);
        $this->assertNotFalse($qualityPos);
        $this->assertNotFalse($sizePos);
        $this->assertLessThan($qualityPos, $genderPos);
        $this->assertLessThan($sizePos, $qualityPos);

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Shoes->value,
            'quantity' => '5',
        ])->assertSessionHasErrors(['gender', 'quality', 'size']);

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Shoes->value,
            'gender' => 'girls',
            'quality' => 'high',
            'size' => '34',
            'quantity' => '5',
            'sale_price' => '1500',
        ])->assertRedirect();

        $item = BookshopItem::sole();
        $this->assertSame('Shoes', $item->name);
        $this->assertSame('girls', $item->gender->value);
        $this->assertSame('high', $item->quality->value);
        $this->assertSame('34', $item->size);
        $this->assertSame('Size 34 · Girls · High Quality', $item->specSummary());

        $this->actingAs($this->staff)
            ->get(route('bookshop-inventory.show', $item))
            ->assertOk()
            ->assertSee('Shoes')
            ->assertSee('Girls')
            ->assertSee('High Quality')
            ->assertSee('34');
    }
}
