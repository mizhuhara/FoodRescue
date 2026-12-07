<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Enums\PartnerStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\OrderResource;
use App\Http\Resources\Api\V1\PartnerResource;
use App\Models\Category;
use App\Models\Order;
use App\Models\Partner;
use App\Models\User;
use App\Services\AdminAnalyticsService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function __construct(private AdminAnalyticsService $analytics) {}

    public function overview(): JsonResponse
    {
        $partners = Partner::with('user')
            ->withCount('foods')
            ->orderByRaw("CASE status WHEN 'PENDING' THEN 0 WHEN 'APPROVED' THEN 1 WHEN 'SUSPENDED' THEN 2 ELSE 3 END")
            ->latest()
            ->limit(50)
            ->get();

        $orders = Order::with(['user', 'partner', 'items.food'])
            ->latest()
            ->limit(25)
            ->get();

        $categories = Category::withCount('foods')->orderBy('name')->get();
        $charts = $this->analytics->summary();

        return ApiResponse::success([
            'stats' => [
                'pending_partners' => Partner::where('status', PartnerStatus::Pending)->count(),
                'approved_partners' => Partner::where('status', PartnerStatus::Approved)->count(),
                'total_users' => User::count(),
                'total_orders' => Order::count(),
                'completed_revenue' => (int) Order::where('status', OrderStatus::Completed)->sum('total'),
            ],
            'daily_chart' => $charts['daily_chart'],
            'status_breakdown' => $charts['status_breakdown'],
            'partners' => PartnerResource::collection($partners)->resolve(),
            'orders' => OrderResource::collection($orders)->resolve(),
            'categories' => $categories->map(fn (Category $c): array => [
                'id' => $c->id,
                'name' => $c->name,
                'foods_count' => $c->foods_count,
            ])->values()->all(),
        ], 'Admin overview retrieved.');
    }
    public function pendingPartners(): JsonResponse
    {
        $partners = Partner::where('status', PartnerStatus::Pending)
            ->with('user')
            ->latest()
            ->paginate(request()->integer('per_page', 15));

        return PartnerResource::collection($partners)
            ->additional(['success' => true, 'message' => 'Pending partners retrieved.'])
            ->response();
    }

    public function approvePartner(Partner $partner): JsonResponse
    {
        if ($partner->status !== PartnerStatus::Pending) {
            return ApiResponse::error('Partner is not pending.', 422);
        }

        $partner->update([
            'status' => PartnerStatus::Approved,
            'verified_at' => now(),
        ]);

        return ApiResponse::success(
            new PartnerResource($partner->fresh()),
            'Partner approved.',
        );
    }

    public function rejectPartner(Request $request, Partner $partner): JsonResponse
    {
        if ($partner->status !== PartnerStatus::Pending) {
            return ApiResponse::error('Partner is not pending.', 422);
        }

        $reason = $request->string('reason')->toString();

        $partner->update(['status' => PartnerStatus::Rejected]);

        return ApiResponse::success(
            new PartnerResource($partner->fresh()),
            "Partner rejected. Reason: {$reason}",
        );
    }

    public function suspendPartner(Request $request, Partner $partner): JsonResponse
    {
        $reason = $request->string('reason')->toString();

        $partner->update(['status' => PartnerStatus::Suspended]);

        return ApiResponse::success(
            new PartnerResource($partner->fresh()),
            "Partner suspended. Reason: {$reason}",
        );
    }
}
