<?php

namespace App\Http\Controllers\Web;

use App\Enums\FoodStatus;
use App\Enums\OrderStatus;
use App\Enums\PartnerStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Food;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Partner;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\File;
use Illuminate\View\View;
use InvalidArgumentException;

class PartnerDashboardController extends Controller
{
    public function __construct(private OrderService $orderService) {}

    public function index(Request $request): View
    {
        $partner = $this->partnerFor($request);

        $foods = $partner->foods()
            ->with('category')
            ->latest()
            ->get();

        $orders = $partner->orders()
            ->with(['user', 'items.food'])
            ->latest()
            ->limit(20)
            ->get();

        $categories = Category::query()->orderBy('name')->get();

        $stats = [
            'active_foods' => $foods->where('status', FoodStatus::Available)->where('stock', '>', 0)->count(),
            'pending_orders' => $orders->whereIn('status', [
                OrderStatus::Pending,
                OrderStatus::Confirmed,
                OrderStatus::Preparing,
                OrderStatus::ReadyForPickup,
            ])->count(),
            'portions_rescued' => (int) OrderItem::query()
                ->whereHas('order', fn ($q) => $q->where('partner_id', $partner->id)->where('status', OrderStatus::Completed))
                ->sum('quantity'),
            'revenue' => (int) $partner->orders()
                ->where('status', OrderStatus::Completed)
                ->sum('total'),
        ];

        return view('web.partner.dashboard', [
            'partner' => $partner,
            'foods' => $foods,
            'orders' => $orders,
            'categories' => $categories,
            'stats' => $stats,
        ]);
    }

    public function updateHours(Request $request): RedirectResponse
    {
        $partner = $this->partnerFor($request);

        $validated = $request->validate([
            'opening_time' => ['required', 'date_format:H:i'],
            'closing_time' => ['required', 'date_format:H:i', 'after:opening_time'],
        ], [
            'closing_time.after' => 'Jam tutup harus setelah jam buka.',
        ]);

        $partner->update($validated);

        return back()->with('success', 'Jam operasional restoran berhasil diperbarui.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $partner = $this->partnerFor($request);

        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'google_maps_url' => ['nullable', 'url', 'max:1000'],
        ]);

        $partner->update($validated);
        Cache::forget('web:home:stats');

        return back()->with('success', 'Profil & lokasi restoran berhasil diperbarui.');
    }

    public function storeFood(Request $request): RedirectResponse
    {
        $partner = $this->partnerFor($request);

        if ($partner->status !== PartnerStatus::Approved) {
            return back()->with('error', 'Akun restoran belum disetujui admin sehingga belum dapat menambahkan menu.');
        }

        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', File::image()->max('2MB')],
            'original_price' => ['required', 'integer', 'min:1000'],
            'rescue_price' => ['required', 'integer', 'min:500', 'lt:original_price'],
            'stock' => ['required', 'integer', 'min:1', 'max:500'],
            'pickup_start' => ['required', 'date_format:H:i'],
            'pickup_end' => ['required', 'date_format:H:i', 'after:pickup_start'],
        ], [
            'rescue_price.lt' => 'Harga penyelamatan harus lebih murah dari harga normal.',
            'pickup_end.after' => 'Jam tutup pickup harus setelah jam mulai pickup.',
        ]);

        unset($validated['image']);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('foods', 'public');
        }

        Food::create([
            ...$validated,
            'partner_id' => $partner->id,
            'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(5)),
            'status' => FoodStatus::Available,
        ]);

        Cache::forget('web:home:stats');

        return back()->with('success', "Menu sisa \"{$validated['name']}\" berhasil dipublikasikan.");
    }

    public function editFood(Request $request, Food $food): View
    {
        $partner = $this->partnerFor($request);

        if ($food->partner_id !== $partner->id) {
            abort(403);
        }

        $categories = Category::query()->orderBy('name')->get();

        return view('web.partner.foods.edit', [
            'food' => $food,
            'categories' => $categories,
        ]);
    }

    public function updateFood(Request $request, Food $food): RedirectResponse
    {
        $partner = $this->partnerFor($request);

        if ($food->partner_id !== $partner->id) {
            abort(403);
        }

        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', File::image()->max('2MB')],
            'original_price' => ['required', 'integer', 'min:1000'],
            'rescue_price' => ['required', 'integer', 'min:500', 'lt:original_price'],
            'stock' => ['required', 'integer', 'min:0', 'max:500'],
            'pickup_start' => ['required', 'date_format:H:i'],
            'pickup_end' => ['required', 'date_format:H:i', 'after:pickup_start'],
            'status' => ['required', 'in:AVAILABLE,INACTIVE,SOLD_OUT'],
        ], [
            'rescue_price.lt' => 'Harga penyelamatan harus lebih murah dari harga normal.',
            'pickup_end.after' => 'Jam tutup pickup harus setelah jam mulai pickup.',
        ]);

        unset($validated['image']);

        if ($request->hasFile('image')) {
            if ($food->image) {
                Storage::disk('public')->delete($food->image);
            }
            $validated['image'] = $request->file('image')->store('foods', 'public');
        }

        if ($validated['name'] !== $food->name) {
            $validated['slug'] = Str::slug($validated['name']).'-'.Str::lower(Str::random(5));
        }

        $food->update($validated);
        Cache::forget('web:home:stats');

        return redirect()
            ->route('partner.dashboard')
            ->with('success', "Menu \"{$food->name}\" berhasil diperbarui.");
    }

    public function destroyFood(Request $request, Food $food): RedirectResponse
    {
        $partner = $this->partnerFor($request);

        if ($food->partner_id !== $partner->id) {
            abort(403);
        }

        if ($food->image) {
            Storage::disk('public')->delete($food->image);
        }

        $food->delete();
        Cache::forget('web:home:stats');

        return back()->with('success', "Menu \"{$food->name}\" berhasil dihapus.");
    }

    public function reopenFood(Request $request, Food $food): RedirectResponse
    {
        $partner = $this->partnerFor($request);

        if ($food->partner_id !== $partner->id) {
            abort(403);
        }

        if ($partner->status !== PartnerStatus::Approved) {
            return back()->with('error', 'Akun restoran belum disetujui admin.');
        }

        $validated = $request->validate([
            'stock' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        $food->update([
            'stock' => (int) $validated['stock'],
            'status' => FoodStatus::Available,
        ]);

        Cache::forget('web:home:stats');

        return back()->with('success', "Menu \"{$food->name}\" dibuka kembali dengan {$validated['stock']} porsi!");
    }

    public function updateOrderStatus(Request $request, Order $order): RedirectResponse
    {
        $partner = $this->partnerFor($request);

        if ($order->partner_id !== $partner->id) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => ['required', 'string'],
        ]);

        $target = OrderStatus::tryFrom($validated['status']);

        if (! $target) {
            return back()->with('error', 'Status pesanan tidak valid.');
        }

        try {
            $this->orderService->updateStatus($order, $target);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Status pesanan {$order->order_number} diperbarui.");
    }

    public function verifyPickup(Request $request, Order $order): RedirectResponse
    {
        $partner = $this->partnerFor($request);

        if ($order->partner_id !== $partner->id) {
            abort(403);
        }

        $validated = $request->validate([
            'pickup_code' => ['required', 'string', 'max:20'],
        ]);

        try {
            $this->orderService->verifyPickup($order, strtoupper(trim($validated['pickup_code'])));
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Pickup pesanan {$order->order_number} berhasil diverifikasi dan selesai.");
    }

    private function partnerFor(Request $request): Partner
    {
        return Partner::query()
            ->where('user_id', $request->user()->id)
            ->firstOrFail();
    }
}
