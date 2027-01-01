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
            ->assertSee('Stationery')
            ->assertSee('Sample CSV')
            ->assertSee('Import CSV')
            ->assertSee('PDF Report');
    }

    public function test_staff_can_download_csv_sample_and_pdf_report(): void
    {
        BookshopItem::create([
            'name' => 'English Book',
            'category' => BookshopCategory::Books,
            'details' => 'Class 5',
            'quantity' => 6,
            'cost_price' => 180,
            'sale_price' => 220,
            'is_active' => true,
        ]);

        $sample = $this->actingAs($this->staff)
            ->get(route('bookshop-inventory.sample'))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('category,name,class,details,size,size_group,gender,uniform_type,quality,school,quantity,cost_price,sale_price,notes', $sample);
        $booksSample = $this->actingAs($this->staff)
            ->get(route('bookshop-inventory.sample', ['category' => 'books']))
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString('English Book', $booksSample);
        $this->assertStringContainsString('Class 5', $booksSample);
        $this->assertStringNotContainsString('sweater', $booksSample);
        $this->assertStringContainsString('English Book', $sample);
        $this->assertStringContainsString('kids', $sample);
        $this->assertStringContainsString('adult', $sample);
        $this->assertStringContainsString('Beaconhouse', $sample);

        $pdf = $this->actingAs($this->staff)
            ->get(route('bookshop-inventory.report'))
            ->assertOk();

        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        auth()->logout();
        $this->get(route('bookshop-inventory.sample'))->assertRedirect(route('login'));
        $this->get(route('bookshop-inventory.report'))->assertRedirect(route('login'));
    }

    public function test_staff_can_import_inventory_from_csv_sample(): void
    {
        $csv = implode("\n", [
            'category,name,class,details,size,size_group,gender,uniform_type,quality,school,quantity,cost_price,sale_price,notes',
            'books,English Book,Class 5,,,,,,,10,180,220,',
            'uniform,,,,32,,boys,shirt,,Beaconhouse,8,400,600,',
            'sweater,,,,22,,girls,,,Beaconhouse,4,1500,1800,',
            'shoes,,,,8,kids,boys,,normal,,5,800,1200,',
            'shoes,,,,4,adult,girls,,high,,3,1400,1800,',
            'stationery,Pencil Box,,,,,,,,20,50,80,',
        ]);

        $this->actingAs($this->staff)
            ->post(route('bookshop-inventory.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('stock.csv', $csv),
            ])
            ->assertRedirect(route('bookshop-inventory.import'))
            ->assertSessionHas('success');

        $this->assertSame(6, BookshopItem::count());
        $this->assertSame('Class 5', BookshopItem::query()->where('category', BookshopCategory::Books)->sole()->details);
        $this->assertSame('Shirt', BookshopItem::query()->where('category', BookshopCategory::Uniform)->sole()->name);
        $this->assertSame('Beaconhouse', BookshopItem::query()->where('category', BookshopCategory::Sweater)->sole()->school);
        $this->assertSame(2, BookshopItem::query()->where('category', BookshopCategory::Shoes)->count());

        $this->actingAs($this->staff)
            ->post(route('bookshop-inventory.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('restock.csv', implode("\n", [
                    'category,name,class,details,size,size_group,gender,uniform_type,quality,school,quantity,cost_price,sale_price,notes',
                    'sweater,,,,22,,girls,,,Beaconhouse,3,1500,1900,',
                ])),
            ])
            ->assertRedirect(route('bookshop-inventory.import'));

        $this->assertSame(7, BookshopItem::query()->where('category', BookshopCategory::Sweater)->sole()->quantity);
        $this->assertSame(6, BookshopItem::count());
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
            ->assertSee('Class')
            ->assertSee('Class 5')
            ->assertSee('Cost price')
            ->assertSee('Show cost price', false)
            ->assertSee('••••');
    }

    public function test_books_need_a_class_from_the_dropdown(): void
    {
        $html = $this->actingAs($this->staff)
            ->get(route('bookshop-inventory.create'))
            ->assertOk()
            ->assertSee('Select class')
            ->assertSee('Mont Beginners')
            ->assertSee('Mont Advance')
            ->assertSee('Prep')
            ->assertSee('Class 1')
            ->assertSee('Class 12')
            ->getContent();

        $this->assertStringContainsString('id="book_class"', $html);

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'name' => 'English Book',
            'category' => BookshopCategory::Books->value,
            'quantity' => '4',
        ])->assertSessionHasErrors('details');

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'name' => 'English Book',
            'category' => BookshopCategory::Books->value,
            'details' => 'Class 13',
            'quantity' => '4',
        ])->assertSessionHasErrors('details');

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'name' => 'English Book',
            'category' => BookshopCategory::Books->value,
            'details' => 'Mont Beginners',
            'quantity' => '4',
            'sale_price' => '250',
        ])->assertRedirect();

        $item = BookshopItem::sole();
        $this->assertSame('Mont Beginners', $item->details);
        $this->assertSame('Mont Beginners', $item->specSummary());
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
            'size_group' => 'kids',
            'size' => '8',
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
        $this->assertStringContainsString('value="16"', $html);
        $this->assertStringContainsString('value="18"', $html);
        $this->assertStringContainsString('value="50"', $html);
        $this->assertStringNotContainsString('value="17"', $html);
        $this->assertStringContainsString('Select size', $html);

        $this->actingAs($this->staff)
            ->get(route('bookshop-inventory.create'))
            ->assertOk()
            ->assertSee('Save Item')
            ->assertDontSee('Save & Next');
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
            'category' => BookshopCategory::Sweater->value,
            'size' => '36',
            'gender' => 'girls',
            'bookshop_school_id' => $school->id,
            'quantity' => '7',
            'sale_price' => '1900',
        ])->assertRedirect();

        $this->assertSame(2, BookshopItem::query()->where('category', BookshopCategory::Sweater)->count());
        $second = BookshopItem::query()->where('category', BookshopCategory::Sweater)->where('size', '36')->sole();
        $this->assertSame($school->id, $second->bookshop_school_id);
        $this->assertSame('Beaconhouse', $second->school);

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Sweater->value,
            'size' => '34',
            'gender' => 'girls',
            'bookshop_school_id' => $school->id,
            'quantity' => '3',
        ])->assertRedirect(route('bookshop-inventory.show', $item))
            ->assertSessionHas('success');

        $item->refresh();
        $this->assertSame(8, $item->quantity);
        $this->assertSame(2, BookshopItem::query()->where('category', BookshopCategory::Sweater)->count());

        $this->actingAs($this->staff)
            ->get(route('bookshop-inventory.show', $item))
            ->assertOk()
            ->assertSee('restocked by 3')
            ->assertSee('Quantity is now 8 pcs');

        $this->actingAs($this->staff)
            ->get(route('bookshop-inventory.create'))
            ->assertOk()
            ->assertSee('Beaconhouse')
            ->assertSee('Add a new school')
            ->assertDontSee('Size chunte hi quantity aur price aa jayegi.')
            ->assertDontSee('Yeh size naya hai')
            ->assertSee('value="'.$school->id.'" selected', false);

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
        $this->assertStringContainsString('Select size', $html);
        $this->assertStringContainsString('value="16"', $html);
        $this->assertStringContainsString('value="18"', $html);
        $this->assertStringContainsString('value="50"', $html);
        $this->assertStringNotContainsString('value="17"', $html);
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
            ->assertSee('Kids')
            ->assertSee('Adult')
            ->assertSee('Normal')
            ->assertSee('High Quality')
            ->getContent();

        $genderPos = strpos($html, 'name="gender"');
        $sizeGroupPos = strpos($html, 'name="size_group"');
        $qualityPos = strpos($html, 'name="quality"');
        $sizePos = strpos($html, 'id="size"');
        $this->assertNotFalse($genderPos);
        $this->assertNotFalse($sizeGroupPos);
        $this->assertNotFalse($qualityPos);
        $this->assertNotFalse($sizePos);
        $this->assertLessThan($sizeGroupPos, $genderPos);
        $this->assertLessThan($qualityPos, $sizeGroupPos);
        $this->assertLessThan($sizePos, $qualityPos);
        $this->assertStringContainsString('Select size', $html);
        $this->assertStringContainsString('kidsSizes', $html);
        $this->assertSame(['6', '7', '8', '9', '10', '11', '12', '13'], BookshopItem::kidsShoeSizes());
        $this->assertSame(['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12'], BookshopItem::adultShoeSizes());

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Shoes->value,
            'quantity' => '5',
        ])->assertSessionHasErrors(['gender', 'quality', 'size', 'size_group']);

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Shoes->value,
            'gender' => 'girls',
            'quality' => 'high',
            'size_group' => 'kids',
            'size' => '8',
            'quantity' => '5',
            'sale_price' => '1500',
        ])->assertRedirect();

        $item = BookshopItem::sole();
        $this->assertSame('Shoes', $item->name);
        $this->assertSame('girls', $item->gender->value);
        $this->assertSame('high', $item->quality->value);
        $this->assertSame('kids', $item->size_group->value);
        $this->assertSame('8', $item->size);
        $this->assertSame('Kids Size 8 · Girls · High Quality', $item->specSummary());

        $this->actingAs($this->staff)
            ->get(route('bookshop-inventory.show', $item))
            ->assertOk()
            ->assertSee('Shoes')
            ->assertSee('Girls')
            ->assertSee('Kids')
            ->assertSee('High Quality')
            ->assertSee('8');
    }

    public function test_sweater_size_must_be_between_16_and_50(): void
    {
        $school = BookshopSchool::create(['name' => 'Beaconhouse', 'is_active' => true]);

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Sweater->value,
            'size' => '15',
            'gender' => 'girls',
            'bookshop_school_id' => $school->id,
            'quantity' => '2',
        ])->assertSessionHasErrors('size');

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Sweater->value,
            'size' => '17',
            'gender' => 'girls',
            'bookshop_school_id' => $school->id,
            'quantity' => '2',
        ])->assertSessionHasErrors('size');

        $this->assertSame(0, BookshopItem::count());
    }

    public function test_selecting_existing_sweater_size_returns_quantity_and_price(): void
    {
        $school = BookshopSchool::create(['name' => 'Beaconhouse', 'is_active' => true]);

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Sweater->value,
            'size' => '22',
            'gender' => 'girls',
            'bookshop_school_id' => $school->id,
            'quantity' => '4',
            'cost_price' => '1500',
            'sale_price' => '2000',
        ])->assertRedirect();

        $item = BookshopItem::sole();

        $this->actingAs($this->staff)
            ->getJson(route('bookshop-inventory.sweater-stock', [
                'size' => '22',
                'gender' => 'girls',
                'bookshop_school_id' => $school->id,
            ]))
            ->assertOk()
            ->assertJson([
                'found' => true,
                'id' => $item->id,
                'quantity' => 4,
                'cost_price' => '1500',
                'sale_price' => '2000',
            ]);

        $this->actingAs($this->staff)
            ->getJson(route('bookshop-inventory.sweater-stock', [
                'size' => '22',
                'gender' => 'boys',
                'bookshop_school_id' => $school->id,
            ]))
            ->assertOk()
            ->assertJson(['found' => false]);

        $this->actingAs($this->staff)
            ->getJson(route('bookshop-inventory.sweater-stock', [
                'size' => '24',
                'gender' => 'girls',
                'bookshop_school_id' => $school->id,
            ]))
            ->assertOk()
            ->assertJson(['found' => false]);

        auth()->logout();
        $this->getJson(route('bookshop-inventory.sweater-stock', [
            'size' => '22',
            'gender' => 'girls',
            'bookshop_school_id' => $school->id,
        ]))->assertUnauthorized();
    }

    public function test_saving_fetched_sweater_updates_the_same_item_quantity(): void
    {
        $school = BookshopSchool::create(['name' => 'Beaconhouse', 'is_active' => true]);

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Sweater->value,
            'size' => '22',
            'gender' => 'girls',
            'bookshop_school_id' => $school->id,
            'quantity' => '4',
            'sale_price' => '2000',
        ])->assertRedirect();

        $item = BookshopItem::sole();

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Sweater->value,
            'size' => '22',
            'gender' => 'girls',
            'bookshop_school_id' => $school->id,
            'quantity' => '6',
            'sale_price' => '2100',
            'sweater_item_id' => $item->id,
        ])->assertRedirect(route('bookshop-inventory.show', $item))
            ->assertSessionHas('success');

        $item->refresh();
        $this->assertSame(6, $item->quantity);
        $this->assertSame('2100.00', $item->sale_price);
        $this->assertSame(1, BookshopItem::query()->where('category', BookshopCategory::Sweater)->count());
    }

    public function test_uniform_and_shoes_sizes_must_be_between_16_and_50(): void
    {
        $school = BookshopSchool::create(['name' => 'Beaconhouse', 'is_active' => true]);

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Uniform->value,
            'size' => '15',
            'gender' => 'boys',
            'uniform_type' => 'shirt',
            'bookshop_school_id' => $school->id,
            'quantity' => '2',
        ])->assertSessionHasErrors('size');

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Shoes->value,
            'size' => '34',
            'size_group' => 'kids',
            'gender' => 'girls',
            'quality' => 'normal',
            'quantity' => '2',
        ])->assertSessionHasErrors('size');

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Shoes->value,
            'size' => '13',
            'size_group' => 'adult',
            'gender' => 'girls',
            'quality' => 'normal',
            'quantity' => '2',
        ])->assertSessionHasErrors('size');

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Shoes->value,
            'size' => '5',
            'size_group' => 'kids',
            'gender' => 'girls',
            'quality' => 'normal',
            'quantity' => '2',
        ])->assertSessionHasErrors('size');

        $this->assertSame(0, BookshopItem::count());
    }

    public function test_selecting_existing_uniform_and_shoes_returns_quantity_and_price(): void
    {
        $school = BookshopSchool::create(['name' => 'Beaconhouse', 'is_active' => true]);

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Uniform->value,
            'size' => '32',
            'gender' => 'boys',
            'uniform_type' => 'shirt',
            'bookshop_school_id' => $school->id,
            'quantity' => '5',
            'sale_price' => '800',
        ])->assertRedirect();

        $shirt = BookshopItem::query()->where('category', BookshopCategory::Uniform)->sole();

        $this->actingAs($this->staff)
            ->getJson(route('bookshop-inventory.item-stock', [
                'category' => 'uniform',
                'size' => '32',
                'gender' => 'boys',
                'uniform_type' => 'shirt',
                'bookshop_school_id' => $school->id,
            ]))
            ->assertOk()
            ->assertJson([
                'found' => true,
                'id' => $shirt->id,
                'quantity' => 5,
                'sale_price' => '800',
            ]);

        $this->actingAs($this->staff)
            ->getJson(route('bookshop-inventory.item-stock', [
                'category' => 'uniform',
                'size' => '32',
                'gender' => 'boys',
                'uniform_type' => 'pant',
                'bookshop_school_id' => $school->id,
            ]))
            ->assertOk()
            ->assertJson(['found' => false]);

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Shoes->value,
            'size' => '8',
            'size_group' => 'kids',
            'gender' => 'girls',
            'quality' => 'high',
            'quantity' => '3',
            'sale_price' => '1500',
        ])->assertRedirect();

        $shoes = BookshopItem::query()->where('category', BookshopCategory::Shoes)->sole();

        $this->actingAs($this->staff)
            ->getJson(route('bookshop-inventory.item-stock', [
                'category' => 'shoes',
                'size' => '8',
                'size_group' => 'kids',
                'gender' => 'girls',
                'quality' => 'high',
            ]))
            ->assertOk()
            ->assertJson([
                'found' => true,
                'id' => $shoes->id,
                'quantity' => 3,
                'sale_price' => '1500',
            ]);

        $this->actingAs($this->staff)
            ->getJson(route('bookshop-inventory.item-stock', [
                'category' => 'shoes',
                'size' => '8',
                'size_group' => 'kids',
                'gender' => 'girls',
                'quality' => 'normal',
            ]))
            ->assertOk()
            ->assertJson(['found' => false]);

        $this->actingAs($this->staff)
            ->getJson(route('bookshop-inventory.item-stock', [
                'category' => 'shoes',
                'size' => '8',
                'size_group' => 'adult',
                'gender' => 'girls',
                'quality' => 'high',
            ]))
            ->assertOk()
            ->assertJson(['found' => false]);
    }

    public function test_saving_fetched_uniform_and_shoes_updates_the_same_item(): void
    {
        $school = BookshopSchool::create(['name' => 'Beaconhouse', 'is_active' => true]);

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Uniform->value,
            'size' => '28',
            'gender' => 'girls',
            'uniform_type' => 'skirt',
            'bookshop_school_id' => $school->id,
            'quantity' => '4',
            'sale_price' => '900',
        ])->assertRedirect();

        $skirt = BookshopItem::query()->where('category', BookshopCategory::Uniform)->sole();

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Uniform->value,
            'size' => '28',
            'gender' => 'girls',
            'uniform_type' => 'skirt',
            'bookshop_school_id' => $school->id,
            'quantity' => '7',
            'sale_price' => '950',
            'existing_item_id' => $skirt->id,
        ])->assertRedirect(route('bookshop-inventory.show', $skirt));

        $skirt->refresh();
        $this->assertSame(7, $skirt->quantity);
        $this->assertSame('950.00', $skirt->sale_price);
        $this->assertSame(1, BookshopItem::query()->where('category', BookshopCategory::Uniform)->count());

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Shoes->value,
            'size' => '4',
            'size_group' => 'adult',
            'gender' => 'boys',
            'quality' => 'normal',
            'quantity' => '2',
            'sale_price' => '1200',
        ])->assertRedirect();

        $shoes = BookshopItem::query()->where('category', BookshopCategory::Shoes)->sole();

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Shoes->value,
            'size' => '4',
            'size_group' => 'adult',
            'gender' => 'boys',
            'quality' => 'normal',
            'quantity' => '5',
            'sale_price' => '1250',
            'existing_item_id' => $shoes->id,
        ])->assertRedirect(route('bookshop-inventory.show', $shoes));

        $shoes->refresh();
        $this->assertSame(5, $shoes->quantity);
        $this->assertSame('1250.00', $shoes->sale_price);
        $this->assertSame(1, BookshopItem::query()->where('category', BookshopCategory::Shoes)->count());

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Shoes->value,
            'size' => '8',
            'size_group' => 'kids',
            'gender' => 'boys',
            'quality' => 'normal',
            'quantity' => '3',
        ])->assertRedirect();

        $this->actingAs($this->staff)->post(route('bookshop-inventory.store'), [
            'category' => BookshopCategory::Shoes->value,
            'size' => '8',
            'size_group' => 'adult',
            'gender' => 'boys',
            'quality' => 'normal',
            'quantity' => '2',
        ])->assertRedirect();

        $this->assertSame(3, BookshopItem::query()->where('category', BookshopCategory::Shoes)->count());
        $this->assertSame(3, BookshopItem::query()->where('size_group', 'kids')->where('size', '8')->sole()->quantity);
        $this->assertSame(2, BookshopItem::query()->where('size_group', 'adult')->where('size', '8')->sole()->quantity);
    }
}
