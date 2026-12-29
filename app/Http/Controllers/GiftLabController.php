<?php

namespace App\Http\Controllers;

use App\Enums\GiftLabOrderStatus;
use App\Http\Requests\StoreGiftLabOrderRequest;
use App\Http\Requests\StoreGiftLabPaymentRequest;
use App\Models\GiftLabOrder;
use App\Models\GiftLabPayment;
use App\Services\ImageService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class GiftLabController extends Controller
{
    public function __construct(private ImageService $images) {}

    public function home(): View
    {
        $today = now()->toDateString();

        $todayOrders = GiftLabOrder::query()->whereDate('order_date', $today)->latest('id')->get();
        $dueToday = GiftLabOrder::query()
            ->where('status', GiftLabOrderStatus::Pending)
            ->whereDate('delivery_date', $today)
            ->orderBy('delivery_time')
            ->orderBy('customer_name')
            ->get();
        $remaining = '0.00';
        GiftLabOrder::query()
            ->where('status', GiftLabOrderStatus::Pending)
            ->where('remaining_amount', '>', 0)
            ->get(['remaining_amount'])
            ->each(function ($order) use (&$remaining) {
                $remaining = Money::add($remaining, $order->remaining_amount);
            });

        return view('gift-lab.home', [
            'todayOrders' => $todayOrders,
            'dueToday' => $dueToday,
            'pendingCount' => GiftLabOrder::where('status', GiftLabOrderStatus::Pending)->count(),
            'remainingTotal' => $remaining,
            'showDeliveryPopup' => $dueToday->isNotEmpty(),
        ]);
    }

    public function index(Request $request): View
    {
        $filter = $request->query('filter', 'pending');
        $q = trim((string) $request->query('q', ''));

        $orders = GiftLabOrder::query()
            ->when($q !== '', function ($query) use ($q) {
                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q);
                $query->whereRaw("customer_name LIKE ? ESCAPE '!'", ['%'.$escaped.'%']);
            })
            ->when($filter === 'pending', fn ($query) => $query->where('status', GiftLabOrderStatus::Pending))
            ->when($filter === 'today', fn ($query) => $query->whereDate('order_date', now()->toDateString()))
            ->when($filter === 'delivery', fn ($query) => $query->where('status', GiftLabOrderStatus::Pending)->whereDate('delivery_date', '<=', now()->toDateString()))
            ->when($filter === 'delivered', fn ($query) => $query->where('status', GiftLabOrderStatus::Delivered))
            ->orderBy('delivery_date')
            ->orderBy('delivery_time')
            ->orderByDesc('id')
            ->paginate(40)
            ->withQueryString();

        return view('gift-lab.index', [
            'orders' => $orders,
            'filter' => $filter,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('gift-lab.create');
    }

    public function store(StoreGiftLabOrderRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $total = Money::of($data['total_amount']);
        $advance = Money::of($data['advance_amount'] ?? 0);
        $imagePath = null;

        if ($request->hasFile('image')) {
            $imagePath = $this->images->store($request->file('image'), 'gift-lab/'.now()->format('Y/m'), 'image');
        }

        try {
            $order = GiftLabOrder::create([
                'order_date' => now()->toDateString(),
                'customer_name' => trim($data['customer_name']),
                'phone' => $data['phone'] ?? null,
                'details' => $data['details'] ?? null,
                'total_amount' => $total,
                'advance_amount' => $advance,
                'paid_amount' => '0.00',
                'remaining_amount' => Money::sub($total, $advance),
                'delivery_date' => $data['delivery_date'],
                'delivery_time' => $data['delivery_time'],
                'status' => GiftLabOrderStatus::Pending,
                'notes' => $data['notes'] ?? null,
                'image_path' => $imagePath,
                'created_by' => $request->user()?->id,
            ]);

            if (Money::cmp($advance, '0') > 0) {
                GiftLabPayment::create([
                    'gift_lab_order_id' => $order->id,
                    'entry_type' => 'advance',
                    'amount' => $advance,
                    'created_by' => $request->user()?->id,
                    'recorded_at' => now(),
                ]);
            }
        } catch (Throwable $e) {
            $this->images->delete($imagePath);
            throw $e;
        }

        return redirect()->route('gift-lab.show', $order)->with('success', 'Order save ho gaya.');
    }

    public function show(GiftLabOrder $giftLabOrder): View
    {
        $giftLabOrder->load('payments');

        return view('gift-lab.show', ['order' => $giftLabOrder]);
    }

    public function pay(StoreGiftLabPaymentRequest $request, GiftLabOrder $giftLabOrder): RedirectResponse
    {
        abort_unless($giftLabOrder->isPending(), 403, 'Yeh order pending nahi hai.');

        DB::transaction(function () use ($request, $giftLabOrder) {
            $order = GiftLabOrder::query()->lockForUpdate()->findOrFail($giftLabOrder->id);
            $amount = Money::of($request->validated('amount'));

            if (Money::cmp($amount, $order->remaining_amount) > 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Remaining '.Money::format($order->remaining_amount).' se zyada receive nahi kar sakte.',
                ]);
            }

            $order->update([
                'paid_amount' => Money::add($order->paid_amount ?? 0, $amount),
                'remaining_amount' => Money::sub($order->remaining_amount, $amount),
            ]);

            GiftLabPayment::create([
                'gift_lab_order_id' => $order->id,
                'entry_type' => 'received',
                'amount' => $amount,
                'created_by' => $request->user()?->id,
                'recorded_at' => now(),
            ]);
        });

        return redirect()->route('gift-lab.show', $giftLabOrder)->with('success', 'Payment receive ho gayi.');
    }

    public function deliver(GiftLabOrder $giftLabOrder): RedirectResponse
    {
        abort_unless($giftLabOrder->isPending(), 403);
        $giftLabOrder->update(['status' => GiftLabOrderStatus::Delivered]);

        return redirect()->route('gift-lab.show', $giftLabOrder)->with('success', 'Order delivered mark ho gaya.');
    }

    public function image(GiftLabOrder $giftLabOrder): StreamedResponse
    {
        abort_unless($this->images->exists($giftLabOrder->image_path), 404, 'Is order ki photo maujood nahi.');

        return Storage::disk(ImageService::DISK)->response(
            $giftLabOrder->image_path,
            'gift-order-'.$giftLabOrder->id.'.'.pathinfo($giftLabOrder->image_path, PATHINFO_EXTENSION),
            [
                'Cache-Control' => 'private, max-age=3600',
                'X-Content-Type-Options' => 'nosniff',
            ],
            'inline',
        );
    }
}
