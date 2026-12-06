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
use App\Models\Review;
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
        $lat = $request->filled('lat') ? (float) $request->input('lat') : null;
        $lng = $request->filled('lng') ? (float) $request->input('lng') : null;
        $sort = $request->string('sort', $lat !== null && $lng !== null ? 'nearest' : 'closing_soon')->toString();

        $query = Food::query()
            ->select('foods.*')
            ->with(['category', 'partner'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->where('foods.status', FoodStatus::Available)
            ->where('foods.stock', '>', 0)
            ->whereHas('partner', fn ($q) => $q->where('status', PartnerStatus::Approved));

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('foods.name', 'like', "%{$search}%")
                    ->orWhere('foods.description', 'like', "%{$search}%")
                    ->orWhereHas('partner', fn ($p) => $p->where('business_name', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%"));
            });
        }

        if ($area !== '') {
            $query->whereHas('partner', fn ($p) => $p->where('address', 'like', "%{$area}%")
                ->orWhere('description', 'like', "%{$area}%"));
        }

        if ($categoryId > 0) {
            $query->where('foods.category_id', $categoryId);
        }

        if ($partnerId > 0) {
            $query->where('foods.partner_id', $partnerId);
        }

        if ($sort === 'cheapest') {
            $query->orderBy('foods.rescue_price');
        } elseif ($sort === 'highest_discount') {
            $query->orderByRaw('(foods.original_price - foods.rescue_price) * 1.0 / foods.original_price DESC');
        } elseif ($sort === 'nearest' && $lat !== null && $lng !== null) {
            $query->join('partners', 'partners.id', '=', 'foods.partner_id')
                ->whereNotNull('partners.latitude')
                ->whereNotNull('partners.longitude')
                ->orderByRaw(
                    '((partners.latitude - ?) * (partners.latitude - ?) + (partners.longitude - ?) * (partners.longitude - ?)) ASC',
                    [$lat, $lat, $lng, $lng]
                );
        } else {
            $query->orderBy('foods.pickup_end');
        }

        $foods = $query->paginate(9)->withQueryString();

        if ($lat !== null && $lng !== null) {
            $foods->getCollection()->each(function (Food $food) use ($lat, $lng): void {
                $food->setAttribute('distance_km', $food->partner?->distanceTo($lat, $lng));
            });
        }

        $categories = Category::query()->orderBy('name')->get();

        $allApprovedPartners = Partner::query()
            ->where('status', PartnerStatus::Approved)
            ->withCount(['foods' => fn ($q) => $q->where('status', FoodStatus::Available)->where('stock', '>', 0)])
            ->orderByDesc('logo')
            ->orderByDesc('foods_count')
            ->get();

        $featuredPartners = $allApprovedPartners->take(8);

        $mapPartners = $allApprovedPartners
            ->filter(fn (Partner $p): bool => $p->latitude !== null && $p->longitude !== null)
            ->map(fn (Partner $p): array => [
                'id' => $p->id,
                'name' => $p->business_name,
                'address' => $p->address ?? 'Bali',
                'lat' => (float) $p->latitude,
                'lng' => (float) $p->longitude,
                'maps_url' => $p->maps_url,
                'closing' => $p->closing_time ? substr((string) $p->closing_time, 0, 5) : null,
                'foods_count' => (int) $p->foods_count,
                'distance_km' => ($lat !== null && $lng !== null) ? $p->distanceTo($lat, $lng) : null,
                'url' => route('home', ['partner' => $p->id]).'#katalog',
            ])
            ->values();

        $heroFoods = Food::query()
            ->with('partner')
            ->where('status', FoodStatus::Available)
            ->where('stock', '>', 0)
            ->whereNotNull('image')
            ->limit(3)
            ->get();

        $flashFoods = Food::query()
            ->with(['category', 'partner'])
            ->where('status', FoodStatus::Available)
            ->where('stock', '>', 0)
            ->where('stock', '<=', 6)
            ->whereHas('partner', fn ($q) => $q->where('status', PartnerStatus::Approved))
            ->orderBy('stock')
            ->orderBy('pickup_end')
            ->limit(4)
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
            'mapPartners' => $mapPartners,
            'heroFoods' => $heroFoods,
            'flashFoods' => $flashFoods,
            'stats' => $stats,
            'areas' => ['Seminyak', 'Ubud', 'Jimbaran', 'Nusa Dua', 'Canggu', 'Denpasar'],
            'filters' => [
                'search' => $search,
                'area' => $area,
                'category' => $categoryId,
                'partner' => $partnerId,
                'sort' => $sort,
                'lat' => $lat,
                'lng' => $lng,
            ],
        ]);
    }

    public function show(Request $request, Food $food): View
    {
        $food->load(['category', 'partner', 'reviews.user'])
            ->loadAvg('reviews', 'rating')
            ->loadCount('reviews');

        $isFavorited = $request->user() !== null
            && $food->favorites()->where('user_id', $request->user()->id)->exists();

        $otherFoods = Food::query()
            ->with(['category', 'partner'])
            ->withAvg('reviews', 'rating')
            ->where('partner_id', $food->partner_id)
            ->whereKeyNot($food->id)
            ->where('status', FoodStatus::Available)
            ->where('stock', '>', 0)
            ->limit(3)
            ->get();

        return view('web.foods.show', [
            'food' => $food,
            'isFavorited' => $isFavorited,
            'otherFoods' => $otherFoods,
        ]);
    }

    public function partnerShow(Partner $partner): View
    {
        if ($partner->status !== PartnerStatus::Approved) {
            abort(404);
        }

        $foods = $partner->foods()
            ->with(['category', 'partner'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->where('status', FoodStatus::Available)
            ->where('stock', '>', 0)
            ->orderBy('pickup_end')
            ->get();

        $reviews = Review::query()
            ->with(['user', 'food'])
            ->whereHas('food', fn ($q) => $q->where('partner_id', $partner->id))
            ->latest()
            ->limit(10)
            ->get();

        $avgRating = $reviews->avg('rating');

        return view('web.partners.show', [
            'partner' => $partner,
            'foods' => $foods,
            'reviews' => $reviews,
            'avgRating' => $avgRating !== null ? round((float) $avgRating, 1) : null,
        ]);
    }
}
