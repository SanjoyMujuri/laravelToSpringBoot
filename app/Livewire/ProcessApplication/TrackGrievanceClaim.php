<?php

namespace App\Livewire\ProcessApplication;

use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Auth;
use App\Services\DocumentService;
use Illuminate\Support\Facades\Http;

class TrackGrievanceClaim extends Component
{
    use WithFileUploads;

    public string $search_type = 'mobile_no';
    public string $search_value = '';
    public $selected_district = '';
    public bool $is_district_disabled = false;
    public $districts = [];

    public ?array $trackResult = null;
    public $reasons = [];
    public ?array $debugTrace = null;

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
            'document' => $this->documentRules['doc_name'] ?? 'Document'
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
        if (!empty($select_lgd['district_id'])) {
            $this->selected_district = (int) Crypt::decryptString($select_lgd['district_id']);
            $this->is_district_disabled = true;
        } else {
            $this->is_district_disabled = false;
        }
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
        $this->enforceDistrictLock();

        $type = $this->search_type;
        $value = trim($this->search_value);
        $district = $this->selected_district;
        if (empty($district)) {
            $this->addError('selected_district', 'Please select a district.');
            return;
        }

        if (empty($value)) {
            $this->addError('search_value', 'Please enter a search value.');
            return;
        }

        if (! $this->validateInput($type, $value)) {
            return;
        }

        if ($type === 'application_id') {
            if (strlen($value) === 12) {
                $value = substr($value, 3);
            }
            if (!is_numeric($value) || (float)$value > 2147483647) {
                $this->addError('search_value', 'Invalid Application ID.');
                return;
            }
        }
        $this->debugTrace = [
            'strategy' => null,
            'elk' => [
                'attempted' => false,
                'url' => null,
                'index' => null,
                'payload' => null,
                'duration_ms' => 0,
                'status' => null,
                'hits_count' => 0,
                'filtered_count' => 0,
                'error' => null,
            ],
            'db' => [
                'attempted' => false,
                'connection' => null,
                'query_details' => null,
                'duration_ms' => 0,
                'status' => null,
                'results_count' => 0,
                'error' => null,
            ],
            'final_source' => 'None',
        ];

        try {
            $elkDbConfig = config('services.elk.elk_db', 2);
            $results = [];

            if ($elkDbConfig == 0) {
                $this->debugTrace['strategy'] = 'ELK Only (elk_db = 0)';
            } elseif ($elkDbConfig == 1) {
                $this->debugTrace['strategy'] = 'Database Only (elk_db = 1)';
            } else {
                $this->debugTrace['strategy'] = 'ELK with DB Fallback (elk_db = ' . $elkDbConfig . ')';
            }

            if ($elkDbConfig == 0) {
                // ELK only
                $results = $this->queryElasticsearch($type, $value, $district);
                if (!empty($results)) {
                    $this->debugTrace['final_source'] = 'Elasticsearch';
                }
            } elseif ($elkDbConfig == 1) {
                // DB only
                $results = $this->queryDatabase($type, $value, $district);
                if (!empty($results)) {
                    $this->debugTrace['final_source'] = 'Database';
                }
            } else {
                // First ELK, if empty then DB
                $results = $this->queryElasticsearch($type, $value, $district);
                if (!empty($results)) {
                    $this->debugTrace['final_source'] = 'Elasticsearch';
                } else {
                    $results = $this->queryDatabase($type, $value, $district);
                    if (!empty($results)) {
                        $this->debugTrace['final_source'] = 'Database (Fallback)';
                    }
                }
            }
        } catch (\Exception $searchException) {
            Log::error('Search failed in TrackGrievanceClaim: ' . $searchException->getMessage());
            $this->addError('search_value', 'An error occurred while tracking.');
            $this->trackResult = [];
            return;
        }

        $this->trackResult = $results;
        if (empty($results)) {
            $this->addError('search_value', 'No records found matching the search criteria or applicant has not applied for Annapurna Bhandar.');
        }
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
            'message' => 'Document not found.'
        ]);
    }

    protected function getDocumentRules($docTypeId)
    {
        $jsonPath = public_path('js/document-master.json');
        if (file_exists($jsonPath)) {
            $jsonContent = file_get_contents($jsonPath);
            $docsArray = json_decode($jsonContent, true) ?: [];
            foreach ($docsArray as $doc) {
                if (isset($doc['doc_type_id']) && (int)$doc['doc_type_id'] === $docTypeId) {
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
        $districtId = $this->selected_district ?: ($this->selected_application['lgd_district_code'] ?? null);
        $connection = $districtId ? \App\Facades\ZoneDB::getReadConnection((int) $districtId) : null;
        $table = $category === 'grievance' ? 'public.grievance_reason_master' : 'public.claim_reason_master';

        $query = $connection ? DB::connection($connection)->table($table) : DB::table($table);

        $this->reasons = $query->get()->map(function ($r) {
            return [
                'id' => $r->reason_id,
                'name' => $r->reason_name
            ];
        })->toArray();
    }


    public function submitForm()
    {
        $this->resetErrorBag();
        if (!$this->selected_application || !$this->is_modal_open) {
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
            'document' => $this->documentRules['doc_name'] ?? 'Document'
        ];
        $this->validate($rules, [], $customAttributes);
        $this->is_submitting = true;
        try {
            DB::beginTransaction();
            $connWrite = \App\Facades\ZoneDB::getWriteConnection((int) $this->selected_district);
            $category = $this->modal_type;
            $app = $this->selected_application;

            $referencePrefix = $category === 'grievance' ? 'GRV' : 'CLM';
            $referenceNo = $referencePrefix . date('YmdHis') . rand(100, 999);

            $documentPath = null;
            $docWarning = '';
            if ($this->document) {
                try {
                    $docService = app(\App\Services\DocumentService::class);
                    $response = $docService->uploadDocument($this->document, Auth::id());
                    $documentPath = $response['result']['documentId'] ?? null;
                } catch (\Exception $e) {
                    Log::error("Document upload failed: " . $e->getMessage());
                    $docWarning = " However, document upload failed. You may need to upload it later.";
                }
            }

            if ($category === 'grievance') {
                $grievanceData = [
                    'grievance_reference_no' => $referenceNo,
                    'objector_name' => trim($this->objector_name),
                    'father_name' => trim($this->father_name),
                    'mobile_no' => trim($this->objector_mobile),
                    'address' => trim($this->objector_address),
                    'lgd_district_code' => $app['lgd_district_code'],
                    'lgd_block_mc_code' => $app['lgd_block_mc_code'],
                    'lgd_gp_ward_code' => $app['lgd_gp_ward_code'],
                    'app_serial' => $app['app_serial'] === 'N/A' ? null : $app['app_serial'],
                    'family_serial' => $app['family_serial'] ?? null,
                    'family_id' => $app['family_id'],
                    'member_id' => $app['member_id'],
                    'applicant_name' => $app['name'],
                    'aadhaar_no' => $app['aadhaar_no'],
                    'remarks' => trim($this->remarks),
                    'document_path' => $documentPath,
                    'grievance_reason' => $this->reason_id,
                    'grievance_status' => 0, // Submitted
                    'created_by' => Auth::id(),
                    'created_at' => now()
                ];

                DB::connection($connWrite)->table('dbt_apy.grievance')->insert($grievanceData);
            } else {
                $claimData = [
                    'claim_reference_number' => $referenceNo,
                    'member_name' => trim($this->objector_name),
                    'mobile_no' => trim($this->objector_mobile),
                    'lgd_district_code' => $app['lgd_district_code'],
                    'lgd_block_mc_code' => $app['lgd_block_mc_code'],
                    'lgd_gp_ward_code' => $app['lgd_gp_ward_code'],
                    'app_serial' => $app['app_serial'] === 'N/A' ? null : $app['app_serial'],
                    'family_serial' => $app['family_serial'] ?? null,
                    'family_id' => $app['family_id'],
                    'member_id' => $app['member_id'],
                    'head_of_family_id' => $app['head_of_family_id'] ?? null,
                    'aadhaar_no' => $app['aadhaar_no'],
                    'claim_reason' => $this->reason_id,
                    'remarks' => trim($this->remarks),
                    'document_path' => $documentPath,
                    'claim_status' => 0,
                    'claim_by' => Auth::id(),
                    'claim_date' => now(),
                    'created_at' => now()
                ];
                DB::connection($connWrite)->table('dbt_apy.claim')->insert($claimData);
            }

            DB::commit();
            session()->flash('toastr', [
                'type' => 'success',
                'message' => "Successfully submitted " . ucfirst($category) . " with Reference No: " . $referenceNo . $docWarning
            ]);
            return $this->redirect(route('grievance-claim-track'));
            $this->is_submitting = false;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Failed to submit {$this->modal_type}: " . $e->getMessage());
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'Failed to submit data. Please try again. Error: ' . $e->getMessage()
            ]);
            $this->is_submitting = false;
        }
    }

    protected function validateInput(string $type, string $value): bool
    {
        if (empty($value)) {
            $this->addError('search_value', 'Please enter a search value.');
            return false;
        }

        if ($type === 'mobile_no') {
            if (! is_numeric($value) || strlen($value) !== 10) {
                $this->addError('search_value', 'Mobile Number must be a 10-digit number.');
                return false;
            }
        } elseif ($type === 'aadhaar_no') {
            if (! is_numeric($value) || strlen($value) !== 12) {
                $this->addError('search_value', 'Aadhaar Number must be a 12-digit number.');
                return false;
            }
        }

        return true;
    }

    protected function queryElasticsearch(string $type, string $value, $district): array
    {
        $this->debugTrace['elk']['attempted'] = true;
        $elkHost = 'http://172.25.134.250:9200';
        if (!str_starts_with($elkHost, 'http')) {
            $elkHost = 'http://' . $elkHost;
        }
        $zone = app(\App\Services\ZoneDatabaseManager::class)->resolveZone((int) $district);
        $index = $zone === 'zone2' ? 'apy_family_member_data_all_z2' : 'apy_family_member_data_all_z1';
        $url = "{$elkHost}/{$index}/_search";

        $field = $type === 'application_id' ? 'app_serial' : $type;

        $mustConditions = [
            [
                'match' => [
                    $field => $value
                ]
            ]
        ];

        if ($district) {
            $mustConditions[] = [
                'match' => [
                    'lgd_district_code' => $district
                ]
            ];
        }

        $payload = [
            'size' => 100,
            'query' => [
                'bool' => [
                    'must' => $mustConditions
                ]
            ]
        ];

        $this->debugTrace['elk']['url'] = $url;
        $this->debugTrace['elk']['index'] = $index;
        $this->debugTrace['elk']['payload'] = json_encode($payload, JSON_PRETTY_PRINT);

        $startTime = microtime(true);
        try {
            $response = Http::timeout(5)
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post($url, $payload);

            $duration = round((microtime(true) - $startTime) * 1000, 2);
            $this->debugTrace['elk']['duration_ms'] = $duration;
            $this->debugTrace['elk']['status'] = $response->status();

            if ($response->successful()) {
                $data = $response->json();
                $hits = $data['hits']['hits'] ?? [];
                $this->debugTrace['elk']['hits_count'] = count($hits);

                $results = [];
                foreach ($hits as $hit) {
                    $source = $hit['_source'] ?? [];

                    // Filter: must have applied for annapurna bhandar
                    $applyingVal = $source['applying_for_annapurna_bhandar'] ?? $source['applyingforannapurnabhandar'] ?? null;
                    $isApplying = ($applyingVal === true || $applyingVal === 'true' || $applyingVal == 1 || $applyingVal === 't');

                    if (!$isApplying) {
                        continue;
                    }

                    $results[] = [
                        'family_id' => $source['family_id'] ?? $source['familyid'] ?? null,
                        'member_id' => $source['id'] ?? $source['member_id'] ?? null,
                        'lgd_district_code' => $source['lgd_district_code'] ?? $source['lgddistrictcode'] ?? $district,
                        'lgd_block_mc_code' => $source['lgd_block_mc_code'] ?? $source['lgdblockmccode'] ?? null,
                        'lgd_gp_ward_code' => $source['lgd_gp_ward_code'] ?? $source['lgdgpwardcode'] ?? null,
                        'app_serial' => $source['app_serial'] ?? $source['appaserial'] ?? 'N/A',
                        'family_serial' => $source['family_serial'] ?? $source['familyserial'] ?? null,
                        'head_of_family_id' => $source['head_of_family_id'] ?? $source['headoffamilyid'] ?? null,
                        'name' => $source['member_name'] ?? $source['membername'] ?? 'N/A',
                        'aadhaar_no' => $source['aadhaar_no'] ?? $source['aadhaarno'] ?? 'N/A',
                        'mobile_no' => $source['mobile_no'] ?? $source['mobileno'] ?? 'N/A',
                        'created_at' => isset($source['created_at']) && $source['created_at'] ? date('d-m-Y h:i A', strtotime($source['created_at'])) : 'N/A',
                    ];
                }
                $this->debugTrace['elk']['filtered_count'] = count($results);
                return $results;
            } else {
                $this->debugTrace['elk']['error'] = 'HTTP ' . $response->status() . ': ' . substr($response->body(), 0, 500);
            }
        } catch (\Exception $e) {
            $duration = round((microtime(true) - $startTime) * 1000, 2);
            $this->debugTrace['elk']['duration_ms'] = $duration;
            $this->debugTrace['elk']['status'] = 'Error';
            $this->debugTrace['elk']['error'] = $e->getMessage();
            Log::warning('Elasticsearch query error in TrackGrievanceClaim: ' . $e->getMessage());
        }
        return [];
    }

    protected function queryDatabase(string $type, string $value, $district): array
    {
        $this->debugTrace['db']['attempted'] = true;
        $startTime = microtime(true);

        try {
            $connection = \App\Facades\ZoneDB::getReadConnection((int) $district);
            $this->debugTrace['db']['connection'] = $connection;

            if ($type === 'application_id') {
                $query = DB::connection($connection)->table('dbt_apy.family_members as fm')
                    ->join('dbt_apy.families as f', 'fm.family_id', '=', 'f.id')
                    ->where('f.lgd_district_code', $district)
                    ->where('fm.is_deleted', false)
                    ->where('f.is_deleted', false)
                    ->where('fm.applying_for_annapurna_bhandar', true); // Must have applied
                if (is_numeric($value)) {
                    $query->where('f.app_serial', (int) $value);
                } else {
                    $query->whereRaw('f.app_serial::text = ?', [$value]);
                }

                $this->debugTrace['db']['query_details'] = "Table: family_members JOIN families. Filters: lgd_district_code = {$district}, app_serial = {$value}, applying_for_annapurna_bhandar = true";

                $results = $query->select(
                    'f.id as family_id',
                    'f.app_serial',
                    'f.family_serial',
                    'fm.head_of_family_id',
                    'f.lgd_block_mc_code',
                    'f.lgd_gp_ward_code',
                    'f.lgd_district_code',
                    'fm.id as member_id',
                    'fm.member_name',
                    'fm.aadhaar_no',
                    'fm.mobile_no',
                    'f.created_at'
                )->orderBy('f.created_at', 'desc')->get();

                $formatted = $this->formatQueryResults($results, null);

                $duration = round((microtime(true) - $startTime) * 1000, 2);
                $this->debugTrace['db']['duration_ms'] = $duration;
                $this->debugTrace['db']['status'] = 'Success';
                $this->debugTrace['db']['results_count'] = count($formatted);

                return $formatted;
            } else {
                $query = DB::connection($connection)->table('dbt_apy.family_members as fm')
                    ->select([
                        'fm.id as member_id',
                        'fm.member_name',
                        'fm.mobile_no',
                        'fm.aadhaar_no',
                        'fm.lgd_district_code',
                        'fm.family_id',
                        'fm.head_of_family_id',
                    ])
                    ->where('fm.lgd_district_code', $district)
                    ->where('fm.is_deleted', false)
                    ->where('fm.applying_for_annapurna_bhandar', true); // Must have applied

                if ($type === 'aadhaar_no') {
                    $query->where('fm.aadhaar_no', $value);
                } elseif ($type === 'mobile_no') {
                    $query->where('fm.mobile_no', $value);
                }

                $this->debugTrace['db']['query_details'] = "Table: family_members. Filters: lgd_district_code = {$district}, {$type} = {$value}, applying_for_annapurna_bhandar = true";

                $results = $query->get();

                $familyIds = collect($results)->pluck('family_id')->filter()->unique()->values()->toArray();
                $familiesMap = [];
                if (!empty($familyIds)) {
                    $familiesData = DB::connection($connection)->table('dbt_apy.families')
                        ->select('id', 'app_serial', 'family_serial', 'lgd_block_mc_code', 'lgd_gp_ward_code', 'lgd_district_code', 'created_at')
                        ->where('lgd_district_code', $district)
                        ->where(function ($q) use ($familyIds) {
                            foreach ($familyIds as $id) {
                                $q->orWhere('id', $id);
                            }
                        })
                        ->where('is_deleted', false)
                        ->get();
                    foreach ($familiesData as $fd) {
                        $familiesMap[$fd->id] = $fd;
                    }
                }

                $formatted = $this->formatQueryResults($results, $familiesMap);

                $duration = round((microtime(true) - $startTime) * 1000, 2);
                $this->debugTrace['db']['duration_ms'] = $duration;
                $this->debugTrace['db']['status'] = 'Success';
                $this->debugTrace['db']['results_count'] = count($formatted);

                return $formatted;
            }
        } catch (\Exception $e) {
            $duration = round((microtime(true) - $startTime) * 1000, 2);
            $this->debugTrace['db']['duration_ms'] = $duration;
            $this->debugTrace['db']['status'] = 'Error';
            $this->debugTrace['db']['error'] = $e->getMessage();
            throw $e;
        }
    }

    protected function formatQueryResults($results, $familiesMap)
    {
        $formatted = [];
        foreach ($results as $row) {
            $familyId = $row->family_id ?? null;
            $familyData = $familiesMap ? ($familiesMap[$familyId] ?? null) : $row;

            $formatted[] = [
                'family_id' => $familyId,
                'member_id' => $row->member_id,
                'lgd_district_code' => $familyData->lgd_district_code ?? $row->lgd_district_code ?? $this->selected_district,
                'lgd_block_mc_code' => $familyData->lgd_block_mc_code ?? null,
                'lgd_gp_ward_code' => $familyData->lgd_gp_ward_code ?? null,
                'app_serial' => $familyData->app_serial ?? 'N/A',
                'family_serial' => $familyData->family_serial ?? null,
                'head_of_family_id' => $row->head_of_family_id ?? null,
                'name' => $row->member_name ?? 'N/A',
                'aadhaar_no' => $row->aadhaar_no ?? 'N/A',
                'mobile_no' => $row->mobile_no ?? 'N/A',
                'created_at' => isset($familyData->created_at) && $familyData->created_at ? date('d-m-Y h:i A', strtotime($familyData->created_at)) : 'N/A',
            ];
        }

        return $formatted;
    }

    public function resetSearch(): void
    {
        $this->search_type = 'mobile_no';
        $this->search_value = '';
        $this->resetSearchState();
        $this->enforceDistrictLock();
    }

    public function render()
    {
        return view('livewire.process-application.track-grievance-claim');
    }

    private function getMasterDataArray($filename)
    {
        $filePath = public_path('js/master-data/' . $filename);
        if (! file_exists($filePath)) {
            $filePath = base_path('public/js/master-data/' . $filename);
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
