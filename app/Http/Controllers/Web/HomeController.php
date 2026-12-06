<?php

namespace App\Http\Controllers\Web;

use App\Enums\FoodStatus;
use App\Enums\OrderStatus;
use App\Enums\PartnerStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Food;
use App\Models\OrderItem;
use App\Models\Partner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $area = trim($request->string('area')->toString());
        $categoryId = $request->integer('category');
        $partnerId = $request->integer('partner');
        $sort = $request->string('sort', 'closing_soon')->toString();

        $query = Food::query()
            ->with(['category', 'partner'])
            ->where('status', FoodStatus::Available)
            ->where('stock', '>', 0)
            ->whereHas('partner', fn ($q) => $q->where('status', PartnerStatus::Approved));

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('partner', fn ($p) => $p->where('business_name', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%"));
            });
        }

        if ($area !== '') {
            $query->whereHas('partner', fn ($p) => $p->where('address', 'like', "%{$area}%")
                ->orWhere('description', 'like', "%{$area}%"));
        }

        if ($categoryId > 0) {
            $query->where('category_id', $categoryId);
        }

        if ($partnerId > 0) {
            $query->where('partner_id', $partnerId);
        }

        match ($sort) {
            'cheapest' => $query->orderBy('rescue_price'),
            'highest_discount' => $query->orderByRaw('(original_price - rescue_price) * 1.0 / original_price DESC'),
            default => $query->orderBy('pickup_end'),
        };

        $foods = $query->paginate(9)->withQueryString();
        $categories = Category::query()->orderBy('name')->get();

        $featuredPartners = Partner::query()
            ->where('status', PartnerStatus::Approved)
            ->withCount(['foods' => fn ($q) => $q->where('status', FoodStatus::Available)->where('stock', '>', 0)])
            ->orderByDesc('logo')
            ->orderByDesc('foods_count')
            ->limit(8)
            ->get();

        $heroFoods = Food::query()
            ->with('partner')
            ->where('status', FoodStatus::Available)
            ->where('stock', '>', 0)
            ->whereNotNull('image')
            ->limit(3)
            ->get();

        $stats = Cache::remember('web:home:stats', now()->addMinutes(2), fn (): array => [
            'available_foods' => Food::query()
                ->where('status', FoodStatus::Available)
                ->where('stock', '>', 0)
                ->count(),
            'active_partners' => Partner::query()
                ->where('status', PartnerStatus::Approved)
                ->count(),
            'portions_rescued' => (int) OrderItem::query()
                ->whereHas('order', fn ($q) => $q->where('status', OrderStatus::Completed))
                ->sum('quantity'),
        ]);

        return view('web.home', [
            'foods' => $foods,
            'categories' => $categories,
            'featuredPartners' => $featuredPartners,
            'heroFoods' => $heroFoods,
            'stats' => $stats,
            'areas' => ['Seminyak', 'Ubud', 'Jimbaran', 'Nusa Dua', 'Canggu', 'Denpasar'],
            'filters' => [
                'search' => $search,
                'area' => $area,
                'category' => $categoryId,
                'partner' => $partnerId,
                'sort' => $sort,
            ],
        ]);
    }

    public function show(Food $food): View
    {
        $food->load(['category', 'partner', 'reviews.user']);

        $otherFoods = Food::query()
            ->with(['category', 'partner'])
            ->where('partner_id', $food->partner_id)
            ->whereKeyNot($food->id)
            ->where('status', FoodStatus::Available)
            ->where('stock', '>', 0)
            ->limit(3)
            ->get();

        return view('web.foods.show', [
            'food' => $food,
            'otherFoods' => $otherFoods,
        ]);
    }
}
