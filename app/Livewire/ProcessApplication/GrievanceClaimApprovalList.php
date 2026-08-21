<?php

namespace App\Livewire\ProcessApplication;

use App\Models\Municipality;
use App\Models\Subdivision;
use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Auth;

class GrievanceClaimApprovalList extends Component
{
    public $selected_district = '';
    public bool $is_district_disabled = false;
    public array $districts = [];

    public string $activeTab = 'grievance'; // 'grievance' or 'claim'
    public string $statusFilter = '1'; // Default: '1' (Pending Approval)
    public string $searchQuery = '';

    public ?int $filterDistrict = null;
    public ?int $filterRuralUrban = null;
    public ?int $filterSubdivision = null;
    public ?int $filterBlockUrban = null;
    public ?int $filterGpWard = null;

    public ?int $session_district_id = null;
    public ?int $session_subdivision_id = null;
    public ?int $session_block_mc_code = null;
    public ?int $session_gp_ward_code = null;

    // Action Modal State
    public bool $is_modal_open = false;
    public ?array $selected_record = null;
    public string $modal_category = 'grievance'; // 'grievance' or 'claim'
    public int $target_status = 2; // 2 for Final Approve, -1 for Reject
    public string $action_title = '';
    public string $action_remarks = '';
    public bool $is_view_only = false;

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
        if (!empty($select_lgd)) {
            if (!empty($select_lgd['district_id'])) {
                try {
                    $this->selected_district = (int) Crypt::decryptString($select_lgd['district_id']);
                    $this->filterDistrict = $this->selected_district;
                    $this->session_district_id = $this->selected_district;
                    $this->is_district_disabled = true;
                } catch (\Throwable $e) {
                    $this->is_district_disabled = false;
                }
            } else {
                $this->is_district_disabled = false;
            }
            if (!empty($select_lgd['subdivision_id'])) {
                try {
                    $this->filterSubdivision = (int) Crypt::decryptString($select_lgd['subdivision_id']);
                    $this->session_subdivision_id = $this->filterSubdivision;
                } catch (\Throwable $e) {
                }
            }
            if (!empty($select_lgd['block_id'])) {
                try {
                    $this->session_block_mc_code = (int) Crypt::decryptString($select_lgd['block_id']);
                    $this->filterBlockUrban = $this->session_block_mc_code;
                } catch (\Throwable $e) {
                }
            }
            if (!empty($select_lgd['municipalitiy_id'])) {
                try {
                    $this->session_block_mc_code = (int) Crypt::decryptString($select_lgd['municipalitiy_id']);
                    $this->filterBlockUrban = $this->session_block_mc_code;
                } catch (\Throwable $e) {
                }
            }
            if (!empty($select_lgd['ward_id'])) {
                try {
                    $this->session_gp_ward_code = (int) Crypt::decryptString($select_lgd['ward_id']);
                    $this->filterGpWard = $this->session_gp_ward_code;
                } catch (\Throwable $e) {
                }
            }
            if (!empty($select_lgd['panchayat_id'])) {
                try {
                    $this->session_gp_ward_code = (int) Crypt::decryptString($select_lgd['panchayat_id']);
                    $this->filterGpWard = $this->session_gp_ward_code;
                } catch (\Throwable $e) {
                }
            }
        }
    }

    #[\Livewire\Attributes\On('filtersApplied')]
    public function handleFiltersApplied($filters)
    {
        if (!empty($this->session_district_id)) {
            $this->selected_district = $this->session_district_id;
            $this->filterDistrict = $this->session_district_id;
        } elseif (!empty($filters['district_id'])) {
            $this->selected_district = $filters['district_id'];
            $this->filterDistrict = $filters['district_id'];
        }

        $this->filterRuralUrban = $filters['rural_urban'] ?? null;
        $this->filterSubdivision = !empty($this->session_subdivision_id)
            ? $this->session_subdivision_id
            : ($filters['subdivision_id'] ?? null);

        $this->filterBlockUrban = !empty($this->session_block_mc_code)
            ? $this->session_block_mc_code
            : ($filters['blockurban'] ?? null);

        $this->filterGpWard = !empty($this->session_gp_ward_code)
            ? $this->session_gp_ward_code
            : ($filters['gp_ward'] ?? null);
    }

    protected function verifyDistrictAuthorization(): bool
    {
        $select_lgd = session('lgd_session');
        if (!empty($select_lgd['district_id'])) {
            try {
                $sessionDist = (int) Crypt::decryptString($select_lgd['district_id']);
                if ((int)$this->selected_district !== $sessionDist) {
                    $this->selected_district = $sessionDist;
                    $this->is_district_disabled = true;

                    $this->dispatch('toastr', [
                        'type' => 'error',
                        'message' => 'Unauthorized district change detected!'
                    ]);
                    return false;
                }
            } catch (\Throwable $e) {
            }
        }
        return true;
    }

    public function updatedSelectedDistrict(): void
    {
        if (!$this->verifyDistrictAuthorization()) {
            return;
        }
        if ($this->is_district_disabled) {
            $this->enforceDistrictLock();
        }
    }

    public function setTab(string $tab)
    {
        $this->activeTab = $tab;
    }

    public function setStatusFilter(string $filter)
    {
        $this->statusFilter = $filter;
    }

    public function openActionModal($id, string $category, int $targetStatus)
    {
        $this->modal_category = $category;
        $this->target_status = $targetStatus;
        $this->is_view_only = false;
        $this->action_remarks = '';

        $this->action_title = match ($targetStatus) {
            2 => 'Final Approve Record',
            -1 => 'Reject Record',
            default => 'Process Approval'
        };

        $this->loadSelectedRecord($id, $category);
    }

    public function openViewModal($id, string $category)
    {
        $this->modal_category = $category;
        $this->is_view_only = true;
        $this->action_title = 'View Record Details';
        $this->loadSelectedRecord($id, $category);
    }

    protected function loadSelectedRecord($id, string $category)
    {
        if (empty($this->selected_district)) return;

        try {
            $districtId = (int) $this->selected_district;
            $connRead = \App\Facades\ZoneDB::getReadConnection($districtId);
            $table = $category === 'grievance' ? 'dbt_apy.grievance' : 'dbt_apy.claim';
            $refCol = $category === 'grievance' ? 'grievance_reference_no' : 'claim_reference_number';

            $cols = $category === 'grievance'
                ? ['grievance_reference_no', 'app_serial', 'objector_name', 'father_name', 'mobile_no', 'applicant_name', 'aadhaar_no', 'lgd_district_code', 'lgd_block_mc_code', 'lgd_gp_ward_code', 'grievance_reason', 'remarks', 'document_path', 'grievance_status', 'created_at']
                : ['claim_reference_number', 'app_serial', 'member_name', 'mobile_no', 'aadhaar_no', 'lgd_district_code', 'lgd_block_mc_code', 'lgd_gp_ward_code', 'claim_reason', 'remarks', 'document_path', 'claim_status', 'created_at'];

            $row = DB::connection($connRead)->table($table)
                ->select($cols)
                ->where('lgd_district_code', $districtId)
                ->where($refCol, (string)$id)
                ->first();

            if ($row) {
                $this->selected_record = (array) $row;
                $this->is_modal_open = true;
            } else {
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Record not found for Reference: ' . $id]);
            }
        } catch (\Throwable $e) {
            Log::error("Failed loading selected record details: " . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Could not load record details: ' . $e->getMessage()]);
        }
    }

    public function closeModal()
    {
        $this->is_modal_open = false;
        $this->selected_record = null;
        $this->action_remarks = '';
    }

    public function confirmAction()
    {
        if (!$this->selected_record || empty($this->selected_district)) return;

        $id = $this->modal_category === 'grievance'
            ? ($this->selected_record['grievance_reference_no'] ?? null)
            : ($this->selected_record['claim_reference_number'] ?? null);

        if (!$id) return;

        if ($this->modal_category === 'grievance') {
            $this->updateGrievanceStatus($id, $this->target_status);
        } else {
            $this->updateClaimStatus($id, $this->target_status);
        }

        $this->closeModal();
    }

    public function updateGrievanceStatus($id, int $newStatus)
    {
        if (empty($this->selected_district)) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'District not selected.']);
            return;
        }

        try {
            $districtId = (int) $this->selected_district;
            $connWrite = \App\Facades\ZoneDB::getWriteConnection($districtId);

            $updateData = [
                'grievance_status' => $newStatus,
            ];
            if (!empty(trim($this->action_remarks))) {
                $updateData['remarks'] = trim($this->action_remarks);
            }

            DB::connection($connWrite)->table('dbt_apy.grievance')
                ->where('lgd_district_code', $districtId)
                ->where('grievance_reference_no', (string)$id)
                ->update($updateData);

            // Audit log insertion into accept_reject_info
            $opType = match ($newStatus) {
                2 => 'GRIEVANCE_APPROVED',
                -1 => 'GRIEVANCE_REJECTED',
                default => 'GRIEVANCE_UPDATED'
            };

            try {
                $rec = $this->selected_record;
                DB::connection($connWrite)->table('dbt_apy.accept_reject_info')->insert([
                    'lgd_district_code' => $districtId,
                    'op_type'           => $opType,
                    'user_id'           => (int)(Auth::id() ?? 0),
                    'remarks'           => trim($this->action_remarks) ?: null,
                    'ip_address'        => request()->ip(),
                    'app_serial'        => isset($rec['app_serial']) ? (int)$rec['app_serial'] : null,
                    'family_serial'     => isset($rec['family_serial']) ? (int)$rec['family_serial'] : null,
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ]);
            } catch (\Throwable $logEx) {
                Log::warning("Could not insert into accept_reject_info log: " . $logEx->getMessage());
            }

            Log::info("GRIEVANCE_APPROVAL_WORKFLOW_AUDIT | Ref: {$id} | District: {$districtId} | Op: {$opType} | User: " . Auth::id() . " | IP: " . request()->ip() . " | Remarks: " . $this->action_remarks);

            $statusText = match ($newStatus) {
                2 => 'Final Approved',
                -1 => 'Rejected',
                default => 'Updated'
            };

            $this->dispatch('toastr', [
                'type' => 'success',
                'message' => "Grievance Record marked as {$statusText}."
            ]);
        } catch (\Throwable $e) {
            Log::error("Failed updating grievance status: " . $e->getMessage());
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'Failed to update status: ' . $e->getMessage()
            ]);
        }
    }

    public function updateClaimStatus($id, int $newStatus)
    {
        if (empty($this->selected_district)) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'District not selected.']);
            return;
        }

        try {
            $districtId = (int) $this->selected_district;
            $connWrite = \App\Facades\ZoneDB::getWriteConnection($districtId);

            $updateData = [
                'claim_status' => $newStatus,
            ];
            if (!empty(trim($this->action_remarks))) {
                $updateData['remarks'] = trim($this->action_remarks);
            }

            DB::connection($connWrite)->table('dbt_apy.claim')
                ->where('lgd_district_code', $districtId)
                ->where('claim_reference_number', (string)$id)
                ->update($updateData);

            // Audit log insertion into accept_reject_info
            $opType = match ($newStatus) {
                2 => 'CLAIM_APPROVED',
                -1 => 'CLAIM_REJECTED',
                default => 'CLAIM_UPDATED'
            };

            try {
                $rec = $this->selected_record;
                DB::connection($connWrite)->table('dbt_apy.accept_reject_info')->insert([
                    'lgd_district_code' => $districtId,
                    'op_type'           => $opType,
                    'user_id'           => (int)(Auth::id() ?? 0),
                    'remarks'           => trim($this->action_remarks) ?: null,
                    'ip_address'        => request()->ip(),
                    'app_serial'        => isset($rec['app_serial']) ? (int)$rec['app_serial'] : null,
                    'family_serial'     => isset($rec['family_serial']) ? (int)$rec['family_serial'] : null,
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ]);
            } catch (\Throwable $logEx) {
                Log::warning("Could not insert into accept_reject_info log: " . $logEx->getMessage());
            }

            Log::info("CLAIM_APPROVAL_WORKFLOW_AUDIT | Ref: {$id} | District: {$districtId} | Op: {$opType} | User: " . Auth::id() . " | IP: " . request()->ip() . " | Remarks: " . $this->action_remarks);

            $statusText = match ($newStatus) {
                2 => 'Final Approved',
                -1 => 'Rejected',
                default => 'Updated'
            };

            $this->dispatch('toastr', [
                'type' => 'success',
                'message' => "Claim Record marked as {$statusText}."
            ]);
        } catch (\Throwable $e) {
            Log::error("Failed updating claim status: " . $e->getMessage());
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'Failed to update status: ' . $e->getMessage()
            ]);
        }
    }

    public function render()
    {
        $grievances = [];
        $claims = [];
        $districtId = (int) $this->selected_district;

        if (!empty($districtId)) {
            try {
                $connRead = \App\Facades\ZoneDB::getReadConnection($districtId);

                // Grievances Query
                $gQuery = DB::connection($connRead)
                    ->table('dbt_apy.grievance')
                    ->select('grievance_reference_no', 'objector_name', 'father_name', 'applicant_name', 'mobile_no', 'app_serial', 'lgd_district_code', 'lgd_block_mc_code', 'lgd_gp_ward_code', 'grievance_reason', 'remarks', 'document_path', 'grievance_status', 'created_at')
                    ->where('lgd_district_code', $districtId);

                $this->applySubdivisionFilter($gQuery, $connRead);

                if (!empty($this->filterBlockUrban)) {
                    $gQuery->where('lgd_block_mc_code', (int)$this->filterBlockUrban);
                }
                if (!empty($this->filterGpWard)) {
                    $gQuery->where('lgd_gp_ward_code', (int)$this->filterGpWard);
                }

                if ($this->statusFilter !== 'all') {
                    $gQuery->where('grievance_status', (int)$this->statusFilter);
                }

                if (!empty(trim($this->searchQuery))) {
                    $q = trim($this->searchQuery);
                    $searchTerms = [$q];
                    if (is_numeric($q) && strlen($q) >= 4) {
                        $withoutDist = substr($q, 3);
                        if (!empty($withoutDist)) {
                            $searchTerms[] = $withoutDist;
                            $unpadded = ltrim($withoutDist, '0');
                            if (!empty($unpadded)) {
                                $searchTerms[] = $unpadded;
                            }
                        }
                    }
                    $searchTerms = array_unique(array_filter($searchTerms));

                    $gQuery->where(function ($query) use ($q, $searchTerms) {
                        $query->where('grievance_reference_no', 'ILIKE', "%{$q}%")
                            ->orWhere('objector_name', 'ILIKE', "%{$q}%")
                            ->orWhere('applicant_name', 'ILIKE', "%{$q}%")
                            ->orWhere('mobile_no', 'ILIKE', "%{$q}%");

                        foreach ($searchTerms as $term) {
                            $query->orWhereRaw('app_serial::text ILIKE ?', ["%{$term}%"]);
                            if (is_numeric($term)) {
                                $query->orWhere('app_serial', (int)$term);
                            }
                        }
                    });
                }

                $gCount = (clone $gQuery)->count();
                $grievances = array_map(fn($item) => (array)$item, $gQuery->orderBy('created_at', 'desc')->limit(100)->get()->toArray());

                // Claims Query
                $cQuery = DB::connection($connRead)
                    ->table('dbt_apy.claim')
                    ->select('claim_reference_number', 'member_name', 'mobile_no', 'aadhaar_no', 'app_serial', 'lgd_district_code', 'lgd_block_mc_code', 'lgd_gp_ward_code', 'claim_reason', 'remarks', 'document_path', 'claim_status', 'created_at')
                    ->where('lgd_district_code', $districtId);

                $this->applySubdivisionFilter($cQuery, $connRead);

                if (!empty($this->filterBlockUrban)) {
                    $cQuery->where('lgd_block_mc_code', (int)$this->filterBlockUrban);
                }
                if (!empty($this->filterGpWard)) {
                    $cQuery->where('lgd_gp_ward_code', (int)$this->filterGpWard);
                }

                if ($this->statusFilter !== 'all') {
                    $cQuery->where('claim_status', (int)$this->statusFilter);
                }

                if (!empty(trim($this->searchQuery))) {
                    $q = trim($this->searchQuery);
                    $searchTerms = [$q];
                    if (is_numeric($q) && strlen($q) >= 4) {
                        $withoutDist = substr($q, 3);
                        if (!empty($withoutDist)) {
                            $searchTerms[] = $withoutDist;
                            $unpadded = ltrim($withoutDist, '0');
                            if (!empty($unpadded)) {
                                $searchTerms[] = $unpadded;
                            }
                        }
                    }
                    $searchTerms = array_unique(array_filter($searchTerms));

                    $cQuery->where(function ($query) use ($q, $searchTerms) {
                        $query->where('claim_reference_number', 'ILIKE', "%{$q}%")
                            ->orWhere('member_name', 'ILIKE', "%{$q}%")
                            ->orWhere('mobile_no', 'ILIKE', "%{$q}%")
                            ->orWhere('aadhaar_no', 'ILIKE', "%{$q}%");

                        foreach ($searchTerms as $term) {
                            $query->orWhereRaw('app_serial::text ILIKE ?', ["%{$term}%"]);
                            if (is_numeric($term)) {
                                $query->orWhere('app_serial', (int)$term);
                            }
                        }
                    });
                }

                $cCount = (clone $cQuery)->count();
                $claims = array_map(fn($item) => (array)$item, $cQuery->orderBy('created_at', 'desc')->limit(100)->get()->toArray());
            } catch (\Throwable $e) {
                Log::warning("Could not fetch grievance/claim approval list: " . $e->getMessage());
            }
        }

        return view('livewire.claim-grievance-process.grievance-claim-approval-list', [
            'grievances' => $grievances,
            'claims' => $claims,
            'grievancesCount' => $gCount ?? count($grievances),
            'claimsCount' => $cCount ?? count($claims),
        ]);
    }

    protected function applySubdivisionFilter($query, ?string $connRead = null)
    {
        if (empty($this->filterSubdivision)) {
            return;
        }

        $subdivId = (int) $this->filterSubdivision;

        if (empty($connRead)) {
            $districtId = (int) ($this->selected_district ?: $this->filterDistrict);
            if ($districtId) {
                try {
                    $connRead = \App\Facades\ZoneDB::getReadConnection($districtId);
                } catch (\Throwable $e) {
                }
            }
        }

        $subQuery = !empty($connRead) ? Subdivision::on($connRead) : Subdivision::query();
        $subdivisionObj = $subQuery->where('id', $subdivId)
            ->orWhere('lgd_code', $subdivId)
            ->first();

        $subId = $subdivisionObj ? $subdivisionObj->id : $subdivId;
        $subLgdCode = $subdivisionObj ? $subdivisionObj->lgd_code : $subdivId;

        $muniQuery = !empty($connRead) ? Municipality::on($connRead) : Municipality::query();
        $muniCodes = $muniQuery->where('subdivision_id', $subId)
            ->pluck('id')
            ->filter()
            ->unique()
            ->toArray();

        try {
            $ulbsMaster = $this->getMasterDataArray('ulbs.js');
            foreach ($ulbsMaster as $ulb) {
                $sdCode = (int)($ulb['sub_district_code'] ?? 0);
                if ($sdCode === (int)$subdivId || $sdCode === (int)$subId || $sdCode === (int)$subLgdCode) {
                    if (!empty($ulb['id'])) {
                        $muniCodes[] = (int)$ulb['id'];
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        $validMcCodes = array_unique(array_filter(array_merge(
            [$subdivId, $subId, $subLgdCode],
            $muniCodes
        )));

        if (!empty($validMcCodes)) {
            $pgArray = '{' . implode(',', array_map('intval', $validMcCodes)) . '}';
            $query->whereRaw('lgd_block_mc_code = ANY(?::int[])', [$pgArray]);
        }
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
