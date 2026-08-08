<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Services\VisualDashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class VisualDashboardController extends Controller
{
    public function __construct(
        protected VisualDashboardService $dashboardService
    ) {
    }

    /**
     * Display the District Portlet Visual Dashboard page.
     */
    public function districtPorlet(Request $request)
    {
        $districtCount = Cache::remember('visual_dashboard.district_count', 600, function () {
            return District::where('is_active', 1)->count() ?: 23;
        });

        return view('visualDashboard.district-protlet', compact('districtCount'));
    }

    /**
     * Return JSON breakdown of district application counts.
     */
    public function getDistrictCounts(Request $request): JsonResponse
    {
        $data = $this->dashboardService->getDistrictMetrics();

        return response()->json($data);
    }
}
