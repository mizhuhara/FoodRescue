<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ImpactService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ImpactController extends Controller
{
    public function __construct(private ImpactService $impactService) {}

    public function customerImpact(): JsonResponse
    {
        $personal = $this->impactService->customerMetrics(request()->user());
        $community = $this->impactService->communityMetrics();

        return ApiResponse::success([
            'food_rescued' => $personal['portions'],
            'orders_completed' => $personal['orders'],
            'total_spent' => $personal['total_spent'],
            'money_saved' => $personal['money_saved'],
            'co2_saved_kg' => $personal['co2_kg'],
            'water_saved_liters' => $personal['water_liters'],
            'avg_rating' => $personal['avg_rating'],
            'level' => $personal['level'],
            'next_level_target' => $personal['next_target'],
            'community' => [
                'total_portions_rescued' => $community['portions'],
                'total_co2_saved_kg' => $community['co2_kg'],
                'total_partners' => $community['partners'],
            ],
        ], 'Customer impact retrieved.');
    }

    public function partnerImpact(): JsonResponse
    {
        $partner = request()->user()->partner;

        if (! $partner) {
            return ApiResponse::error('Partner profile not found.', 404);
        }

        return ApiResponse::success(
            $this->impactService->partnerMetrics($partner),
            'Partner impact retrieved.'
        );
    }
}
