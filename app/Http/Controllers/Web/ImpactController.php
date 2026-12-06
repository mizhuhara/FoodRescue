<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\ImpactService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ImpactController extends Controller
{
    public function __construct(private ImpactService $impactService) {}

    public function index(Request $request): View
    {
        $community = $this->impactService->communityMetrics();
        $personal = $request->user()
            ? $this->impactService->customerMetrics($request->user())
            : null;

        return view('web.impact.index', [
            'community' => $community,
            'personal' => $personal,
        ]);
    }
}
