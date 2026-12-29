<?php

namespace Tests\Feature\Canteen;

use App\Enums\BookshopCategory;
use App\Enums\GiftLabOrderStatus;
use App\Models\BookshopItem;
use App\Models\BookshopSale;
use App\Models\GiftLabOrder;
use App\Models\IadsStudent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\SeedsCanteenBasics;
use Tests\TestCase;

class MultiBusinessHubTest extends TestCase
{
    use RefreshDatabase, SeedsCanteenBasics;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCanteenBasics();
    }

    public function test_home_shows_four_business_blocks(): void
    {
        $this->actingAs($this->staff)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Canteen')
            ->assertSee('Bookshop')
            ->assertSee('My Gift Lab')
            ->assertSee('IADS');
    }

    public function test_canteen_dashboard_lives_on_canteen_path(): void
    {
        $this->actingAs($this->staff)
            ->get('/canteen')
            ->assertOk()
            ->assertSee('Add Sale');
    }

    public function test_bookshop_sale_reduces_inventory_quantity(): void
    {
        $item = BookshopItem::create([
            'name' => 'Maths Book',
            'category' => BookshopCategory::Books,
            'quantity' => 10,
            'sale_price' => '250.00',
            'is_active' => true,
        ]);

        $this->actingAs($this->staff)->post(route('bookshop.sales.store'), [
            'items' => [
                ['bookshop_item_id' => $item->id, 'quantity' => 3, 'rate' => '250'],
            ],
        ])->assertRedirect(route('bookshop.home'));

        $this->assertSame(7, $item->fresh()->quantity);
        $this->assertMoney(750, BookshopSale::sole()->total_amount);
    }

    public function test_bookshop_sale_cannot_exceed_stock(): void
    {
        $item = BookshopItem::create([
            'name' => 'Pencil',
            'category' => BookshopCategory::Stationery,
            'quantity' => 2,
            'sale_price' => '20.00',
            'is_active' => true,
        ]);

        $this->actingAs($this->staff)->post(route('bookshop.sales.store'), [
            'items' => [
                ['bookshop_item_id' => $item->id, 'quantity' => 5, 'rate' => '20'],
            ],
        ])->assertSessionHasErrors();

        $this->assertSame(2, $item->fresh()->quantity);
        $this->assertSame(0, BookshopSale::count());
    }

    public function test_gift_lab_order_tracks_advance_remaining_and_delivery(): void
    {
        $this->actingAs($this->staff)->post(route('gift-lab.store'), [
            'customer_name' => 'Ayesha',
            'details' => 'Birthday gift box',
            'total_amount' => '5000',
            'advance_amount' => '2000',
            'delivery_date' => now()->addDays(2)->toDateString(),
            'delivery_time' => '17:30',
        ])->assertRedirect();

        $order = GiftLabOrder::sole();
        $this->assertMoney(5000, $order->total_amount);
        $this->assertMoney(2000, $order->advance_amount);
        $this->assertMoney(0, $order->paid_amount);
        $this->assertMoney(3000, $order->remaining_amount);
        $this->assertSame(GiftLabOrderStatus::Pending, $order->status);
        $this->assertStringStartsWith('17:30', (string) $order->delivery_time);

        $this->actingAs($this->staff)
            ->get(route('gift-lab.show', $order))
            ->assertOk()
            ->assertSee('Mark as paid')
            ->assertSee('Delivered');

        $this->actingAs($this->staff)->post(route('gift-lab.pay', $order), [
            'amount' => '400',
        ])->assertRedirect(route('gift-lab.show', $order));

        $order->refresh();
        $this->assertMoney(2000, $order->advance_amount);
        $this->assertMoney(400, $order->paid_amount);
        $this->assertMoney(2600, $order->remaining_amount);

        $this->actingAs($this->staff)
            ->get(route('gift-lab.show', $order))
            ->assertOk()
            ->assertSee('Payment history')
            ->assertSee('Advance')
            ->assertSee('Received');

        $this->actingAs($this->staff)->post(route('gift-lab.pay', $order), [
            'amount' => '2600',
        ])->assertRedirect(route('gift-lab.show', $order));

        $order->refresh();
        $this->assertMoney(2000, $order->advance_amount);
        $this->assertMoney(3000, $order->paid_amount);
        $this->assertMoney(0, $order->remaining_amount);

        $this->actingAs($this->staff)
            ->get(route('gift-lab.show', $order))
            ->assertOk()
            ->assertDontSee('Mark as paid')
            ->assertSee('Delivered');

        $this->actingAs($this->staff)->post(route('gift-lab.deliver', $order))->assertRedirect();
        $this->assertSame(GiftLabOrderStatus::Delivered, $order->fresh()->status);

        $this->actingAs($this->staff)
            ->get(route('gift-lab.show', $order))
            ->assertOk()
            ->assertSee('badge-soft green', false)
            ->assertSee('Delivered');

        $this->actingAs($this->staff)
            ->get(route('gift-lab.home'))
            ->assertOk()
            ->assertSee('Ayesha')
            ->assertSee('badge-soft green', false)
            ->assertSee('Delivered');
    }

    public function test_gift_lab_order_can_store_photo_and_shows_today_alerts(): void
    {
        Storage::fake('local');

        $this->actingAs($this->staff)->post(route('gift-lab.store'), [
            'customer_name' => 'Sara',
            'details' => 'Flower bouquet',
            'total_amount' => '2500',
            'advance_amount' => '500',
            'delivery_date' => now()->toDateString(),
            'delivery_time' => '18:00',
            'image' => UploadedFile::fake()->image('bouquet.jpg', 800, 600),
        ])->assertRedirect();

        $order = GiftLabOrder::sole();
        $this->assertNotNull($order->image_path);
        $this->assertStringStartsWith('gift-lab/', $order->image_path);
        Storage::disk('local')->assertExists($order->image_path);

        $this->actingAs($this->staff)
            ->get(route('gift-lab.image', $order))
            ->assertOk();

        $this->actingAs($this->staff)
            ->get(route('gift-lab.show', $order))
            ->assertOk()
            ->assertSee('06:00 PM')
            ->assertSee(route('gift-lab.image', $order), false);

        $this->actingAs($this->staff)
            ->get(route('gift-lab.home'))
            ->assertOk()
            ->assertSee('Aaj delivery lazmi hai')
            ->assertSee('Sara')
            ->assertSee('Aaj ki deliveries')
            ->assertSee('notify-badge', false);

        $this->actingAs($this->staff)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('notify-badge', false)
            ->assertDontSee('Aaj ki deliveries');

        $this->actingAs($this->staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Gift Lab notifications', false);
    }

    public function test_gift_lab_popup_waits_until_delivery_day(): void
    {
        $this->actingAs($this->staff)->post(route('gift-lab.store'), [
            'customer_name' => 'Later Delivery',
            'details' => 'Gift box',
            'total_amount' => '1800',
            'advance_amount' => '300',
            'delivery_date' => now()->addDay()->toDateString(),
            'delivery_time' => '16:00',
        ])->assertRedirect();

        $this->actingAs($this->staff)
            ->get(route('gift-lab.home'))
            ->assertOk()
            ->assertDontSee('Aaj delivery lazmi hai')
            ->assertDontSee('notify-badge', false)
            ->assertSee('Later Delivery');
    }

    public function test_gift_lab_order_requires_delivery_time(): void
    {
        $this->actingAs($this->staff)->post(route('gift-lab.store'), [
            'customer_name' => 'No Time',
            'total_amount' => '1000',
            'delivery_date' => now()->toDateString(),
        ])->assertSessionHasErrors('delivery_time');
    }

    public function test_iads_student_fee_charge_and_payment(): void
    {
        $this->actingAs($this->staff)->post(route('iads.store'), [
            'name' => 'Ali Raza',
            'class_name' => 'Class 8',
            'monthly_fee' => '3500',
        ])->assertRedirect();

        $student = IadsStudent::sole();

        $this->actingAs($this->staff)->post(route('iads.charge', $student), [
            'amount' => '3500',
            'fee_month' => now()->format('Y-m'),
        ])->assertRedirect(route('iads.show', $student));

        $this->assertMoney(3500, $student->fresh()->current_balance);

        $this->actingAs($this->staff)->post(route('iads.pay', $student), [
            'amount' => '1500',
        ])->assertRedirect(route('iads.show', $student));

        $this->assertMoney(2000, $student->fresh()->current_balance);
    }
}
