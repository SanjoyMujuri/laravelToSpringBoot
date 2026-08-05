<?php

namespace App\Livewire\AYRejectApprove;

use App\Facades\ZoneDB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Route;

class RevertRejectBeneficiary extends Component
{
    use WithFileUploads, WithPagination;

    public string $search_type = 'aadhaar_no';
    public string $search_value = '';
    public bool $hasSearched = false;
    public int $perPage = 10;
    public $district_id = null;

    // File Upload properties for Document Modal & Storage
    public $singleDocument = null;
    public $showUploadModal = false;
    public $currentDocId = null;
    public $currentDocMinSize = '10 KB';
    public $currentDocMaxSize = '200 KB';
    public $currentDocExtensions = 'JPG, PNG, PDF, JPEG';
    public $uploadedDocuments = [];

    // Preview properties
    public ?string $viewingFamilyId = null;
    public $localBodyCode = null;

    // Revert Modal properties
    public ?string $revertFamilyId = null;
    public ?string $revertLgdDistCode = null;
    public ?string $revertAppId = null;
    public ?string $revertHofId = null;

    public string $connRead = '';
    public string $connWrite = '';
    public string $routeName = '';
    public string $next_level_role_id = '';
    public $application_status = '';

    protected $queryString = [
        'page' => ['except' => 1],
    ];

    public function mount()
    {
        $select_lgd = session('lgd_session');
        if (!empty($select_lgd['district_id'])) {
            $this->district_id = (int) Crypt::decryptString($select_lgd['district_id']);
        }
        if (!empty($select_lgd['block_id'])) {
            $this->localBodyCode = (int) Crypt::decryptString($select_lgd['block_id']);
        } elseif (!empty($select_lgd['subdivision_id'])) {
            $this->localBodyCode = (int) Crypt::decryptString($select_lgd['subdivision_id']);
        }

        if (empty($select_lgd['district_id'])) {
            return redirect()->back()->with('error', 'You are not authorized to access this page.');
        }

        $this->connRead = ZoneDB::getReadConnection($this->district_id);
        $this->connWrite = ZoneDB::getWriteConnection($this->district_id);

        $this->routeName = Route::currentRouteName();

        if ($this->routeName == 'ay-revert-exception-beneficiary') {
            $this->next_level_role_id = '[13,15,18]';
            $this->application_status = 'REVERTED_NAAY_V';
        } else {
            $this->next_level_role_id = '<0';
            $this->application_status = 'REVERTED_R_A';
        }
    }



    public function track(): void
    {
        $this->resetErrorBag();
        $type = $this->search_type;
        $value = trim($this->search_value);

        if (empty($value)) {
            $this->addError('search_value', 'Please enter a search value.');
            $this->hasSearched = false;
            return;
        }

        if ($type === 'aadhaar_no') {
            if (!is_numeric($value) || strlen($value) !== 12) {
                $this->addError('search_value', 'Aadhaar Number must be a 12-digit number.');
                $this->hasSearched = false;
                return;
            }
        } elseif ($type === 'mobile_no') {
            if (!is_numeric($value) || strlen($value) !== 10) {
                $this->addError('search_value', 'Mobile Number must be a 10-digit number.');
                $this->hasSearched = false;
                return;
            }
        }

        $this->hasSearched = true;
        $this->resetPage();
    }

    public function resetSearch(): void
    {
        $this->search_type = 'aadhaar_no';
        $this->search_value = '';
        $this->hasSearched = false;
        $this->resetPage();
        $this->resetErrorBag();
    }

    public function previewFamily(string $familyId): void
    {
        $this->viewingFamilyId = $familyId;
    }

    public function closePreview(): void
    {
        $this->viewingFamilyId = null;
    }

    public function openRevertModal(string $familyId, $lgdDistCode = null, string $appId = ''): void
    {
        $this->revertFamilyId = $familyId;
        $this->revertLgdDistCode = $lgdDistCode;
        $this->revertAppId = $appId;

        // Find Head of Family (HOF) member ID for this family
        $hofQuery = DB::connection($this->connRead)
            ->table('dbt_apy.family_members')
            ->where('family_id', $familyId)
            ->where('lgd_district_code', $this->district_id)
            ->where('is_deleted', false);
        if ($this->routeName == 'ay-revert-exception-beneficiary') {
            $hofQuery->where('created_by_local_body_code', $this->localBodyCode);
        }
        $hofId = $hofQuery->where('is_hof', true)
            ->value('id');

        if (!$hofId) {
            $fallbackQuery = DB::connection($this->connRead)
                ->table('dbt_apy.family_members')
                ->where('family_id', $familyId)
                ->where('lgd_district_code', $this->district_id);
            if ($this->routeName == 'ay-revert-exception-beneficiary') {
                $fallbackQuery->where('created_by_local_body_code', $this->localBodyCode);
            }
            $hofId = $fallbackQuery->where('is_deleted', false)
                ->orderBy('id', 'asc')
                ->value('id');
        }

        $this->revertHofId = $hofId;

        $this->resetErrorBag(['revert_remarks', 'revert_document']);
        $this->dispatch('show-revert-modal');
    }

    public function closeRevertModal(): void
    {
        $this->revertFamilyId = null;
        $this->revertLgdDistCode = null;
        $this->revertAppId = null;
        $this->revertHofId = null;
        $this->singleDocument = null;
        $this->uploadedDocuments = [];
        $this->resetErrorBag(['revert_remarks', 'revert_document']);
        $this->dispatch('hide-revert-modal');
    }

    public function revertToEnquiryOfficer(string $familyId, $lgdDistCode = null, string $remarks = '')
    {
        $lgdDistCode = (int) $lgdDistCode;
        if ($this->district_id !== $lgdDistCode) {
            $this->dispatch('toastr', [
                'type'    => 'error',
                'message' => 'You are not authorized to revert this member.',
            ]);
            return false;
        }

        $this->resetErrorBag(['revert_remarks', 'revert_document']);
        $remarks = trim($remarks);
        $hasError = false;

        if (empty($remarks)) {
            $this->addError('revert_remarks', 'Remarks are mandatory for reverting to Enquiry Officer.');
            $hasError = true;
        }

        $uploadedFile = $this->uploadedDocuments['1240'] ?? $this->uploadedDocuments[1240] ?? null;
        if (!$uploadedFile) {
            $this->addError('revert_document', 'Supporting Document for Reversion is mandatory.');
            $hasError = true;
        }

        if ($hasError) {
            return false;
        }

        if (!$this->district_id) {
            session()->flash('error', 'Session District ID is missing.');
            return false;
        }

        // 1. Fetch family record first using write connection to avoid replication lag issues
        $family = DB::connection($this->connWrite)
            ->table('dbt_apy.families')
            ->where('id', $familyId)
            ->where('lgd_district_code', $lgdDistCode)
            ->where('is_deleted', false)
            ->select('app_serial', 'lgd_district_code', 'created_by_dist_code', 'created_by_local_body_code', 'tmp_application_id', 'create_mode')
            ->first();

        if (!$family) {
            $this->dispatch('toastr', [
                'type'    => 'error',
                'message' => "Family record not found for ID: {$familyId} and District: {$lgdDistCode}",
            ]);
            return false;
        }

        // 2. Validate revertHofId belongs to family
        if ($this->revertHofId) {
            $hofBelongs = DB::connection($this->connWrite)
                ->table('dbt_apy.family_members')
                ->where('id', $this->revertHofId)
                ->where('family_id', $familyId)
                ->where('lgd_district_code', $lgdDistCode)
                ->where('is_deleted', false)
                ->exists();

            if (!$hofBelongs) {
                $this->dispatch('toastr', [
                    'type'    => 'error',
                    'message' => 'Invalid Head of Family member selected.',
                ]);
                return false;
            }
        }

        // 3. Upload revert document via DocumentService outside of transaction to prevent long lock times
        $uploadedFile = $this->uploadedDocuments['1240'] ?? $this->uploadedDocuments[1240] ?? null;
        $apiDocId = null;

        if ($uploadedFile && $uploadedFile instanceof \Illuminate\Http\UploadedFile) {
            try {
                $docService = app(\App\Services\DocumentService::class);
                $uploadRes  = $docService->uploadDocument($uploadedFile, Auth::id());
                $apiDocId   = $uploadRes['result']['documentId'] ?? null;
                if (!$apiDocId) {
                    throw new \Exception("Document service did not return a valid document ID.");
                }
            } catch (\Exception $docEx) {
                $this->dispatch('toastr', [
                    'type'    => 'error',
                    'message' => 'Document upload failed: ' . $docEx->getMessage(),
                ]);
                return false;
            }
        }

        // 4. Start database transaction on connWrite
        DB::connection($this->connWrite)->beginTransaction();

        try {
            $revertRoleId = (strtolower($family->create_mode ?? '') === 'c') ? 4 : 9;

            // Update the families table status first
            $affectedFamilies = DB::connection($this->connWrite)
                ->table('dbt_apy.families')
                ->where('id', $familyId)
                ->where('lgd_district_code', $lgdDistCode)
                ->update([
                    'next_level_role_id' => $revertRoleId,
                    'application_status' => $this->application_status,
                ]);

            if ($affectedFamilies === 0) {
                throw new \Exception("The update query matched 0 rows. No family record was updated in database.");
            }
            // Then revert ALL members of this family back to Enquiry Officer
            $affectedMembers = DB::connection($this->connWrite)
                ->table('dbt_apy.family_members')
                ->where('family_id', $familyId)
                ->where('lgd_district_code', $lgdDistCode)
                ->where('is_deleted', false)
                ->update([
                    'next_level_role_id' => $revertRoleId,
                    'application_status' => $this->application_status,
                ]);
            if ($affectedMembers === 0) {
                throw new \Exception("The update query matched 0 rows. No family member records were updated in database.");
            }
            // Get all member IDs for logging (using connWrite to avoid lag)
            $memberIds = DB::connection($this->connWrite)
                ->table('dbt_apy.family_members')
                ->where('family_id', $familyId)
                ->where('lgd_district_code', $lgdDistCode)
                ->where('is_deleted', false)
                ->pluck('id', 'family_serial');

            // Insert log rows (safe logging — bulk insert) - throws on fail to trigger rollback
            $logRows = [];
            $now     = now();
            $ip      = request()->ip();
            $userId  = Auth::id();

            foreach ($memberIds as $familySerial => $memberId) {
                $logRows[] = [
                    'family_id'                  => $familyId,
                    'member_id'                  => $memberId,
                    'tmp_application_id'         => $family->tmp_application_id ?? null,
                    'op_type'                    => $this->application_status,
                    'user_id'                    => $userId,
                    'remarks'                    => $remarks,
                    'app_serial'                 => $family->app_serial ?? null,
                    'family_serial'              => $familySerial,
                    'lgd_district_code'          => $lgdDistCode,
                    'created_by_dist_code'       => $family->created_by_dist_code ?? null,
                    'created_by_local_body_code' => $family->created_by_local_body_code ?? null,
                    'ip_address'                 => $ip,
                    'created_at'                 => $now,
                    'created_by'                 => $userId,
                ];
            }

            if (!empty($logRows)) {
                DB::connection($this->connWrite)
                    ->table('dbt_apy.accept_reject_info')
                    ->insert($logRows);
            }
            // Document mapping in database (tagged to HOF) - throws on fail to trigger rollback
            if ($apiDocId && $this->revertHofId) {
                // Soft-delete any existing active doc 1240 for this member
                DB::connection($this->connWrite)
                    ->table('dbt_apy.family_member_documents')
                    ->where('family_member_id', $this->revertHofId)
                    ->where('doc_type_id', 1240)
                    ->where('is_deleted', false)
                    ->update([
                        'is_deleted' => true,
                        'updated_at' => now(),
                    ]);

                // Insert new document record tagged to HOF
                DB::connection($this->connWrite)
                    ->table('dbt_apy.family_member_documents')
                    ->insert([
                        'family_member_id'  => $this->revertHofId,
                        'lgd_district_code' => $lgdDistCode,
                        'doc_type_id'        => 1240,
                        'response_id'       => $apiDocId,
                        'is_deleted'        => false,
                        'created_at'        => now(),
                        'updated_at'        => now(),
                        'created_by'        => Auth::id() ?? 1,
                        'updated_by'        => Auth::id() ?? 1,
                    ]);
            }


            DB::connection($this->connWrite)->commit();
            $this->closeRevertModal();
            $this->dispatch('toastr', [
                'type'    => 'success',
                'message' => 'Application has been successfully reverted to Enquiry Officer.',
            ]);
            $this->resetPage();
            return true;
        } catch (\Exception $e) {
            DB::connection($this->connWrite)->rollBack();
            $this->dispatch('toastr', [
                'type'    => 'error',
                'message' => 'Revert failed: ' . $e->getMessage(),
            ]);
            return false;
        }
    }

    protected function getDocumentRules($docTypeId): array
    {
        $baseDocId = $docTypeId;
        if (is_string($docTypeId) && strpos($docTypeId, '_') !== false) {
            $baseDocId = explode('_', $docTypeId)[0];
        }

        $jsonPath = public_path('js/document-master.json');
        if (file_exists($jsonPath)) {
            $jsonContent = file_get_contents($jsonPath);
            $docsArray = json_decode($jsonContent, true) ?: [];
            foreach ($docsArray as $doc) {
                if (isset($doc['doc_type_id']) && (int)$doc['doc_type_id'] === (int)$baseDocId) {
                    return $doc;
                }
            }
        }

        return [
            'maxSize' => 200,
            'minSize' => 50,
            'extensions' => 'jpg,jpeg,png,pdf',
            'displayExtensions' => 'JPG, PNG, PDF, JPEG',
        ];
    }

    public function setCurrentDoc($docTypeId)
    {
        $this->currentDocId = $docTypeId;
        $this->resetErrorBag('singleDocument');

        $docRules = $this->getDocumentRules($docTypeId);
        $minSize = $docRules['minSize'] ?? 50;
        $maxSize = $docRules['maxSize'] ?? 200;
        $extensions = strtoupper($docRules['displayExtensions'] ?? 'JPG, PNG, PDF, JPEG');

        $this->currentDocMinSize = $minSize . ' KB';
        $this->currentDocMaxSize = $maxSize . ' KB';
        $this->currentDocExtensions = $extensions;
    }

    public function resetSingleDocumentErrors()
    {
        $this->resetErrorBag('singleDocument');
    }

    public function saveSingleDocument()
    {
        if (!$this->singleDocument) {
            $this->addError('singleDocument', 'Document is required.');
            return;
        }

        $docRules = $this->getDocumentRules($this->currentDocId);
        $minKb = $docRules['minSize'] ?? 50;
        $maxKb = $docRules['maxSize'] ?? 200;
        $exts  = strtolower($docRules['extensions'] ?? 'jpg,jpeg,png,pdf');

        $this->validate([
            'singleDocument' => "required|file|min:{$minKb}|max:{$maxKb}|mimes:{$exts}",
        ]);

        try {
            $this->uploadedDocuments[$this->currentDocId] = $this->singleDocument;
            $docId = $this->currentDocId;
            $this->singleDocument = null;
            $this->currentDocId = null;
            $this->showUploadModal = false;
            $this->resetErrorBag(['revert_document', "uploadedDocuments.{$docId}"]);
            $this->dispatch('enclosure-saved', message: 'Document uploaded successfully.', docId: $docId);
        } catch (\Exception $e) {
            $this->addError('singleDocument', $e->getMessage());
        }
    }

    public function removeDocument($docId)
    {
        if (isset($this->uploadedDocuments[$docId])) {
            unset($this->uploadedDocuments[$docId]);
        }
    }

    public function getSecureDocumentUrl($docId)
    {
        if (isset($this->uploadedDocuments[$docId])) {
            if ($this->uploadedDocuments[$docId] instanceof \Illuminate\Http\UploadedFile) {
                $file = $this->uploadedDocuments[$docId];
                $base64 = base64_encode(file_get_contents($file->getRealPath()));
                $contentType = $file->getMimeType();

                return [
                    'success' => true,
                    'data' => "data:{$contentType};base64,{$base64}",
                    'type' => $contentType,
                ];
            } elseif (is_string($this->uploadedDocuments[$docId])) {
                $documentService = app(\App\Services\DocumentService::class);
                $response = $documentService->downloadDocument($this->uploadedDocuments[$docId]);
                if ($response->successful()) {
                    $fileData = $response->body();
                    $contentType = $response->header('Content-Type');
                    $base64 = base64_encode($fileData);
                    $typeString = is_array($contentType) ? ($contentType[0] ?? 'application/pdf') : ($contentType ?? 'application/pdf');
                    return [
                        'success' => true,
                        'data' => "data:{$typeString};base64,{$base64}",
                        'type' => $typeString,
                    ];
                }
            }
        }

        return ['success' => false, 'message' => 'Document not found'];
    }

    public function downloadDocument($docId)
    {
        if (isset($this->uploadedDocuments[$docId]) && $this->uploadedDocuments[$docId] instanceof \Illuminate\Http\UploadedFile) {
            $file = $this->uploadedDocuments[$docId];

            return response()->download($file->getRealPath(), $file->getClientOriginalName(), [
                'Content-Type' => $file->getMimeType(),
            ]);
        }
        $this->dispatch('toastr', ['type' => 'error', 'message' => 'Document not found.']);
    }



    public function render()
    {
        $members = new LengthAwarePaginator([], 0, $this->perPage);

        if ($this->hasSearched) {
            try {
                $connection = $this->connRead;

                $query = DB::connection($connection)
                    ->table('dbt_apy.family_members as fm')
                    ->join('dbt_apy.families as f', 'f.id', '=', 'fm.family_id')
                    ->where('f.lgd_district_code', $this->district_id)
                    ->where('fm.lgd_district_code', $this->district_id);
                if ($this->routeName == 'ay-revert-exception-beneficiary') {
                    $query->where('created_by_local_body_code', $this->localBodyCode);
                }
                $query->where(function ($q) {
                    if ($this->next_level_role_id === '[13,15,18]') {
                        $q->whereIn('fm.next_level_role_id', [13, 15, 18]);
                    } else {
                        $q->whereRaw('fm.next_level_role_id < 0');
                    }
                })
                    ->where('fm.is_deleted', false)
                    ->where('f.is_deleted', false);

                $type = $this->search_type;
                $value = trim($this->search_value);

                if ($type === 'aadhaar_no') {
                    $query->where('fm.aadhaar_no', $value);
                } elseif ($type === 'mobile_no') {
                    $query->where('fm.mobile_no', $value);
                } elseif ($type === 'application_id') {
                    if (strlen($value) === 12) {
                        $distPart = (int) substr($value, 0, 3);
                        $appSerial = substr($value, 3);
                    } else {
                        $appSerial = $value;
                    }

                    if (is_numeric($appSerial)) {
                        $query->where('f.app_serial', (int) $appSerial);
                    } else {
                        $query->whereRaw('f.app_serial::text = ?', [$appSerial]);
                    }
                } elseif ($type === 'epic_no') {
                    $query->where('fm.epic_no', $value);
                }

                $rawResults = $query->select([
                    'fm.id as member_id',
                    'fm.member_name',
                    'fm.aadhaar_no',
                    'fm.mobile_no',
                    'fm.date_of_birth',
                    'fm.family_id',
                    'f.app_serial',
                    'f.created_by_dist_code',
                    'f.lgd_district_code',
                    'f.address',
                    'fm.epic_no',
                ])->orderBy('fm.member_name', 'asc')
                    ->paginate($this->perPage);

                // Fetch HOF member ID mapping for the results
                $familyIds = $rawResults->getCollection()->pluck('family_id')->filter()->unique()->toArray();
                $hofMap = [];

                if (!empty($familyIds)) {
                    $hofMembers = DB::connection($connection)
                        ->table('dbt_apy.family_members')
                        ->whereIn('family_id', $familyIds)
                        ->where('lgd_district_code', $this->district_id);
                    if ($this->routeName == 'ay-revert-exception-beneficiary') {
                        $hofMembers->where('created_by_local_body_code', $this->localBodyCode);
                    }
                    $hofMembers->where('is_deleted', false)
                        ->select('id', 'family_id', 'is_hof')
                        ->orderBy('is_hof', 'desc')
                        ->orderBy('id', 'asc')
                        ->get();

                    foreach ($hofMembers as $hm) {
                        if (!isset($hofMap[$hm->family_id])) {
                            $hofMap[$hm->family_id] = $hm->id;
                        }
                    }
                }

                // Decorate with computed display fields and HOF member ID
                $rawResults->getCollection()->transform(function ($member) use ($hofMap) {
                    $member->full_app_id = str_pad($member->created_by_dist_code, 3, '0', STR_PAD_LEFT) . $member->app_serial;
                    $member->masked_aadhaar = $member->aadhaar_no
                        ? 'XXXX - XXXX - ' . substr(trim($member->aadhaar_no), -4)
                        : '—';
                    $member->hof_id = $hofMap[$member->family_id] ?? $member->member_id;
                    return $member;
                });

                $members = $rawResults;
            } catch (\Exception $e) {
                Log::error('RecRejAppBeneficiary render error: ' . $e->getMessage());
            }
        }

        return view('livewire.a-y-reject-approve.revert-reject-beneficiary', [
            'members' => $members,
        ]);
    }
}
