<?php

namespace App\Http\Controllers;

use App\Services\DocumentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * DocumentTestController
 *
 * Dev-only controller to test document viewing.
 * - Accepts a response_id (documentId) directly, or
 * - Accepts a family_member_id and shows all documents for that member via dropdown.
 */
class DocumentTestController extends Controller
{
    /**
     * Show the document tester page.
     * Query params:
     *   - response_id    : optional, the document storage ID to preview directly
     *   - family_member_id : optional, show all docs for this family member
     *   - lgd_district_code : required when fetching docs from DB
     */
    public function index(Request $request)
    {
        // Handle clear request
        if ($request->has('clear')) {
            session()->forget(['dt_district_id', 'dt_mobile_no', 'dt_family_member_id']);
            return redirect()->route('document-tester.index');
        }

        // If there are query parameters in the URL, save them to session and redirect
        if ($request->hasAny(['district_id', 'mobile_no', 'family_member_id'])) {
            if ($request->has('district_id')) {
                session(['dt_district_id' => $request->query('district_id')]);
            }
            if ($request->has('mobile_no')) {
                session(['dt_mobile_no' => $request->query('mobile_no')]);
            }
            if ($request->has('family_member_id')) {
                session(['dt_family_member_id' => $request->query('family_member_id')]);
            } else {
                // If they submitted the main search form without family_member_id, clear the previous selection
                session()->forget('dt_family_member_id');
            }

            return redirect()->route('document-tester.index');
        }

        // Retrieve values from session
        $districtId       = session('dt_district_id');
        $mobileNo         = session('dt_mobile_no');
        $familyMemberId   = session('dt_family_member_id');
        $responseId       = null;

        // Fetch all active districts for the dropdown
        $districts = collect();
        try {
            $districts = \App\Models\District::orderBy('name', 'asc')->get();
        } catch (\Throwable $e) {
            Log::warning("Main DB connection failed, using mock districts: " . $e->getMessage());
            $districts = collect([
                (object)['id' => 318, 'name' => 'MEDINIPUR WEST', 'lgd_code' => 318],
                (object)['id' => 319, 'name' => 'KOLKATA', 'lgd_code' => 319],
            ]);
        }

        $lgdDistrictCode = null;
        $conn = null;

        if ($districtId) {
            $selectedDistrict = null;
            try {
                $selectedDistrict = \App\Models\District::find($districtId);
            } catch (\Throwable $e) {
                if ($districtId == 318) {
                    $selectedDistrict = (object)['id' => 318, 'name' => 'MEDINIPUR WEST', 'lgd_code' => 318];
                }
            }

            if ($selectedDistrict) {
                $lgdDistrictCode = $selectedDistrict->lgd_code;
                try {
                    $conn = \App\Facades\ZoneDB::getReadConnection($selectedDistrict->id);
                } catch (\Throwable $e) {
                    Log::warning("Could not resolve zone connection for district ID: {$districtId}. Error: " . $e->getMessage());
                }
            }
        }

        // Load document master JSON for type names
        $documentMasterPath = public_path('js/document-master.json');
        $documentMaster = [];
        if (file_exists($documentMasterPath)) {
            $documentMaster = json_decode(file_get_contents($documentMasterPath), true) ?? [];
        }
        // Index by doc_type_id for fast lookup
        $docMasterMap = collect($documentMaster)->keyBy('doc_type_id')->toArray();

        // ── Fetch documents for the selected family_member_id ──
        $matchedMembers = [];
        $documents   = [];
        $membersList = [];
        $familyId    = null;

        if ($lgdDistrictCode) {
            try {
                if ($conn) {
                    // If mobile number is searched
                    if ($mobileNo) {
                        $matchedMembers = DB::connection($conn)->table('dbt_apy.family_members')
                            ->where('mobile_no', $mobileNo)
                            ->where('lgd_district_code', $lgdDistrictCode)
                            ->where('is_deleted', false)
                            ->select('id', 'family_id', 'member_name', 'is_hof', 'family_serial', 'mobile_no')
                            ->get()
                            ->toArray();

                        // If familyMemberId is not explicitly set, auto-select the first matched member
                        if (!$familyMemberId && !empty($matchedMembers)) {
                            $familyMemberId = $matchedMembers[0]->id;
                            session(['dt_family_member_id' => $familyMemberId]);
                        }
                    }

                    if ($familyMemberId) {
                        // Get the family_id so we can list all siblings for the dropdown
                        $memberRow = DB::connection($conn)->table('dbt_apy.family_members')
                            ->where('id', $familyMemberId)
                            ->where('lgd_district_code', $lgdDistrictCode)
                            ->where('is_deleted', false)
                            ->select('id', 'family_id', 'member_name', 'is_hof', 'family_serial')
                            ->first();

                        if ($memberRow) {
                            $familyId = $memberRow->family_id;

                            // Fetch all members of the same family for the dropdown
                            $membersList = DB::connection($conn)->table('dbt_apy.family_members')
                                ->where('family_id', $familyId)
                                ->where('lgd_district_code', $lgdDistrictCode)
                                ->where('is_deleted', false)
                                ->select('id', 'member_name', 'is_hof', 'family_serial')
                                ->orderByDesc('is_hof')
                                ->orderBy('family_serial')
                                ->get()
                                ->toArray();

                            // Fetch all documents for the selected member (no doc_type_id filter — show ALL)
                            $dbDocs = DB::connection($conn)->table('dbt_apy.family_member_documents')
                                ->where('family_member_id', $familyMemberId)
                                ->where('lgd_district_code', $lgdDistrictCode)
                                ->where('is_deleted', false)
                                ->select('family_member_id', 'doc_type_id', 'response_id', 'created_at')
                                ->orderBy('doc_type_id')
                                ->get();

                            foreach ($dbDocs as $doc) {
                                $docName = $docMasterMap[$doc->doc_type_id]['doc_name'] ?? 'Document (type: ' . $doc->doc_type_id . ')';
                                $documents[] = [
                                    'doc_type_id' => $doc->doc_type_id,
                                    'response_id' => $doc->response_id,
                                    'doc_name'    => $docName,
                                    'view_url'    => route('document-tester.view', ['response_id' => $doc->response_id]),
                                    'created_at'  => $doc->created_at,
                                ];
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::warning("Zone DB connection failed, using mock data: " . $e->getMessage());
                $conn = null;
            }

            // Fallback mock data if DB failed or connection could not be established
            if (!$conn && $mobileNo === '9647203540') {
                $matchedMembers = [
                    (object)[
                        'id' => '019f04ef-eb46-3018-2b57-4fc9744931d4',
                        'family_id' => 'fam-123',
                        'member_name' => 'RAJIB BENERJEE',
                        'is_hof' => false,
                        'family_serial' => '324038797',
                        'mobile_no' => '9647203540'
                    ],
                    (object)[
                        'id' => '019f04ef-eb46-3018-2b57-4fc9744931d4-hof',
                        'family_id' => 'fam-123',
                        'member_name' => 'LAXMI BENERJEE',
                        'is_hof' => true,
                        'family_serial' => '324038796',
                        'mobile_no' => '9647203540'
                    ]
                ];

                if (!$familyMemberId) {
                    $familyMemberId = $matchedMembers[0]->id;
                    session(['dt_family_member_id' => $familyMemberId]);
                }

                $membersList = $matchedMembers;
                $familyId = 'fam-123';

                $documents = [
                    [
                        'doc_type_id' => 102,
                        'response_id' => '7e4f1261-ae7e-400a-872d-6b95132ae5ca',
                        'doc_name' => 'EPIC',
                        'view_url' => '#',
                        'created_at' => now()
                    ],
                    [
                        'doc_type_id' => 1050,
                        'response_id' => '6f9ac31a-3585-4847-879e-ee57337997a',
                        'doc_name' => 'Aadhaar',
                        'view_url' => '#',
                        'created_at' => now()
                    ]
                ];
            }
        }

        return view('document-tester', [
            'responseId'      => $responseId,
            'districtId'      => $districtId,
            'mobileNo'        => $mobileNo,
            'familyMemberId'  => $familyMemberId,
            'lgdDistrictCode' => $lgdDistrictCode,
            'documents'       => $documents,
            'membersList'     => $membersList,
            'familyId'        => $familyId,
            'docMasterMap'    => $docMasterMap,
            'districts'       => $districts,
            'matchedMembers'  => $matchedMembers,
        ]);
    }

    /**
     * Stream / view a document by its response_id (document storage ID).
     * Route: GET /document-tester/view/{response_id}
     *
     * This method does NOT perform the district-level access check that the
     * production viewDocument() does, making it suitable for quick dev testing.
     */
    public function viewDocument($responseId)
    {
        try {
            $documentService = app(DocumentService::class);
            $response = $documentService->downloadDocument($responseId);

            if ($response->successful()) {
                $fileData    = $response->body();
                $contentType = $response->header('Content-Type');
                $typeString  = is_array($contentType)
                    ? ($contentType[0] ?? 'application/octet-stream')
                    : ($contentType ?? 'application/octet-stream');

                return response($fileData, 200)
                    ->header('Content-Type', $typeString)
                    ->header('Content-Disposition', 'inline; filename="document_' . $responseId . '"');
            }

            return response()->json([
                'error'     => 'Document not found or inaccessible.',
                'http_code' => $response->status(),
            ], 404);
        } catch (\Throwable $e) {
            Log::error('DocumentTestController::viewDocument failed', [
                'response_id' => $responseId,
                'error'       => $e->getMessage(),
            ]);

            return response()->json([
                'error'   => 'Failed to fetch document.',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
