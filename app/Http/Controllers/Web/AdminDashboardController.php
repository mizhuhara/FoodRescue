<?php

namespace App\Http\Controllers\Web;

use App\Enums\OrderStatus;
use App\Enums\PartnerStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Food;
use App\Models\Order;
use App\Models\Partner;
use App\Models\User;
use App\Services\AdminAnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __construct(private AdminAnalyticsService $analytics) {}

    public function index(Request $request): View
    {
        $tab = $request->string('tab', 'partners')->toString();
        if (! in_array($tab, ['partners', 'orders', 'categories', 'users'], true)) {
            $tab = 'partners';
        }

        $statusFilter = strtoupper($request->string('status', 'ALL')->toString());
        $validStatuses = array_map(fn (PartnerStatus $s): string => $s->value, PartnerStatus::cases());

        $partnerQuery = Partner::query()
            ->with('user')
            ->withCount(['foods', 'orders'])
            ->latest();

        if (in_array($statusFilter, $validStatuses, true)) {
            $partnerQuery->where('status', $statusFilter);
        } else {
            $statusFilter = 'ALL';
        }

        $partners = $partnerQuery->paginate(15)->withQueryString();

        $orders = $tab === 'orders'
            ? Order::query()->with(['user', 'partner', 'items.food'])->latest()->paginate(15)->withQueryString()
            : collect();

        $categories = $tab === 'categories'
            ? Category::query()->withCount('foods')->orderBy('name')->get()
            : collect();

        $users = $tab === 'users'
            ? User::query()->withCount('orders')->latest()->paginate(15)->withQueryString()
            : collect();

        $stats = [
            'pending_partners' => Partner::query()->where('status', PartnerStatus::Pending)->count(),
            'approved_partners' => Partner::query()->where('status', PartnerStatus::Approved)->count(),
            'total_foods' => Food::query()->count(),
            'completed_orders' => Order::query()->where('status', OrderStatus::Completed)->count(),
            'total_users' => User::query()->count(),
        ];

        return view('web.admin.dashboard', [
            'tab' => $tab,
            'partners' => $partners,
            'orders' => $orders,
            'categories' => $categories,
            'users' => $users,
            'stats' => $stats,
            'charts' => $this->analytics->summary(),
            'statusFilter' => $statusFilter,
        ]);
    }

    public function approve(Partner $partner): RedirectResponse
    {
        $partner->update([
            'status' => PartnerStatus::Approved,
            'verified_at' => now(),
        ]);
        Cache::forget('web:home:stats');

        return back()->with('success', "Restoran \"{$partner->business_name}\" berhasil disetujui.");
    }

    public function reject(Partner $partner): RedirectResponse
    {
        if ($partner->status !== PartnerStatus::Pending) {
            return back()->with('error', 'Hanya restoran berstatus PENDING yang dapat ditolak.');
        }

        $partner->update([
            'status' => PartnerStatus::Rejected,
        ]);

        return back()->with('success', "Restoran \"{$partner->business_name}\" ditolak.");
    }

    public function suspend(Partner $partner): RedirectResponse
    {
        $partner->update([
            'status' => PartnerStatus::Suspended,
        ]);
        Cache::forget('web:home:stats');

        return back()->with('success', "Restoran \"{$partner->business_name}\" dinonaktifkan sementara.");
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name'],
        ]);

        Category::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
        ]);

        return redirect()
            ->route('admin.dashboard', ['tab' => 'categories'])
            ->with('success', "Kategori \"{$validated['name']}\" berhasil ditambahkan.");
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        if ($category->foods()->exists()) {
            return redirect()
                ->route('admin.dashboard', ['tab' => 'categories'])
                ->with('error', "Kategori \"{$category->name}\" masih dipakai oleh menu makanan dan tidak dapat dihapus.");
        }

        $category->delete();

        return redirect()
            ->route('admin.dashboard', ['tab' => 'categories'])
            ->with('success', "Kategori \"{$category->name}\" berhasil dihapus.");
    }
}
