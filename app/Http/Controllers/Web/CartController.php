<?php

namespace App\Http\Controllers\Web;

use App\Enums\FoodStatus;
use App\Http\Controllers\Controller;
use App\Models\Food;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use InvalidArgumentException;

class CartController extends Controller
{
    private const SESSION_KEY = 'foodrescue_cart';

    public function __construct(private OrderService $orderService) {}

    public function index(Request $request): View
    {
        /** @var array<int, int> $raw */
        $raw = $request->session()->get(self::SESSION_KEY, []);
        $foodIds = array_keys($raw);

        $foods = $foodIds === []
            ? collect()
            : Food::query()
                ->with(['partner', 'category'])
                ->whereIn('id', $foodIds)
                ->get()
                ->keyBy('id');

        $items = [];
        $subtotal = 0;
        $totalOriginal = 0;
        $partner = null;

        foreach ($raw as $foodId => $qty) {
            $food = $foods->get($foodId);
            if (! $food || $food->status !== FoodStatus::Available || $food->stock <= 0) {
                continue;
            }
            $clampedQty = max(1, min((int) $qty, $food->stock));
            $lineTotal = $food->rescue_price * $clampedQty;
            $lineOriginal = $food->original_price * $clampedQty;

            $items[] = [
                'food' => $food,
                'quantity' => $clampedQty,
                'subtotal' => $lineTotal,
                'savings' => max(0, $lineOriginal - $lineTotal),
            ];

            $subtotal += $lineTotal;
            $totalOriginal += $lineOriginal;
            $partner = $food->partner;
        }

        return view('web.cart.index', [
            'items' => $items,
            'partner' => $partner,
            'subtotal' => $subtotal,
            'totalSavings' => max(0, $totalOriginal - $subtotal),
        ]);
    }

    public function add(Request $request, Food $food): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $qty = (int) ($validated['quantity'] ?? 1);

        if ($food->status !== FoodStatus::Available || $food->stock <= 0) {
            return back()->with('error', 'Menu ini sedang tidak tersedia.');
        }

        /** @var array<int, int> $cart */
        $cart = $request->session()->get(self::SESSION_KEY, []);
        $switchedPartner = false;

        if ($cart !== []) {
            $existingPartnerId = Food::query()
                ->whereKey(array_key_first($cart))
                ->value('partner_id');

            if ($existingPartnerId !== null && (int) $existingPartnerId !== $food->partner_id) {
                $cart = [];
                $switchedPartner = true;
            }
        }

        $newQty = min($food->stock, ($cart[$food->id] ?? 0) + $qty);
        $cart[$food->id] = $newQty;

        $request->session()->put(self::SESSION_KEY, $cart);

        $message = $switchedPartner
            ? "Keranjang diganti ke restoran {$food->partner?->business_name} dan \"{$food->name}\" ditambahkan."
            : "\"{$food->name}\" ditambahkan ke keranjang.";

        return back()->with('success', $message);
    }

    public function update(Request $request, Food $food): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:20'],
        ]);

        /** @var array<int, int> $cart */
        $cart = $request->session()->get(self::SESSION_KEY, []);
        $qty = (int) $validated['quantity'];

        if ($qty <= 0) {
            unset($cart[$food->id]);
        } else {
            $cart[$food->id] = min($food->stock, $qty);
        }

        $request->session()->put(self::SESSION_KEY, $cart);

        return back()->with('success', 'Jumlah item di keranjang diperbarui.');
    }

    public function remove(Request $request, Food $food): RedirectResponse
    {
        /** @var array<int, int> $cart */
        $cart = $request->session()->get(self::SESSION_KEY, []);
        unset($cart[$food->id]);
        $request->session()->put(self::SESSION_KEY, $cart);

        return back()->with('success', "\"{$food->name}\" dihapus dari keranjang.");
    }

    public function checkout(Request $request): RedirectResponse
    {
        /** @var array<int, int> $cart */
        $cart = $request->session()->get(self::SESSION_KEY, []);

        if ($cart === []) {
            return redirect()->route('cart.index')->with('error', 'Keranjang Anda masih kosong.');
        }

        $items = [];
        foreach ($cart as $foodId => $qty) {
            $items[] = [
                'food_id' => (int) $foodId,
                'quantity' => (int) $qty,
            ];
        }

        try {
            $order = $this->orderService->create($request->user(), $items);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        $request->session()->forget(self::SESSION_KEY);
        Cache::forget('web:home:stats');

        return redirect()
            ->route('orders.index')
            ->with('success', "Pesanan {$order->order_number} berhasil dibuat! Tunggu konfirmasi restoran.");
    }
}
