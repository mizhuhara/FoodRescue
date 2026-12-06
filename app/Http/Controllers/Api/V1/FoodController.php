<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\FoodResource;
use App\Models\Food;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FoodController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Food::query()
            ->select('foods.*')
            ->with(['category', 'partner'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->where('foods.status', 'AVAILABLE')
            ->where('foods.stock', '>', 0)
            ->where('foods.pickup_end', '>', now()->format('H:i:s'));

        if ($search = $request->string('search')->toString()) {
            $query->where(function ($q) use ($search): void {
                $q->where('foods.name', 'like', "%{$search}%")
                    ->orWhereHas('partner', fn ($p) => $p->where('business_name', 'like', "%{$search}%"));
            });
        }

        if ($categoryId = $request->integer('category_id')) {
            $query->where('foods.category_id', $categoryId);
        }

        $user = $request->user();
        $lat = $request->filled('lat') ? (float) $request->input('lat') : ($user?->latitude !== null ? (float) $user->latitude : null);
        $lng = $request->filled('lng') ? (float) $request->input('lng') : ($user?->longitude !== null ? (float) $user->longitude : null);

        $sort = $request->string('sort')->toString();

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

        $foods = $query->paginate($request->integer('per_page', 15));

        if ($lat !== null && $lng !== null) {
            $foods->getCollection()->each(function (Food $food) use ($lat, $lng): void {
                $food->setAttribute('distance_km', $food->partner?->distanceTo($lat, $lng));
            });
        }

        return FoodResource::collection($foods)
            ->additional(['success' => true, 'message' => 'Foods retrieved successfully.'])
            ->response();
    }

    public function show(Request $request, Food $food): JsonResponse
    {
        $food->load(['category', 'partner'])
            ->loadAvg('reviews', 'rating')
            ->loadCount('reviews');

        $user = $request->user();
        $lat = $request->filled('lat') ? (float) $request->input('lat') : ($user?->latitude !== null ? (float) $user->latitude : null);
        $lng = $request->filled('lng') ? (float) $request->input('lng') : ($user?->longitude !== null ? (float) $user->longitude : null);

        if ($lat !== null && $lng !== null) {
            $food->setAttribute('distance_km', $food->partner?->distanceTo($lat, $lng));
        }

        return ApiResponse::success(
            new FoodResource($food),
            'Food retrieved successfully.'
        );
    }
}
