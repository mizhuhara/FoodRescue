<?php

namespace App\Http\Controllers\Web;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Favorite;
use App\Models\Food;
use App\Models\Order;
use App\Services\MidtransService;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;

class OrderController extends Controller
{
    public function __construct(
        private OrderService $orderService,
        private MidtransService $midtrans,
    ) {}

    public function index(Request $request): View
    {
        $orders = $request->user()
            ->orders()
            ->with(['partner', 'items.food', 'review'])
            ->latest()
            ->paginate(10);

        return view('web.orders.index', [
            'orders' => $orders,
            'midtransConfigured' => $this->midtrans->isConfigured(),
            'midtransClientKey' => $this->midtrans->clientKey(),
            'midtransSnapJsUrl' => $this->midtrans->snapJsUrl(),
        ]);
    }

    public function store(Request $request, Food $food): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        try {
            $order = $this->orderService->create($request->user(), [
                ['food_id' => $food->id, 'quantity' => (int) $validated['quantity']],
            ]);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        Cache::forget('web:home:stats');

        return redirect()
            ->route('orders.index')
            ->with('success', "Pesanan {$order->order_number} berhasil dibuat! Tunggu konfirmasi restoran.");
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        try {
            $this->orderService->updateStatus($order, OrderStatus::Cancelled);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        Cache::forget('web:home:stats');

        return back()->with('success', "Pesanan {$order->order_number} berhasil dibatalkan.");
    }

    public function pay(Request $request, Order $order): JsonResponse|RedirectResponse
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        try {
            $snap = $this->midtrans->createSnapTransaction($order);
        } catch (InvalidArgumentException|RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json($snap);
        }

        return redirect()->away($snap['payment_url']);
    }

    public function syncPayment(Request $request, Order $order): RedirectResponse
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        try {
            $updated = $this->midtrans->syncStatus($order);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($updated->payment_status === PaymentStatus::Paid) {
            return back()->with('success', "Pembayaran {$updated->order_number} sudah lunas dan pesanan dikonfirmasi!");
        }

        if ($updated->payment_status === PaymentStatus::Failed) {
            return back()->with('error', "Pembayaran {$updated->order_number} gagal atau kadaluarsa.");
        }

        return back()->with('success', "Status pembayaran {$updated->order_number} masih menunggu (PENDING).");
    }

    public function storeReview(Request $request, Order $order): RedirectResponse
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        if ($order->status !== OrderStatus::Completed) {
            return back()->with('error', 'Hanya pesanan yang sudah selesai yang dapat diulas.');
        }

        if ($order->review()->exists()) {
            return back()->with('error', 'Pesanan ini sudah pernah diulas.');
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $firstItem = $order->items()->first();

        if (! $firstItem) {
            return back()->with('error', 'Item pesanan tidak ditemukan.');
        }

        $order->review()->create([
            'user_id' => $request->user()->id,
            'food_id' => $firstItem->food_id,
            'rating' => (int) $validated['rating'],
            'comment' => $validated['comment'] ?? null,
        ]);

        return back()->with('success', 'Terima kasih! Ulasan Anda berhasil disimpan.');
    }

    public function favorites(Request $request): View
    {
        $foods = Food::query()
            ->with(['category', 'partner'])
            ->withAvg('reviews', 'rating')
            ->whereHas('favorites', fn ($q) => $q->where('user_id', $request->user()->id))
            ->latest()
            ->paginate(9);

        return view('web.favorites.index', [
            'foods' => $foods,
        ]);
    }

    public function toggleFavorite(Request $request, Food $food): RedirectResponse
    {
        $existing = Favorite::query()
            ->where('user_id', $request->user()->id)
            ->where('food_id', $food->id)
            ->first();

        if ($existing) {
            $existing->delete();

            return back()->with('success', "\"{$food->name}\" dihapus dari favorit.");
        }

        Favorite::create([
            'user_id' => $request->user()->id,
            'food_id' => $food->id,
        ]);

        return back()->with('success', "\"{$food->name}\" disimpan ke favorit.");
    }
}
