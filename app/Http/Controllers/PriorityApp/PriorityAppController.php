<?php

namespace App\Http\Controllers\PriorityApp;

use App\Http\Controllers\Controller;
use App\Services\PriorityApp\PriorityAppService;
use Illuminate\Http\Request;

class PriorityAppController extends Controller
{
    protected PriorityAppService $priorityAppService;

    public function __construct(PriorityAppService $priorityAppService)
    {
        $this->priorityAppService = $priorityAppService;
    }

    /**
     * Display the Priority Application processing dashboard / list view.
     */
    public function index(Request $request)
    {
        return view('priority_app.index');
    }

    /**
     * Get application preview details for modal view.
     */
    public function getDetails(Request $request, $family_id)
    {
        $lgdDistrictCode = $request->query('lgd_district_code') ? (int) $request->query('lgd_district_code') : null;
        $data = $this->priorityAppService->getApplicationPreviewData($family_id, $lgdDistrictCode);

        if (empty($data)) {
            return response()->json(['status' => 'error', 'message' => 'Application details not found.'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $data]);
    }
}
