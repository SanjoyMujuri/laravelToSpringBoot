<?php

namespace App\Livewire\ProcessApplication;

use App\Facades\ZoneDB;
use App\Services\DocumentService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithFileUploads;

class TrackGrievanceClaim extends Component
{
    use WithFileUploads;

    public string $search_type = 'application_id';

    public string $search_value = '';

    public $selected_district = '';

    public bool $is_district_disabled = false;

    public $districts = [];

    private static ?array $blocksCache = null;

    private static ?array $gpsCache = null;

    private static ?array $ulbsCache = null;

    private static ?array $wardsCache = null;

    public ?array $trackResult = null;

    public ?array $debugTrace = null;

    public $reasons = [];

    public string $elk_connection = 'track_application';

    // Modal and Submission Fields
    public bool $is_modal_open = false;

    public string $modal_type = ''; // 'grievance' or 'claim'

    public ?array $selected_application = null;

    public string $objector_name = '';

    public string $objector_mobile = '';

    public string $reason_id = '';

    public string $remarks = '';

    // Grievance specific fields
    public string $father_name = '';

    public string $objector_address = ''; // Combines District, Block, GP

    // Document Upload
    public $document;

    public array $documentRules = [];

    public string $success_message = '';

    public bool $is_submitting = false;

    protected function rules(): array
    {
        $valueRules = match ($this->search_type) {
            'aadhaar_no' => 'required|digits:12',
            'mobile_no' => 'required|digits:10',
            'epic_no' => 'required|string|min:8|max:20|regex:/^[A-Za-z0-9]+$/',
            'application_id' => [
                'required',
                'digits:12',
                function ($attribute, $value, $fail) {
                    $districtId = (int) $this->selected_district;
                    if (empty($districtId)) {
                        return;
                    }
                    $prefix = (int) substr($value, 0, 3);
                    if ($prefix !== $districtId) {
                        $fail('The Application ID does not match the selected district.');
                    }
                },
            ],
            default => 'required|string|min:1',
        };

        return [
            'selected_district' => 'required',
            'search_type' => 'required|in:application_id,mobile_no,aadhaar_no,epic_no',
            'search_value' => $valueRules,
        ];
    }

    protected $validationAttributes = [
        'search_value' => 'search value',
        'search_type' => 'search type',
        'selected_district' => 'district',
        'objector_name' => 'objector name',
        'objector_mobile' => 'objector mobile number',
        'reason_id' => 'reason',
        'remarks' => 'remarks',
        'father_name' => 'father name',
        'objector_address' => 'address',
    ];

    public function updatedDocument()
    {
        $minSize = $this->documentRules['minSize'] ?? 50;
        $maxSize = $this->documentRules['maxSize'] ?? 400;
        $extensions = $this->documentRules['extensions'] ?? 'pdf,jpg,jpeg,png';

        $rules = [
            'document' => "nullable|file|mimes:{$extensions}|min:{$minSize}|max:{$maxSize}",
        ];

        $customAttributes = [
            'document' => $this->documentRules['doc_name'] ?? 'Document',
        ];

        $this->validate($rules, [], $customAttributes);
    }

    public function mount()
    {
        $rawDistricts = $this->getMasterDataArray('districts.js');
        $this->districts = array_map(function ($d) {
            return [
                'lgd_code' => $d['id'],
                'name' => $d['text'],
            ];
        }, $rawDistricts);

        $this->enforceDistrictLock();
    }

    protected function enforceDistrictLock()
    {
        $select_lgd = session('lgd_session');
        if (! empty($select_lgd['district_id'])) {
            try {
                $this->selected_district = (int) Crypt::decryptString($select_lgd['district_id']);
                $this->is_district_disabled = true;
            } catch (\Throwable $e) {
                $this->is_district_disabled = false;
            }
        } else {
            $this->is_district_disabled = false;
        }
    }

    protected function verifyDistrictAuthorization(): bool
    {
        $select_lgd = session('lgd_session');
        if (! empty($select_lgd['district_id'])) {
            try {
                $sessionDist = (int) Crypt::decryptString($select_lgd['district_id']);
                if ((int) $this->selected_district !== $sessionDist) {
                    $this->selected_district = $sessionDist;
                    $this->is_district_disabled = true;

                    $this->dispatch('toastr', [
                        'type' => 'error',
                        'message' => 'Unauthorized district change detected! You can only perform actions for your assigned district.',
                    ]);
                    $this->addError('selected_district', 'Unauthorized district selection.');

                    return false;
                }
            } catch (\Throwable $e) {
            }
        }

        return true;
    }

    public function updatedSelectedDistrict(): void
    {
        if (! $this->verifyDistrictAuthorization()) {
            $this->resetSearchState();

            return;
        }
        if ($this->is_district_disabled) {
            $this->enforceDistrictLock();
        }
        $this->resetSearchState();
    }

    public function updatedSearchType(): void
    {
        $this->search_value = '';
        $this->resetSearchState();
    }

    protected function resetSearchState()
    {
        $this->trackResult = null;
        $this->selected_application = null;
        $this->is_modal_open = false;
        $this->document = null;
        $this->resetErrorBag();
        $this->debugTrace = null;
    }

    public function track(): void
    {
        $this->resetSearchState();

        if (! $this->verifyDistrictAuthorization()) {
            return;
        }

        $this->enforceDistrictLock();
        $this->validate();

        $type = $this->search_type;
        $value = trim($this->search_value);
        $district = (int) $this->selected_district;

        if ($type === 'application_id') {
            if (strlen($value) === 12) {
                $value = substr($value, 3);
            }
            if (! is_numeric($value) || (float) $value > 2147483647) {
                $this->addError('search_value', 'Invalid Application ID.');

                return;
            }
        }

        $this->debugTrace = [
            'strategy' => 'ELK (apy_aug_v2) -> Cross Check -> Database Fallback',
            'elk' => [
                'attempted' => false,
                'url' => null,
                'index' => 'apy_aug_v2',
                'payload' => null,
                'status' => null,
                'duration_ms' => 0,
                'hits_count' => 0,
                'error' => null,
            ],
            'db' => [
                'attempted' => false,
                'connection' => null,
                'query_details' => null,
                'status' => null,
                'duration_ms' => 0,
                'results_count' => 0,
                'error' => null,
            ],
            'final_source' => 'None',
        ];

        try {
            $elresults = $this->queryElasticsearch($type, $value);
            if (! empty($elresults)) {
                $results = $elresults;
                $this->debugTrace['final_source'] = 'Elasticsearch (apy_aug_v2)';
            } else {
                $crossResults = $this->queryCrossCheck($type, $value);
                if (! empty($crossResults)) {
                    $results = $crossResults;
                    $this->debugTrace['final_source'] = 'Cross Check Table';
                } else {
                    $results = $this->queryDatabaseFallback($type, $value);
                    $this->debugTrace['final_source'] = 'Database (Fallback)';
                }
            }
        } catch (\Exception $searchException) {
            Log::error('Search failed in TrackGrievanceClaim: '.$searchException->getMessage());
            $this->addError('search_value', 'An error occurred while tracking.');
            $this->trackResult = [];

            return;
        }

        $this->trackResult = $results;
        if (empty($results)) {
            $this->addError('search_value', 'No records found matching the search criteria or applicant has not applied for Annapurna Yojana.');
        }
    }

    protected function queryElasticsearch(string $type, string $value): array
    {
        $elkHost = 'http://172.25.145.141:9200';
        $index = 'apy_aug_v2';
        $url = "{$elkHost}/{$index}/_search";

        $mustConditions = [];

        if ($type === 'application_id') {
            if (is_numeric($value)) {
                $mustConditions[] = [
                    'match' => [
                        'app_serial' => (int) $value,
                    ],
                ];
            } else {
                $mustConditions[] = [
                    'match' => [
                        'app_serial' => $value,
                    ],
                ];
            }
        } else {
            $mustConditions[] = [
                'match' => [
                    $type => $value,
                ],
            ];
        }

        if (! empty($this->selected_district)) {
            $mustConditions[] = [
                'match' => [
                    'lgd_district_code' => (int) $this->selected_district,
                ],
            ];
        }

        $payload = [
            'size' => 100,
            'query' => [
                'bool' => [
                    'must' => $mustConditions,
                ],
            ],
        ];

        if ($this->debugTrace !== null) {
            $this->debugTrace['elk']['attempted'] = true;
            $this->debugTrace['elk']['url'] = $url;
            $this->debugTrace['elk']['index'] = $index;
            $this->debugTrace['elk']['payload'] = json_encode($payload, JSON_PRETTY_PRINT);
        }

        $startTime = microtime(true);
        try {
            $response = Http::timeout(5)
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post($url, $payload);

            $durationMs = round((microtime(true) - $startTime) * 1000);
            if ($this->debugTrace !== null) {
                $this->debugTrace['elk']['duration_ms'] = $durationMs;
                $this->debugTrace['elk']['status'] = $response->status();
            }

            if ($response->successful()) {
                $data = $response->json();
                $hits = $data['hits']['hits'] ?? [];
                if ($this->debugTrace !== null) {
                    $this->debugTrace['elk']['hits_count'] = count($hits);
                    $sourcesJson = array_map(function ($h) {
                        return $h['_source'] ?? [];
                    }, $hits);
                    $this->debugTrace['elk']['response_json'] = json_encode($sourcesJson, JSON_PRETTY_PRINT);
                }

                $sources = [];
                foreach ($hits as $hit) {
                    $source = $hit['_source'] ?? [];
                    $isDeleted = $source['is_deleted'] ?? false;
                    if ($isDeleted === true || $isDeleted === 'true' || $isDeleted == 1 || $isDeleted === 't') {
                        continue;
                    }
                    $sources[] = $source;
                }

                return $this->formatQueryResults($sources, null, true);
            } else {
                if ($this->debugTrace !== null) {
                    $this->debugTrace['elk']['error'] = 'HTTP '.$response->status().': '.$response->body();
                }
            }
        } catch (\Exception $e) {
            Log::warning('Elasticsearch query error in TrackGrievanceClaim: '.$e->getMessage());
            if ($this->debugTrace !== null) {
                $this->debugTrace['elk']['error'] = $e->getMessage();
                $this->debugTrace['elk']['duration_ms'] = round((microtime(true) - $startTime) * 1000);
            }
        }

        return [];
    }

    protected function queryCrossCheck(string $type, string $value): array
    {
        $startTime = microtime(true);
        try {
            $query = DB::connection('pgsql')
                ->table('cross_check.apy_data_prep_07082026_1526 as cc')
                ->select([
                    'cc.app_serial',
                    'cc.member_name',
                    'cc.mobile_no',
                    'cc.aadhaar_no',
                    'cc.epic_no',
                    'cc.lgd_district_code',
                    'cc.created_by_dist_code',
                    'cc.next_level_role_id',
                    'cc.create_mode',
                    'cc.lgd_block_mc_code',
                    'cc.lgd_gp_ward_code',
                    'cc.area_type',
                    'cc.aadhaar_seeding_status',
                    'cc.is_excluded',
                    'cc.exclusion_remarks',
                    'cc.is_sent',
                    'cc.applying_for_annapurna_bhandar',
                ]);

            if (! empty($this->selected_district)) {
                $query->where('cc.lgd_district_code', (int) $this->selected_district);
            }

            if ($type === 'application_id') {
                if (is_numeric($value)) {
                    $query->where('cc.app_serial', (int) $value);
                } else {
                    $query->whereRaw('cc.app_serial::text = ?', [$value]);
                }
            } elseif ($type === 'aadhaar_no') {
                $query->where('cc.aadhaar_no', $value);
            } elseif ($type === 'mobile_no') {
                $query->where('cc.mobile_no', $value);
            } elseif ($type === 'epic_no') {
                $cleanInput = strtoupper(trim($value));
                $rawSearch = preg_replace('/[^A-Z0-9]/', '', $cleanInput);
                $query->whereRaw(
                    "(UPPER(TRIM(cc.epic_no)) = ? OR REGEXP_REPLACE(UPPER(TRIM(cc.epic_no)), '[^A-Z0-9]', '', 'g') = ?)",
                    [$cleanInput, $rawSearch]
                );
            }

            $rows = $query->get();
            $durationMs = round((microtime(true) - $startTime) * 1000);

            if ($this->debugTrace !== null && $rows->count() > 0) {
                $this->debugTrace['db']['attempted'] = true;
                $this->debugTrace['db']['connection'] = 'pgsql (cross_check)';
                $this->debugTrace['db']['query_details'] = "Cross Check Search Type: {$type}, Value: {$value}";
                $this->debugTrace['db']['duration_ms'] = $durationMs;
                $this->debugTrace['db']['status'] = 'Success';
                $this->debugTrace['db']['results_count'] = $rows->count();
            }

            if ($rows->count() > 0) {
                return $this->formatQueryResults($rows, null, true);
            }
        } catch (\Exception $e) {
            Log::warning('Cross-check query error in TrackGrievanceClaim: '.$e->getMessage());
        }

        return [];
    }

    protected function queryDatabaseFallback(string $type, string $value): array
    {
        $startTime = microtime(true);
        $connection = ZoneDB::getReadConnection((int) $this->selected_district);

        try {
            if ($type === 'application_id') {
                $query = DB::connection($connection)
                    ->table('dbt_apy.family_members as fm')
                    ->join('dbt_apy.families as f', 'fm.family_id', '=', 'f.id')
                    ->select([
                        'fm.id',
                        'fm.id as member_id',
                        'fm.member_name',
                        'fm.mobile_no',
                        'fm.aadhaar_no',
                        'fm.created_by_dist_code',
                        'fm.lgd_district_code',
                        'f.app_serial',
                        'f.area_type',
                        'fm.next_level_role_id',
                        'fm.applying_for_annapurna_bhandar',
                        'fm.create_mode',
                        'fm.lgd_block_mc_code',
                        'fm.lgd_gp_ward_code',
                        'fm.aadhaar_seeding_status',
                        'fm.family_id',
                        'fm.detail_status',
                        'fm.july_payment',
                        'f.created_at',
                    ])
                    ->where('fm.is_deleted', false)
                    ->where('f.is_deleted', false)
                    ->where('fm.next_level_role_id', '<>', '0');

                if ($this->selected_district) {
                    $query->where('fm.lgd_district_code', (int) $this->selected_district)
                        ->where('f.lgd_district_code', (int) $this->selected_district);
                }

                if (is_numeric($value)) {
                    $query->where('f.app_serial', (int) $value);
                } else {
                    $query->whereRaw('f.app_serial::text = ?', [$value]);
                }

                $results = $query->get();
                $durationMs = round((microtime(true) - $startTime) * 1000);

                if ($this->debugTrace !== null) {
                    $this->debugTrace['db']['attempted'] = true;
                    $this->debugTrace['db']['connection'] = $connection;
                    $this->debugTrace['db']['query_details'] = "DB Search Type: {$type}, Value: {$value}";
                    $this->debugTrace['db']['duration_ms'] = $durationMs;
                    $this->debugTrace['db']['status'] = 'Success';
                    $this->debugTrace['db']['results_count'] = $results->count();
                }

                return $this->formatQueryResults($results, null, false);
            } else {
                $query = DB::connection($connection)
                    ->table('dbt_apy.family_members as fm')
                    ->select([
                        'fm.id',
                        'fm.id as member_id',
                        'fm.member_name',
                        'fm.mobile_no',
                        'fm.aadhaar_no',
                        'fm.epic_no',
                        'fm.created_by_dist_code',
                        'fm.lgd_district_code',
                        'fm.next_level_role_id',
                        'fm.applying_for_annapurna_bhandar',
                        'fm.family_id',
                        'fm.head_of_family_id',
                        'fm.create_mode',
                        'fm.lgd_block_mc_code',
                        'fm.lgd_gp_ward_code',
                        'fm.aadhaar_seeding_status',
                        'fm.detail_status',
                        'fm.july_payment',
                    ])
                    ->where('fm.is_deleted', false)
                    ->where('fm.next_level_role_id', '<>', '0');

                if ($this->selected_district) {
                    $query->where('fm.lgd_district_code', (int) $this->selected_district);
                }

                if ($type === 'aadhaar_no') {
                    $query->where('fm.aadhaar_no', $value);
                } elseif ($type === 'mobile_no') {
                    $query->where('fm.mobile_no', $value);
                } elseif ($type === 'epic_no') {
                    $cleanInput = strtoupper(trim($value));
                    $rawSearch = preg_replace('/[^A-Z0-9]/', '', $cleanInput);

                    $query->whereRaw(
                        "(UPPER(TRIM(fm.epic_no)) = ? OR REGEXP_REPLACE(UPPER(TRIM(fm.epic_no)), '[^A-Z0-9]', '', 'g') = ?)",
                        [$cleanInput, $rawSearch]
                    );
                }

                $results = $query->get();

                $familyIds = collect($results)->pluck('family_id')->filter()->unique()->values()->toArray();
                $familiesMap = [];
                if (! empty($familyIds)) {
                    $familiesMap = DB::connection($connection)
                        ->table('dbt_apy.families')
                        ->where('lgd_district_code', (int) $this->selected_district)
                        ->where(function ($q) use ($familyIds) {
                            foreach ($familyIds as $id) {
                                $q->orWhere('id', $id);
                            }
                        })
                        ->where('is_deleted', false)
                        ->get(['id', 'app_serial', 'area_type', 'lgd_block_mc_code', 'lgd_gp_ward_code', 'lgd_district_code', 'created_at'])
                        ->keyBy('id')
                        ->all();
                }

                $durationMs = round((microtime(true) - $startTime) * 1000);
                if ($this->debugTrace !== null) {
                    $this->debugTrace['db']['attempted'] = true;
                    $this->debugTrace['db']['connection'] = $connection;
                    $this->debugTrace['db']['query_details'] = "DB Search Type: {$type}, Value: {$value}";
                    $this->debugTrace['db']['duration_ms'] = $durationMs;
                    $this->debugTrace['db']['status'] = 'Success';
                    $this->debugTrace['db']['results_count'] = $results->count();
                }

                return $this->formatQueryResults($results, $familiesMap, false);
            }
        } catch (\Exception $e) {
            Log::warning('Database fallback error in TrackGrievanceClaim: '.$e->getMessage());
            if ($this->debugTrace !== null) {
                $this->debugTrace['db']['error'] = $e->getMessage();
            }
        }

        return [];
    }

    public function openModal(int $index, string $type)
    {
        if (isset($this->trackResult[$index])) {
            $this->selected_application = $this->trackResult[$index];
            $this->modal_type = $type;

            $this->objector_name = '';
            $this->objector_mobile = '';
            $this->reason_id = '';
            $this->remarks = '';
            $this->success_message = '';
            $this->resetErrorBag();

            $this->loadReasons($type);
            $docTypeId = $type === 'grievance' ? 126 : 125;
            $this->documentRules = $this->getDocumentRules($docTypeId);
            $this->is_modal_open = true;
        }
    }

    public function closeModal()
    {
        $this->is_modal_open = false;
        $this->modal_type = 'grievance';
        $this->selected_application = null;
        $this->document = null;
        $this->is_submitting = false;
        $this->resetErrorBag();
    }

    public function removeDocument()
    {
        $this->document = null;
        $this->resetErrorBag('document');
    }

    public function getSecureDocumentUrl()
    {
        if ($this->document) {
            $base64 = base64_encode(file_get_contents($this->document->getRealPath()));
            $contentType = $this->document->getMimeType();

            return [
                'success' => true,
                'data' => "data:{$contentType};base64,{$base64}",
                'type' => $contentType,
            ];
        }

        return ['success' => false, 'message' => 'Document not found'];
    }

    public function downloadDocument()
    {
        if ($this->document) {
            return response()->streamDownload(function () {
                echo file_get_contents($this->document->getRealPath());
            }, $this->document->getClientOriginalName(), [
                'Content-Type' => $this->document->getMimeType(),
            ]);
        }
        $this->dispatch('toastr', [
            'type' => 'error',
            'message' => 'Document not found.',
        ]);
    }

    protected function getDocumentRules($docTypeId)
    {
        $jsonPath = public_path('js/document-master.json');
        if (file_exists($jsonPath)) {
            $jsonContent = file_get_contents($jsonPath);
            $docsArray = json_decode($jsonContent, true) ?: [];
            foreach ($docsArray as $doc) {
                if (isset($doc['doc_type_id']) && (int) $doc['doc_type_id'] === $docTypeId) {
                    return $doc;
                }
            }
        }

        return [
            'maxSize' => 400,
            'minSize' => 50,
            'extensions' => 'jpg,jpeg,png,pdf',
            'displayExtensions' => 'JPG, PNG, PDF',
            'button_text' => 'Upload Document / নথি আপলোড করুন',
        ];
    }

    protected function loadReasons(string $category)
    {
        if ($category === 'claim') {
            $this->reasons = [
                ['id' => 1, 'name' => 'Application details incorrect'],
                ['id' => 2, 'name' => 'Wrongly marked as ineligible/application rejected'],
            ];
        } else {
            $this->reasons = [
                ['id' => 1, 'name' => 'Applicant does not reside within West Bengal'],
                ['id' => 2, 'name' => 'Application is not aged between 25 to 60 years'],
                ['id' => 3, 'name' => 'Applicant is in any permanent government employment getting regular salary/ pension under the union or this state government, any statutory body, government undertaking, panchayat, municipal body, local body; teaching or non-teaching employment under this state government\'s aided educational institution, etc.'],
                ['id' => 4, 'name' => 'Applicant pays income tax'],
            ];
        }

        try {
            $districtId = $this->selected_district ?: ($this->selected_application['lgd_district_code'] ?? null);
            $connection = $districtId ? ZoneDB::getReadConnection((int) $districtId) : null;
            $table = $category === 'grievance' ? 'public.grievance_reason_master' : 'public.claim_reason_master';

            $query = $connection ? DB::connection($connection)->table($table) : DB::table($table);
            $dbReasons = $query->get()->map(function ($r) {
                return [
                    'id' => $r->reason_id,
                    'name' => $r->reason_name,
                ];
            })->toArray();

            if (! empty($dbReasons)) {
                $this->reasons = $dbReasons;
            }
        } catch (\Throwable $e) {
            Log::warning("Could not load reasons from DB for {$category}: ".$e->getMessage());
        }
    }

    public function submitForm()
    {
        $this->resetErrorBag();
        if (! $this->selected_application || ! $this->is_modal_open) {
            return;
        }

        if (! $this->verifyDistrictAuthorization()) {
            return;
        }
        $minSize = $this->documentRules['minSize'] ?? 50;
        $maxSize = $this->documentRules['maxSize'] ?? 400;
        $extensions = $this->documentRules['extensions'] ?? 'pdf,jpg,jpeg,png';
        $rules = [
            'objector_name' => 'required|string|max:250',
            'objector_mobile' => 'required|numeric|digits:10',
            'reason_id' => 'required|integer',
            'remarks' => 'nullable|string|max:1000',
            'document' => "nullable|file|mimes:{$extensions}|min:{$minSize}|max:{$maxSize}",
        ];
        if ($this->modal_type === 'grievance') {
            $rules['father_name'] = 'required|string|max:250';
            $rules['objector_address'] = 'required|string|max:1000';
        }
        $customAttributes = [
            'document' => $this->documentRules['doc_name'] ?? 'Document',
        ];
        $this->validate($rules, [], $customAttributes);
        $this->is_submitting = true;
        try {
            DB::beginTransaction();
            $connWrite = ZoneDB::getWriteConnection((int) $this->selected_district);
            $category = $this->modal_type;
            $app = $this->selected_application;

            $referenceNo = $category === 'grievance'
                ? $this->generateGrievanceReferenceNo()
                : $this->generateClaimReferenceNumber();

            $documentPath = null;
            $docWarning = '';
            if ($this->document) {
                try {
                    $docService = app(DocumentService::class);
                    $response = $docService->uploadDocument($this->document, Auth::id());
                    $documentPath = $response['result']['documentId'] ?? null;
                } catch (\Exception $e) {
                    Log::error('Document upload failed: '.$e->getMessage());
                    $docWarning = ' However, document upload failed. You may need to upload it later.';
                }
            }

            if ($category === 'grievance') {
                $grievanceData = [
                    'grievance_reference_no' => $referenceNo,
                    'objector_name' => trim($this->objector_name),
                    'father_name' => trim($this->father_name),
                    'mobile_no' => trim($this->objector_mobile),
                    'address' => trim($this->objector_address),
                    'lgd_district_code' => ! empty($app['lgd_district_code']) ? (int) $app['lgd_district_code'] : null,
                    'lgd_block_mc_code' => ! empty($app['lgd_block_mc_code']) ? (int) $app['lgd_block_mc_code'] : null,
                    'lgd_gp_ward_code' => ! empty($app['lgd_gp_ward_code']) ? (int) $app['lgd_gp_ward_code'] : null,
                    'app_serial' => (! empty($app['app_serial']) && $app['app_serial'] !== 'N/A' && is_numeric($app['app_serial'])) ? (int) $app['app_serial'] : null,
                    'family_serial' => (! empty($app['family_serial']) && $app['family_serial'] !== 'N/A' && is_numeric($app['family_serial'])) ? (int) $app['family_serial'] : null,
                    'family_id' => (! empty($app['family_id']) && $app['family_id'] !== 'N/A') ? $app['family_id'] : null,
                    'member_id' => (! empty($app['member_id']) && $app['member_id'] !== 'N/A') ? $app['member_id'] : null,
                    'applicant_name' => $app['name'] ?? null,
                    'aadhaar_no' => (! empty($app['aadhaar_no']) && $app['aadhaar_no'] !== 'N/A') ? $app['aadhaar_no'] : null,
                    'grievance_reason' => (int) $this->reason_id,
                    'remarks' => trim($this->remarks) ?: null,
                    'document_path' => $documentPath,
                    'grievance_status' => 0, // Submitted
                    'created_by' => Auth::id(),
                    'created_at' => now(),
                ];

                DB::connection($connWrite)->table('dbt_apy.grievance')->insert($grievanceData);
            } else {
                $claimData = [
                    'claim_reference_number' => $referenceNo,
                    'member_id' => (! empty($app['member_id']) && $app['member_id'] !== 'N/A') ? $app['member_id'] : null,
                    'family_id' => (! empty($app['family_id']) && $app['family_id'] !== 'N/A') ? $app['family_id'] : null,
                    'head_of_family_id' => (! empty($app['head_of_family_id']) && $app['head_of_family_id'] !== 'N/A') ? $app['head_of_family_id'] : null,
                    'lgd_district_code' => ! empty($app['lgd_district_code']) ? (int) $app['lgd_district_code'] : null,
                    'lgd_block_mc_code' => ! empty($app['lgd_block_mc_code']) ? (int) $app['lgd_block_mc_code'] : null,
                    'lgd_gp_ward_code' => ! empty($app['lgd_gp_ward_code']) ? (int) $app['lgd_gp_ward_code'] : null,
                    'member_name' => $app['name'] ?? trim($this->objector_name),
                    'aadhaar_no' => (! empty($app['aadhaar_no']) && $app['aadhaar_no'] !== 'N/A') ? $app['aadhaar_no'] : null,
                    'mobile_no' => trim($this->objector_mobile) ?: ((! empty($app['mobile_no']) && $app['mobile_no'] !== 'N/A') ? $app['mobile_no'] : null),
                    'app_serial' => (! empty($app['app_serial']) && $app['app_serial'] !== 'N/A' && is_numeric($app['app_serial'])) ? (int) $app['app_serial'] : null,
                    'family_serial' => (! empty($app['family_serial']) && $app['family_serial'] !== 'N/A' && is_numeric($app['family_serial'])) ? (int) $app['family_serial'] : null,
                    'create_mode' => $app['create_mode'] ?? null,
                    'detail_status' => (isset($app['detail_status']) && is_numeric($app['detail_status'])) ? (int) $app['detail_status'] : null,
                    'claim_reason' => (int) $this->reason_id,
                    'remarks' => trim($this->remarks) ?: null,
                    'document_path' => $documentPath,
                    'claim_status' => 0,
                    'claim_by' => Auth::id(),
                    'claim_date' => now(),
                    'created_at' => now(),
                ];
                DB::connection($connWrite)->table('dbt_apy.claim')->insert($claimData);
            }

            DB::commit();
            session()->flash('toastr', [
                'type' => 'success',
                'message' => 'Successfully submitted '.ucfirst($category).' with Reference No: '.$referenceNo.$docWarning,
            ]);

            return $this->redirect(route('grievance-claim-track'));
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Failed to submit {$this->modal_type}: ".$e->getMessage());
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'Failed to submit data. Please try again. Error: '.$e->getMessage(),
            ]);
            $this->is_submitting = false;
        }
    }

    protected function formatQueryResults($results, $familiesMap = null, bool $isElastic = true)
    {
        $formatted = [];
        foreach ($results as $row) {
            $rowArray = (array) $row;
            $familyId = $rowArray['family_id'] ?? $rowArray['familyid'] ?? (is_object($row) ? ($row->family_id ?? null) : null);
            $familyData = $familiesMap ? ($familiesMap[$familyId] ?? null) : null;
            if (! $familyData && is_object($row)) {
                $familyData = $row;
            }

            $isDeletedVal = $rowArray['is_deleted'] ?? $rowArray['isdeleted'] ?? (is_object($row) ? ($row->is_deleted ?? false) : false);
            $isDeleted = ($isDeletedVal === true || $isDeletedVal === 'true' || $isDeletedVal == 1 || $isDeletedVal === 't');

            $applyingApyVal = $rowArray['applying_for_annapurna_bhandar'] ?? $rowArray['applyingforannapurnabhandar'] ?? (is_object($row) ? ($row->applying_for_annapurna_bhandar ?? null) : null);
            $applyingApy = ($applyingApyVal === true || $applyingApyVal === 'true' || $applyingApyVal == 1 || $applyingApyVal === 't' || $applyingApyVal === null);

            $isSentVal = $rowArray['is_sent'] ?? $rowArray['issent'] ?? (is_object($row) ? ($row->is_sent ?? false) : false);
            $isSent = ($isSentVal === true || $isSentVal === 'true' || $isSentVal == 1 || $isSentVal === 't');

            $nextLevelRoleId = null;
            if (isset($rowArray['next_level_role_id']) && $rowArray['next_level_role_id'] !== null) {
                $nextLevelRoleId = (int) $rowArray['next_level_role_id'];
            } elseif (isset($rowArray['nextlevelroleid']) && $rowArray['nextlevelroleid'] !== null) {
                $nextLevelRoleId = (int) $rowArray['nextlevelroleid'];
            } elseif (is_object($row) && isset($row->next_level_role_id) && $row->next_level_role_id !== null) {
                $nextLevelRoleId = (int) $row->next_level_role_id;
            }

            $detailStatus = $rowArray['detail_status'] ?? $rowArray['detailstatus'] ?? (is_object($row) ? ($row->detail_status ?? null) : null);
            $julyPayment = $rowArray['july_payment'] ?? $rowArray['julypayment'] ?? (is_object($row) ? ($row->july_payment ?? null) : null);

            $hasDeletedRole30 = (bool) ($rowArray['has_deleted_role30_in_family'] ?? (is_object($row) ? ($row->has_deleted_role30_in_family ?? false) : false));
            if ($familyData && is_object($familyData) && isset($familyData->has_deleted_role30_in_family)) {
                $hasDeletedRole30 = (bool) $familyData->has_deleted_role30_in_family;
            }

            $loc = $this->resolveLocationNames($rowArray, $familyData);

            $appSerialVal = (is_object($familyData) ? ($familyData->app_serial ?? null) : null) ?? $rowArray['app_serial'] ?? (is_object($row) ? ($row->app_serial ?? 'N/A') : 'N/A');
            $distCodeVal = (is_object($familyData) ? ($familyData->lgd_district_code ?? null) : null) ?? $rowArray['lgd_district_code'] ?? (is_object($row) ? ($row->lgd_district_code ?? $this->selected_district) : $this->selected_district);

            $displayAppId = 'N/A';
            if (! empty($appSerialVal) && $appSerialVal !== 'N/A') {
                if (strlen((string) $appSerialVal) === 12) {
                    $displayAppId = (string) $appSerialVal;
                } elseif (is_numeric($appSerialVal) && ! empty($distCodeVal)) {
                    $displayAppId = str_pad((string) $distCodeVal, 3, '0', STR_PAD_LEFT).str_pad((string) $appSerialVal, 9, '0', STR_PAD_LEFT);
                } else {
                    $displayAppId = (string) $appSerialVal;
                }
            }

            $aadhaarVal = trim((string) ($rowArray['aadhaar_no'] ?? (is_object($row) ? ($row->aadhaar_no ?? 'N/A') : 'N/A')));
            $maskedAadhaar = 'N/A';
            if (! empty($aadhaarVal) && $aadhaarVal !== 'N/A' && strlen($aadhaarVal) >= 4) {
                $maskedAadhaar = str_repeat('×', max(0, strlen($aadhaarVal) - 4)).substr($aadhaarVal, -4);
            }

            $item = [
                'family_id' => $familyId,
                'member_id' => $rowArray['member_id'] ?? $rowArray['id'] ?? (is_object($row) ? ($row->member_id ?? null) : null),
                'lgd_district_code' => $distCodeVal,
                'lgd_block_mc_code' => (is_object($familyData) ? ($familyData->lgd_block_mc_code ?? null) : null) ?? $rowArray['lgd_block_mc_code'] ?? (is_object($row) ? ($row->lgd_block_mc_code ?? null) : null),
                'lgd_gp_ward_code' => (is_object($familyData) ? ($familyData->lgd_gp_ward_code ?? null) : null) ?? $rowArray['lgd_gp_ward_code'] ?? (is_object($row) ? ($row->lgd_gp_ward_code ?? null) : null),
                'app_serial' => $appSerialVal,
                'display_app_id' => $displayAppId,
                'family_serial' => (is_object($familyData) ? ($familyData->family_serial ?? null) : null) ?? $rowArray['family_serial'] ?? (is_object($row) ? ($row->family_serial ?? null) : null),
                'head_of_family_id' => $rowArray['head_of_family_id'] ?? (is_object($row) ? ($row->head_of_family_id ?? null) : null),
                'name' => $rowArray['name'] ?? $rowArray['member_name'] ?? (is_object($row) ? ($row->member_name ?? ($row->name ?? 'N/A')) : 'N/A'),
                'aadhaar_no' => $aadhaarVal,
                'masked_aadhaar' => $maskedAadhaar,
                'mobile_no' => $rowArray['mobile_no'] ?? (is_object($row) ? ($row->mobile_no ?? 'N/A') : 'N/A'),
                'created_at' => (is_object($familyData) && isset($familyData->created_at) && $familyData->created_at) ? date('d-m-Y h:i A', strtotime($familyData->created_at)) : ($rowArray['created_at'] ?? (is_object($row) && isset($row->created_at) ? date('d-m-Y h:i A', strtotime($row->created_at)) : 'N/A')),
                'next_level_role_id' => $nextLevelRoleId,
                'is_deleted' => $isDeleted,
                'applying_for_annapurna_bhandar' => $applyingApy,
                'has_deleted_role30_in_family' => $hasDeletedRole30,
                'detail_status' => $detailStatus,
                'july_payment' => $julyPayment,
                'create_mode' => $rowArray['create_mode'] ?? $rowArray['createmode'] ?? (is_object($row) ? ($row->create_mode ?? null) : null),
                'entry_mode' => $loc['entry_mode'],
                'blockMcName' => $loc['blockMcName'],
                'gpWardName' => $loc['gpWardName'],
            ];

            $showGrievance = ($applyingApy && ! $isDeleted && ($nextLevelRoleId === 30 || $isSent));
            $item['show_grievance'] = $showGrievance;
            $item['show_claim'] = true;
            $item['status_label'] = $this->computeStatusLabel($rowArray, $isElastic);

            $statusStyle = $this->computeStatusClasses($item['status_label']);
            $item['status_class'] = $statusStyle['status_class'];
            $item['dot_class'] = $statusStyle['dot_class'];

            $formatted[] = $item;
        }

        return $formatted;
    }

    protected function computeStatusClasses(string $label): array
    {
        return match (true) {
            $label === 'Approved', $label === 'Approved In Lot - Approved' => [
                'status_class' => 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-800',
                'dot_class' => 'bg-emerald-500',
            ],
            str_contains($label, 'Further Verification') => [
                'status_class' => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-800',
                'dot_class' => 'bg-amber-500',
            ],
            $label === 'Approved In Lot - Enquiry Pending' => [
                'status_class' => 'bg-purple-100 text-purple-800 border-purple-200 dark:bg-purple-900/30 dark:text-purple-400 dark:border-purple-800',
                'dot_class' => 'bg-purple-500',
            ],
            $label === 'Approved In Lot - Verification Pending', $label === 'Verification Pending' => [
                'status_class' => 'bg-teal-100 text-teal-800 border-teal-200 dark:bg-teal-900/30 dark:text-teal-400 dark:border-teal-800',
                'dot_class' => 'bg-teal-500',
            ],
            $label === 'Approved In Lot - Final Approval Pending', $label === 'Final Approval Pending' => [
                'status_class' => 'bg-indigo-100 text-indigo-800 border-indigo-200 dark:bg-indigo-900/30 dark:text-indigo-400 dark:border-indigo-800',
                'dot_class' => 'bg-indigo-500',
            ],
            $label === 'Approved In Lot - Reverted for Enquiry', $label === 'Reverted for Enquiry' => [
                'status_class' => 'bg-orange-100 text-orange-800 border-orange-200 dark:bg-orange-900/30 dark:text-orange-400 dark:border-orange-800',
                'dot_class' => 'bg-orange-500',
            ],
            $label === 'Enquiry Pending' => [
                'status_class' => 'bg-cyan-100 text-cyan-800 border-cyan-200 dark:bg-cyan-900/30 dark:text-cyan-400 dark:border-cyan-800',
                'dot_class' => 'bg-cyan-500',
            ],
            $label === 'In Process' => [
                'status_class' => 'bg-blue-100 text-blue-800 border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800',
                'dot_class' => 'bg-blue-500',
            ],
            $label === 'Rejected', $label === 'Payment Failed' => [
                'status_class' => 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-900/30 dark:text-rose-400 dark:border-rose-800',
                'dot_class' => 'bg-rose-500',
            ],
            $label === 'Not applied for AY' => [
                'status_class' => 'bg-slate-100 text-slate-800 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                'dot_class' => 'bg-slate-400',
            ],
            default => [
                'status_class' => 'bg-gray-100 text-gray-800 border-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600',
                'dot_class' => 'bg-gray-400',
            ],
        };
    }

    protected function resolveLocationNames(array $rowArray, $familyData): array
    {
        $blockMcNo = is_object($familyData) ? ($familyData->lgd_block_mc_code ?? null) : ($rowArray['lgd_block_mc_code'] ?? null);
        $gpWardNo = is_object($familyData) ? ($familyData->lgd_gp_ward_code ?? null) : ($rowArray['lgd_gp_ward_code'] ?? null);
        $areaType = is_object($familyData) ? ($familyData->area_type ?? null) : ($rowArray['area_type'] ?? 'RURAL');

        $blockMcName = 'N/A';
        $gpWardName = 'N/A';

        if (strtoupper((string) $areaType) === 'RURAL') {
            if (self::$blocksCache === null) {
                self::$blocksCache = [];
                foreach ($this->getMasterDataArray('blocks.js') as $item) {
                    if (isset($item['id'])) {
                        self::$blocksCache[(int) $item['id']] = $item['text'] ?? '';
                    }
                }
            }
            if (self::$gpsCache === null) {
                self::$gpsCache = [];
                foreach ($this->getMasterDataArray('gps.js') as $item) {
                    if (isset($item['id'])) {
                        self::$gpsCache[(int) $item['id']] = $item['text'] ?? '';
                    }
                }
            }
            $blockName = self::$blocksCache[(int) $blockMcNo] ?? 'N/A';
            $gpName = self::$gpsCache[(int) $gpWardNo] ?? 'N/A';
            $blockMcName = 'Block - '.$blockName;
            $gpWardName = 'Panchayat - '.$gpName;
        } else {
            if (self::$ulbsCache === null) {
                self::$ulbsCache = [];
                foreach ($this->getMasterDataArray('ulbs.js') as $item) {
                    if (isset($item['id'])) {
                        self::$ulbsCache[(int) $item['id']] = $item['text'] ?? '';
                    }
                }
            }
            if (self::$wardsCache === null) {
                self::$wardsCache = [];
                foreach ($this->getMasterDataArray('ulb_wards.js') as $item) {
                    if (isset($item['id'])) {
                        self::$wardsCache[(int) $item['id']] = $item['text'] ?? '';
                    }
                }
            }
            $ulbName = self::$ulbsCache[(int) $blockMcNo] ?? 'N/A';
            $wardName = self::$wardsCache[(int) $gpWardNo] ?? 'N/A';
            $blockMcName = 'Municipality - '.$ulbName;
            $gpWardName = 'Ward - '.$wardName;
        }

        $entryModeVal = $rowArray['create_mode'] ?? $rowArray['createmode'] ?? null;
        $entryModeLabel = 'N/A';
        if (strtolower((string) $entryModeVal) === 'o') {
            $entryModeLabel = 'Office';
        } elseif (strtolower((string) $entryModeVal) === 'c') {
            $entryModeLabel = 'Citizen';
        } elseif (! empty($entryModeVal)) {
            $entryModeLabel = $entryModeVal;
        }

        return [
            'blockMcName' => $blockMcName,
            'gpWardName' => $gpWardName,
            'entry_mode' => $entryModeLabel,
        ];
    }

    protected function computeStatusLabel($row, bool $isElastic = true): string
    {
        $rowArray = (array) $row;
        if ($isElastic) {
            $statusRemarks = $rowArray['status_remarks'] ?? $rowArray['statusremarks'] ?? null;
            $exclusionRemarks = $rowArray['exclusion_remarks'] ?? $rowArray['exclusionremarks'] ?? null;

            if (! empty($statusRemarks) || ! empty($exclusionRemarks)) {
                $remarks = ! empty($exclusionRemarks) ? ' - '.$exclusionRemarks : '';

                return trim(($statusRemarks ?? '').$remarks, ' -');
            }

            $isSentVal = $rowArray['is_sent'] ?? $rowArray['issent'] ?? false;
            $isSent = ($isSentVal === true || $isSentVal === 'true' || $isSentVal == 1 || $isSentVal === 't');
            if ($isSent) {
                return 'Approved For Payment';
            }

            $nextLevelRoleId = null;
            if (isset($rowArray['next_level_role_id']) && $rowArray['next_level_role_id'] !== null) {
                $nextLevelRoleId = (int) $rowArray['next_level_role_id'];
            } elseif (isset($rowArray['nextlevelroleid']) && $rowArray['nextlevelroleid'] !== null) {
                $nextLevelRoleId = (int) $rowArray['nextlevelroleid'];
            }

            if ($nextLevelRoleId !== null && $nextLevelRoleId < 0) {
                return 'Rejected & Maybe Further verified';
            }

            return 'Under Process';
        } else {
            $applyingForAyVal = $rowArray['applying_for_annapurna_bhandar'] ?? $rowArray['applyingforannapurnabhandar'] ?? null;
            $applyingForAy = ($applyingForAyVal === true || $applyingForAyVal === 'true' || $applyingForAyVal == 1 || $applyingForAyVal === 't');

            if (! $applyingForAy) {
                return 'Not applying for AY';
            }

            $nextLevelRoleId = null;
            if (isset($rowArray['next_level_role_id']) && $rowArray['next_level_role_id'] !== null) {
                $nextLevelRoleId = (int) $rowArray['next_level_role_id'];
            } elseif (isset($rowArray['nextlevelroleid']) && $rowArray['nextlevelroleid'] !== null) {
                $nextLevelRoleId = (int) $rowArray['nextlevelroleid'];
            }

            if ($nextLevelRoleId !== null && $nextLevelRoleId < 0) {
                return 'Rejected & Maybe Further verified';
            }

            return 'Under Process';
        }
    }

    public function resetSearch(): void
    {
        $this->search_type = 'application_id';
        $this->search_value = '';
        $this->resetSearchState();
        $this->enforceDistrictLock();
    }

    public function render()
    {
        return view('livewire.process-application.track-grievance-claim');
    }

    protected function generateGrievanceReferenceNo(): string
    {
        $dateString = date('Ymd');
        $randomNumber = sprintf('%06d', mt_rand(0, 999999));
        $randomLetter = chr(mt_rand(65, 90));

        return "FLDCOBJ{$dateString}{$randomNumber}{$randomLetter}";
    }

    protected function generateClaimReferenceNumber(): string
    {
        $dateString = date('Ymd');
        $randomNumber = sprintf('%06d', mt_rand(0, 999999));
        $randomLetter = chr(mt_rand(65, 90));

        return "FLDCCLM{$dateString}{$randomNumber}{$randomLetter}";
    }

    private function getMasterDataArray($filename)
    {
        $filePath = public_path('js/master-data/'.$filename);
        if (! file_exists($filePath)) {
            $filePath = base_path('public/js/master-data/'.$filename);
            if (! file_exists($filePath)) {
                return [];
            }
        }

        $content = file_get_contents($filePath);
        $startPos = strpos($content, '[');
        $endPos = strrpos($content, ']');
        if ($startPos === false || $endPos === false) {
            return [];
        }
        $jsArrayStr = substr($content, $startPos, $endPos - $startPos + 1);
        $jsonStr = preg_replace('/([{,]\s*)([a-zA-Z_][a-zA-Z0-9_]*)\s*:/', '$1"$2":', $jsArrayStr);
        $jsonStr = preg_replace('/,\s*([}\]])/', '$1', $jsonStr);
        $jsonStr = preg_replace('!/\*.*?\*/!s', '', $jsonStr);
        $jsonStr = preg_replace('!//.*?[\r\n]!', '', $jsonStr);

        $decoded = json_decode($jsonStr, true);

        return is_array($decoded) ? $decoded : [];
    }
}
