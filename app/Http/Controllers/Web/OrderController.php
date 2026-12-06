<?php

namespace App\Http\Controllers\Web;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Food;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class OrderController extends Controller
{
    public function __construct(private OrderService $orderService) {}

    public function index(Request $request): View
    {
        $orders = $request->user()
            ->orders()
            ->with(['partner', 'items.food'])
            ->latest()
            ->paginate(10);

        return view('web.orders.index', [
            'orders' => $orders,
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

        return back()->with('success', "Pesanan {$order->order_number} berhasil dibatalkan.");
    }
}
