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
        $districtId = session('dt_district_id');
        $mobileNo = session('dt_mobile_no');
        $familyMemberId = session('dt_family_member_id');
        $responseId = null;

        // Fetch all active districts for the dropdown
        $districts = collect();
        try {
            $districts = \App\Models\District::orderBy('name', 'asc')->get();
        } catch (\Throwable $e) {
            $errorMsg = "Main DB connection failed: " . $e->getMessage();
            session()->flash('error', $errorMsg);
            session()->flash('toastr', [
                'type' => 'error',
                'message' => $errorMsg,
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
                    $selectedDistrict = (object) ['id' => 318, 'name' => 'MEDINIPUR WEST', 'lgd_code' => 318];
                }
            }

            if ($selectedDistrict) {
                $lgdDistrictCode = $selectedDistrict->lgd_code;
                try {
                    $conn = \App\Facades\ZoneDB::getReadConnection($selectedDistrict->id);
                } catch (\Throwable $e) {
                    $errorMsg = "Could not resolve zone connection for district ID: {$districtId}. Error: " . $e->getMessage();
                    session()->flash('error', $errorMsg);
                    session()->flash('toastr', [
                        'type' => 'error',
                        'message' => $errorMsg,
                    ]);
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
        $documents = [];
        $membersList = [];
        $familyId = null;

        if ($lgdDistrictCode) {
            try {
                if ($conn) {
                    // If mobile number is searched
                    if ($mobileNo) {
                        $matchedMembers = DB::connection($conn)->table('dbt_apy.family_members')
                            ->where('lgd_district_code', $lgdDistrictCode)
                            ->where('mobile_no', $mobileNo)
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
                            ->where('lgd_district_code', $lgdDistrictCode)
                            ->where('id', $familyMemberId)
                            ->where('is_deleted', false)
                            ->select('id', 'family_id', 'member_name', 'is_hof', 'family_serial')
                            ->first();

                        if ($memberRow) {
                            $familyId = $memberRow->family_id;

                            // Fetch all members of the same family for the dropdown
                            $membersList = DB::connection($conn)->table('dbt_apy.family_members')
                                ->where('lgd_district_code', $lgdDistrictCode)
                                ->where('family_id', $familyId)
                                ->where('is_deleted', false)
                                ->select('id', 'member_name', 'is_hof', 'family_serial')
                                ->orderByDesc('is_hof')
                                ->orderBy('family_serial')
                                ->get()
                                ->toArray();

                            // Fetch all documents for the selected member (no doc_type_id filter — show ALL)
                            $dbDocs = DB::connection($conn)->table('dbt_apy.family_member_documents')
                                ->where('lgd_district_code', $lgdDistrictCode)
                                ->where('family_member_id', $familyMemberId)
                                ->where('is_deleted', false)
                                ->select('family_member_id', 'doc_type_id', 'response_id', 'created_at')
                                ->orderBy('doc_type_id')
                                ->get();

                            foreach ($dbDocs as $doc) {
                                $docName = $docMasterMap[$doc->doc_type_id]['doc_name'] ?? 'Document (type: ' . $doc->doc_type_id . ')';
                                $documents[] = [
                                    'doc_type_id' => $doc->doc_type_id,
                                    'response_id' => $doc->response_id,
                                    'doc_name' => $docName,
                                    'view_url' => route('document-tester.view', ['response_id' => $doc->response_id]),
                                    'created_at' => $doc->created_at,
                                ];
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {
                session()->flash('error', $e->getMessage());
                // Log::warning("Zone DB connection failed, using mock data: " . $e->getMessage());
                $conn = null;
            }
        }

        return view('document-tester', [
            'responseId' => $responseId,
            'districtId' => $districtId,
            'mobileNo' => $mobileNo,
            'familyMemberId' => $familyMemberId,
            'lgdDistrictCode' => $lgdDistrictCode,
            'documents' => $documents,
            'membersList' => $membersList,
            'familyId' => $familyId,
            'docMasterMap' => $docMasterMap,
            'districts' => $districts,
            'matchedMembers' => $matchedMembers,
        ]);
    }

    /**
     * Dedicated page to look up and view a document from dbt_apy.family_member_documents
     * by response_id with optional district selection.
     * Route: GET /document-response-viewer
     *
     * @param Request $request
     */
    public function viewByResponseId(Request $request)
    {
        // Handle clear request
        if ($request->has('clear')) {
            session()->forget(['drv_district_id', 'drv_response_id']);
            return redirect()->route('document-tester.response-viewer');
        }

        // If there are query parameters in the URL, save them to session and redirect
        if ($request->hasAny(['district_id', 'response_id'])) {
            if ($request->has('district_id')) {
                session(['drv_district_id' => $request->query('district_id')]);
            }
            if ($request->has('response_id')) {
                session(['drv_response_id' => $request->query('response_id')]);
            }

            return redirect()->route('document-tester.response-viewer');
        }

        // Retrieve values from session
        $districtId = session('drv_district_id');
        $responseId = trim(session('drv_response_id', ''));

        // Fetch all active districts for the dropdown
        $districts = collect();
        try {
            $districts = \App\Models\District::orderBy('name', 'asc')->get();
        } catch (\Throwable $e) {
            $errorMsg = "Main DB connection failed: " . $e->getMessage();
            session()->flash('error', $errorMsg);
            session()->flash('toastr', [
                'type' => 'error',
                'message' => $errorMsg,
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
                    $selectedDistrict = (object) ['id' => 318, 'name' => 'MEDINIPUR WEST', 'lgd_code' => 318];
                }
            }

            if ($selectedDistrict) {
                $lgdDistrictCode = $selectedDistrict->lgd_code;
                try {
                    $conn = \App\Facades\ZoneDB::getReadConnection($selectedDistrict->id);
                } catch (\Throwable $e) {
                    $errorMsg = "Could not resolve zone connection for district ID: {$districtId}. Error: " . $e->getMessage();
                    session()->flash('error', $errorMsg);
                    session()->flash('toastr', [
                        'type' => 'error',
                        'message' => $errorMsg,
                    ]);
                }
            }
        }

        // Load document master JSON for type names
        $documentMasterPath = public_path('js/document-master.json');
        $documentMaster = [];
        if (file_exists($documentMasterPath)) {
            $documentMaster = json_decode(file_get_contents($documentMasterPath), true) ?? [];
        }
        $docMasterMap = collect($documentMaster)->keyBy('doc_type_id')->toArray();

        $searched = !empty($responseId);
        $result   = null;

        if ($searched) {
            $result = $this->findDocumentByResponseId($responseId, $docMasterMap, $lgdDistrictCode, $conn);
        }

        return view('document-response-viewer', [
            'responseId'      => $responseId,
            'districtId'      => $districtId,
            'lgdDistrictCode' => $lgdDistrictCode,
            'districts'       => $districts,
            'searched'        => $searched,
            'result'          => $result,
        ]);
    }

    /**
     * Search dbt_apy.family_member_documents across database zone connections using response_id and optional lgd_district_code.
     *
     * @param string $responseId
     * @param array $docMasterMap
     * @param int|string|null $lgdDistrictCode
     * @param string|null $preferredConn
     * @return array|null
     */
    public function findDocumentByResponseId(string $responseId, array $docMasterMap = [], $lgdDistrictCode = null, ?string $preferredConn = null): ?array
    {
        $responseId = trim($responseId);
        if (empty($responseId)) {
            return null;
        }

        // Build list of candidate connections across active zones and default DB
        $candidateConnections = [];
        if (!empty($preferredConn)) {
            $candidateConnections[] = $preferredConn;
        }

        $zones = config('zone_database.zones', []);
        foreach ($zones as $zone) {
            if (!empty($zone['zone_read'])) {
                $candidateConnections[] = $zone['zone_read'];
            }
        }
        $candidateConnections = array_unique(array_filter(array_merge($candidateConnections, [
            'zone1_read',
            'zone2_read',
            config('database.default', 'pgsql'),
        ])));

        foreach ($candidateConnections as $connName) {
            try {
                $docQuery = DB::connection($connName)->table('dbt_apy.family_member_documents');

                if (!empty($lgdDistrictCode)) {
                    $docQuery->where('lgd_district_code', $lgdDistrictCode);
                }

                $docQuery->where('response_id', $responseId);

                $docRow = $docQuery->first();

                if ($docRow) {
                    $docLgdDistrictCode = $docRow->lgd_district_code ?? $lgdDistrictCode;

                    $memberRow = null;
                    if (!empty($docRow->family_member_id)) {
                        try {
                            $memberQuery = DB::connection($connName)->table('dbt_apy.family_members');
                            if (!empty($docLgdDistrictCode)) {
                                $memberQuery->where('lgd_district_code', $docLgdDistrictCode);
                            }
                            $memberQuery->where('id', $docRow->family_member_id);
                            $memberRow = $memberQuery->first();
                        } catch (\Throwable $e) {
                            // ignore member lookup error
                        }
                    }

                    $familyRow = null;
                    if ($memberRow && !empty($memberRow->family_id)) {
                        try {
                            $familyQuery = DB::connection($connName)->table('dbt_apy.families');
                            if (!empty($docLgdDistrictCode)) {
                                $familyQuery->where('lgd_district_code', $docLgdDistrictCode);
                            }
                            $familyQuery->where('family_id', $memberRow->family_id);
                            $familyRow = $familyQuery->first();
                        } catch (\Throwable $e) {
                            // ignore family lookup error
                        }
                    }

                    $district = null;
                    $districtName = null;
                    if (!empty($docLgdDistrictCode)) {
                        try {
                            $district = \App\Models\District::where('lgd_code', $docLgdDistrictCode)->first();
                            $districtName = $district ? $district->name : ('LGD ' . $docLgdDistrictCode);
                        } catch (\Throwable $e) {
                            $districtName = 'LGD ' . $docLgdDistrictCode;
                        }
                    }

                    $docTypeId = $docRow->doc_type_id ?? null;
                    $docName = $docMasterMap[$docTypeId]['doc_name'] ?? ($docTypeId ? "Document Type {$docTypeId}" : 'Unknown Document');

                    return [
                        'found'             => true,
                        'connection'        => $connName,
                        'document'          => $docRow,
                        'member'            => $memberRow,
                        'family'            => $familyRow,
                        'district'          => $district,
                        'doc_name'          => $docName,
                        'district_name'     => $districtName ?? 'N/A',
                        'response_id'       => $responseId,
                        'doc_type_id'       => $docTypeId,
                        'family_member_id'  => $docRow->family_member_id ?? null,
                        'member_name'       => $memberRow->member_name ?? 'N/A',
                        'is_hof'            => (bool)($memberRow->is_hof ?? false),
                        'family_serial'     => $memberRow->family_serial ?? null,
                        'family_id'         => $memberRow->family_id ?? ($familyRow->family_id ?? 'N/A'),
                        'mobile_no'         => $memberRow->mobile_no ?? 'N/A',
                        'lgd_district_code' => $docLgdDistrictCode,
                        'created_at'        => $docRow->created_at ?? null,
                        'updated_at'        => $docRow->updated_at ?? null,
                        'created_by'        => $docRow->created_by ?? null,
                        'is_deleted'        => (bool)($docRow->is_deleted ?? false),
                        'view_url'          => route('document-tester.view', ['response_id' => $responseId]),
                    ];
                }
            } catch (\Throwable $e) {
                // Connection or query failed on this connection, try next
                continue;
            }
        }

        return null;
    }

    /**
     * Stream / view a document by its response_id (document storage ID).
     * Route: GET /document-tester/view/{response_id}
     *
     * This method fetches the document from the document service and streams it inline.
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
                    ? ($contentType[0] ?? '')
                    : ($contentType ?? '');

                // Magic byte detection if content-type is generic or missing
                if (empty($typeString) || str_contains($typeString, 'octet-stream') || str_contains($typeString, 'text/plain')) {
                    if (str_starts_with($fileData, '%PDF-')) {
                        $typeString = 'application/pdf';
                    } elseif (str_starts_with($fileData, "\xFF\xD8\xFF")) {
                        $typeString = 'image/jpeg';
                    } elseif (str_starts_with($fileData, "\x89PNG\x0D\x0A\x1A\x0A")) {
                        $typeString = 'image/png';
                    } elseif (str_starts_with($fileData, 'GIF87a') || str_starts_with($fileData, 'GIF89a')) {
                        $typeString = 'image/gif';
                    } elseif (str_starts_with($fileData, 'RIFF') && substr($fileData, 8, 4) === 'WEBP') {
                        $typeString = 'image/webp';
                    } else {
                        $typeString = 'application/pdf';
                    }
                }

                return response($fileData, 200)
                    ->header('Content-Type', $typeString)
                    ->header('Content-Disposition', 'inline; filename="document_' . $responseId . '"');
            }

            return response()->json([
                'error'     => 'Document not found or inaccessible in Document Storage.',
                'http_code' => $response->status(),
            ], 404);
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());

            return response()->json([
                'error'   => 'Failed to fetch document.',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Upload document for a family member.
     * Route: POST /document-tester/upload
     */
    public function uploadDocumentForMember(Request $request)
    {
        $request->validate([
            'district_id' => 'required',
            'family_member_id' => 'required',
            'doc_type_id' => 'required',
            'document_file' => 'required|file|mimes:pdf,jpeg,jpg,png|max:5120', // Max 5MB
        ]);

        $districtId = $request->input('district_id');
        $familyMemberId = $request->input('family_member_id');
        $docTypeId = $request->input('doc_type_id');
        $file = $request->file('document_file');

        // Fetch district
        $selectedDistrict = null;
        try {
            $selectedDistrict = \App\Models\District::find($districtId);
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
            // Log::error("Failed to fetch district ID {$districtId}: " . $e->getMessage());
        }

        if (!$selectedDistrict) {
            return back()->with('error', 'Invalid district selected.');
        }

        $lgdDistrictCode = $selectedDistrict->lgd_code;

        // Resolve write connection
        $conn = null;
        try {
            $conn = \App\Facades\ZoneDB::getWriteConnection($selectedDistrict->id);
        } catch (\Throwable $e) {

            // Log::error("Could not resolve write connection for district ID: {$districtId}. Error: " . $e->getMessage());
            return back()->with('error', 'Failed to resolve database connection for writing.');
        }

        // Fetch family member to check existence and get create_mode
        $member = null;
        try {
            $member = DB::connection($conn)->table('dbt_apy.family_members')
                ->where('lgd_district_code', $lgdDistrictCode)
                ->where('id', $familyMemberId)
                ->where('is_deleted', false)
                ->select('id', 'create_mode', 'created_by')
                ->first();
        } catch (\Throwable $e) {
            // Log::error("Failed to query family member. Error: " . $e->getMessage());
            return back()->with('error', 'Failed to read family member details from database.');
        }

        if (!$member) {
            return back()->with('error', 'Family member not found.');
        }

        $createMode = $member->create_mode;

        // Upload file to document service
        $responseId = null;
        try {
            $documentService = app(DocumentService::class);
            $uploadResponse = $documentService->uploadDocument($file);
            $responseId = $uploadResponse['result']['documentId'];
            if (!$responseId) {
                throw new \Exception("Upload succeeded but documentId was missing in response.");
            }
        } catch (\Throwable $e) {
            // Log::error("Document service upload failed: " . $e->getMessage());
            return back()->with('error', 'Document service upload failed: ' . $e->getMessage());
        }

        // Save to database with transaction
        DB::connection($conn)->beginTransaction();
        try {
            $now = now();
            $userId = $member->created_by;

            // Check if document record already exists for this member, district, and document type
            $exists = DB::connection($conn)->table('dbt_apy.family_member_documents')
                ->where('lgd_district_code', $lgdDistrictCode)
                ->where('family_member_id', $familyMemberId)
                ->where('doc_type_id', (string) $docTypeId)
                ->where('is_deleted', false)
                ->exists();

            if ($exists) {
                // Update only the existing row's response_id
                DB::connection($conn)->table('dbt_apy.family_member_documents')
                    ->where('lgd_district_code', $lgdDistrictCode)
                    ->where('family_member_id', $familyMemberId)
                    ->where('doc_type_id', (string) $docTypeId)
                    ->where('is_deleted', false)
                    ->update([
                        'response_id' => $responseId
                    ]);
            } else {
                // Insert a new row
                $insertData = [
                    'family_member_id' => $familyMemberId,
                    'lgd_district_code' => $lgdDistrictCode,
                    'doc_type_id' => (string) $docTypeId,
                    'response_id' => $responseId,
                    'is_deleted' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'created_by' => $userId,
                ];

                DB::connection($conn)->table('dbt_apy.family_member_documents')->insert($insertData);
            }

            DB::connection($conn)->commit();
        } catch (\Throwable $e) {
            DB::connection($conn)->rollBack();
            // Log::error("Database transaction failed for document upload: " . $e->getMessage());
            return back()->with('error', 'Database operation failed: ' . $e->getMessage());
        }

        return back()->with('success', 'Document uploaded and registered successfully!');
    }
}
