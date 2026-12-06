<?php

namespace App\Http\Controllers\Web;

use App\Enums\OrderStatus;
use App\Enums\PartnerStatus;
use App\Http\Controllers\Controller;
use App\Models\Food;
use App\Models\Order;
use App\Models\Partner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = strtoupper($request->string('status', 'ALL')->toString());
        $validStatuses = array_map(fn (PartnerStatus $s): string => $s->value, PartnerStatus::cases());

        $query = Partner::query()
            ->with('user')
            ->withCount(['foods', 'orders'])
            ->latest();

        if (in_array($statusFilter, $validStatuses, true)) {
            $query->where('status', $statusFilter);
        } else {
            $statusFilter = 'ALL';
        }

        $partners = $query->paginate(15)->withQueryString();

        $stats = [
            'pending_partners' => Partner::query()->where('status', PartnerStatus::Pending)->count(),
            'approved_partners' => Partner::query()->where('status', PartnerStatus::Approved)->count(),
            'total_foods' => Food::query()->count(),
            'completed_orders' => Order::query()->where('status', OrderStatus::Completed)->count(),
        ];

        return view('web.admin.dashboard', [
            'partners' => $partners,
            'stats' => $stats,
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
}
