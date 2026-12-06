<?php

namespace App\Http\Controllers\Web;

use App\Enums\OrderStatus;
use App\Enums\PartnerStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Partner;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ImpactController extends Controller
{
    public function index(Request $request): View
    {
        $communityPortions = (int) OrderItem::query()
            ->whereHas('order', fn ($q) => $q->where('status', OrderStatus::Completed))
            ->sum('quantity');

        $communityOrders = Order::query()
            ->where('status', OrderStatus::Completed)
            ->count();

        $communitySaved = (int) (Order::query()
            ->where('orders.status', OrderStatus::Completed)
            ->join('order_items', 'orders.id', '=', 'order_items.order_id')
            ->join('foods', 'order_items.food_id', '=', 'foods.id')
            ->selectRaw('SUM(CASE WHEN foods.original_price > order_items.unit_price THEN (foods.original_price - order_items.unit_price) * order_items.quantity ELSE 0 END) as saved')
            ->value('saved') ?? 0);

        $community = [
            'portions' => $communityPortions,
            'orders' => $communityOrders,
            'co2_kg' => round($communityPortions * 2.5, 1),
            'water_liters' => $communityPortions * 1000,
            'money_saved' => $communitySaved,
            'partners' => Partner::query()->where('status', PartnerStatus::Approved)->count(),
        ];

        $personal = null;
        if ($user = $request->user()) {
            $portions = (int) ($user->orders()
                ->where('orders.status', OrderStatus::Completed)
                ->join('order_items', 'orders.id', '=', 'order_items.order_id')
                ->sum('order_items.quantity') ?? 0);

            $moneySaved = (int) ($user->orders()
                ->where('orders.status', OrderStatus::Completed)
                ->join('order_items', 'orders.id', '=', 'order_items.order_id')
                ->join('foods', 'order_items.food_id', '=', 'foods.id')
                ->selectRaw('SUM(CASE WHEN foods.original_price > order_items.unit_price THEN (foods.original_price - order_items.unit_price) * order_items.quantity ELSE 0 END) as saved')
                ->value('saved') ?? 0);

            [$level, $nextTarget] = match (true) {
                $portions >= 15 => ['Pahlawan Lingkungan Bali', 30],
                $portions >= 5 => ['Pejuang Zero Waste', 15],
                $portions >= 1 => ['Penyelamat Pangan', 5],
                default => ['Pemula', 3],
            };

            $personal = [
                'portions' => $portions,
                'orders' => $user->orders()->where('status', OrderStatus::Completed)->count(),
                'money_saved' => $moneySaved,
                'co2_kg' => round($portions * 2.5, 1),
                'water_liters' => $portions * 1000,
                'level' => $level,
                'next_target' => $nextTarget,
                'progress_pct' => min(100, (int) round(($portions / max(1, $nextTarget)) * 100)),
            ];
        }

        return view('web.impact.index', [
            'community' => $community,
            'personal' => $personal,
        ]);
    }
}
