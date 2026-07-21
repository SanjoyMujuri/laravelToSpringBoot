<?php

namespace App\Livewire\ProcessApplication;

use App\Facades\ZoneDB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\On;
use Livewire\Attributes\Computed;
use App\Helpers\PdfReceiptHelper;
use App\Helpers\WorkFlowPermissionHelper;

class HeldUpApplicationsList extends Component
{
    use WithPagination;

    public $search = '';
    public $isSearchClicked = false;
    public $createMode = 'o';
    public $perPage = 10;
    public $isDistrictLocked = false;

    // Properties for Application Preview Modal
    public $expandedFamilyId = null;
    public $familyMembers = [];
    public $previewModalOpen = false;
    public $previewFamilyId;
    public $previewFormData = [];
    public $previewMembers = [];
    public $previewAppSerialDisplay;
    public $previewHofName;
    public $previewDate;
    public $uploadedDocuments = [];

    // Default to Verifier Hold (17)
    public $holdType = 17;

    // Filter properties
    public $filterDistrict = null;

    #[Computed]
    public function holdTypeOptions()
    {
        return config('ay_status_roles.next_level_role_id', [
            '17' => 'Verifier Hold (Role 17)',
            '26' => 'Approver Hold (Role 26)'
        ]);
    }
    public $filterRuralUrban = null;
    public $filterSubdivision = null;
    public $filterBlockUrban = null;
    public $filterGpWard = null;
    public $filterEntryBy = 'All';

    protected $conn;

    private function getSessionDistrictId()
    {
        $selectLgd = session('lgd_session');
        if (!empty($selectLgd) && !empty($selectLgd['district_id'])) {
            try {
                return (int) Crypt::decryptString($selectLgd['district_id']);
            } catch (\Exception $e) {
                return null;
            }
        }
        return null;
    }

    public function boot()
    {
        $sessionDistrict = $this->getSessionDistrictId();
        if ($sessionDistrict) {
            $this->filterDistrict = $sessionDistrict;
            $this->isDistrictLocked = true;
        }

        try {
            $districtId = $this->filterDistrict;
            if (empty($districtId)) {
                $selectLgd = session('lgd_session');
                if (! empty($selectLgd['district_id'])) {
                    try {
                        $districtId = (int) Crypt::decryptString($selectLgd['district_id']);
                        $this->filterDistrict = $districtId;
                    } catch (\Exception $e) {
                        // ignore
                    }
                }
            }

            if ($districtId) {
                $this->conn = ZoneDB::getReadConnection($districtId);
            } else {
                $this->conn = ZoneDB::getReadConnection();
            }
        } catch (\Exception $e) {
            $this->conn = config('zone_database.zones.' . config('zone_database.default_zone', 'zone1') . '.zone_read', 'pgsql');
        }
    }

    public function mount()
    {
        $selectLgd = session('lgd_session');
        if (! empty($selectLgd)) {
            $sessionDistrict = $this->getSessionDistrictId();
            if ($sessionDistrict) {
                $this->filterDistrict = $sessionDistrict;
                $this->isDistrictLocked = true;
                try {
                    $this->conn = ZoneDB::getReadConnection($this->filterDistrict);
                } catch (\Exception $e) {
                    // fall back
                }
            }
            if (! empty($selectLgd['block_id'])) {
                $this->filterBlockUrban = (int) Crypt::decryptString($selectLgd['block_id']);
            }
            if (! empty($selectLgd['subdivision_id'])) {
                $this->filterSubdivision = (int) Crypt::decryptString($selectLgd['subdivision_id']);
            }
            if (! empty($selectLgd['municipalitiy_id'])) {
                $this->filterBlockUrban = (int) Crypt::decryptString($selectLgd['municipalitiy_id']);
            }
            if (! empty($selectLgd['ward_id'])) {
                $this->filterGpWard = (int) Crypt::decryptString($selectLgd['ward_id']);
            }
            if (! empty($selectLgd['panchayat_id'])) {
                $this->filterGpWard = (int) Crypt::decryptString($selectLgd['panchayat_id']);
            }
        }
    }

    public function updatingSearch()
    {
        $this->isSearchClicked = true;
        $this->resetPage();
    }

    public function updatingHoldType()
    {
        $this->isSearchClicked = false;
        $this->resetPage();
    }

    public function setSearchClicked()
    {
        $this->isSearchClicked = true;
        $this->resetPage();
    }

    public function setResetClicked()
    {
        $this->isSearchClicked = false;
        $this->search = '';
    }

    public function updatingCreateMode()
    {
        $this->resetPage();
    }

    public function updatedFilterDistrict($value)
    {
        if ($this->isDistrictLocked && $value != $this->getSessionDistrictId()) {
            $this->filterDistrict = $this->getSessionDistrictId();
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Unauthorized attempt to change locked district!']);
            return;
        }
        $this->isSearchClicked = false;
        $this->resetPage();
    }

    private function getMasterDataArray($filename, $varName)
    {
        return Cache::rememberForever('master_data_json_' . $filename, function () use ($filename) {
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
        });
    }

    protected function getLocationMaps()
    {
        return Cache::remember('location_maps_data', 60 * 24, function () {
            try {
                $districts = array_column($this->getMasterDataArray('districts.js', 'districts'), 'text', 'id');
                $blocks = array_column($this->getMasterDataArray('blocks.js', 'blocks'), 'text', 'id');
                $ulbs = array_column($this->getMasterDataArray('ulbs.js', 'ulbs'), 'text', 'id');
                $gps = array_column($this->getMasterDataArray('gps.js', 'gps'), 'text', 'id');
                $wards = array_column($this->getMasterDataArray('ulb_wards.js', 'ulb_wards'), 'text', 'id');

                return [
                    'districtsMap' => array_map('strtoupper', $districts),
                    'blocksMap' => array_map('strtoupper', $blocks + $ulbs),
                    'gpsMap' => array_map('strtoupper', $gps + $wards),
                ];
            } catch (\Exception $e) {
                Log::error('Error loading locations map: ' . $e->getMessage());
                return ['districtsMap' => [], 'blocksMap' => [], 'gpsMap' => []];
            }
        });
    }

    public function render()
    {
        if ($this->isDistrictLocked) {
            $this->filterDistrict = $this->getSessionDistrictId();
        }

        $maps = $this->getLocationMaps();
        
        if (!$this->isSearchClicked) {
            $submissions = new LengthAwarePaginator([], 0, $this->perPage);
            return view('livewire.process-application.held-up-applications-list', [
                'submissions' => $submissions,
                'districtsMap' => [],
                'blocksMap' => [],
                'gpsMap' => [],
                'allDistricts' => $maps['districtsMap'],
            ]);
        }

        $query = DB::connection($this->conn)
            ->table('dbt_apy.family_members as fm')
            ->where('fm.is_deleted', false)
            ->where('fm.applying_for_annapurna_bhandar', true)
            ->select([
                'fm.family_id as family_id',
                'fm.create_mode',
                'fm.created_at',
                'fm.updated_at',
                'fm.lgd_district_code',
                'fm.lgd_block_mc_code',
                'fm.lgd_gp_ward_code',
                'fm.member_name as hof_name',
                'fm.mobile_no as contact_no',
                'fm.aadhaar_no as hof_aadhaar',
                DB::raw("CONCAT(LPAD(fm.created_by_dist_code::text, 3, '0'), (SELECT f.app_serial FROM dbt_apy.families f WHERE f.id = fm.family_id AND f.lgd_district_code = fm.lgd_district_code LIMIT 1)::text) as application_id")
            ]);

        if ($this->filterDistrict) {
            $query->where('fm.created_by_dist_code', $this->filterDistrict)
                ->where('fm.lgd_district_code', $this->filterDistrict);
        }
        if ($this->filterSubdivision) {
            $query->whereExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('dbt_apy.families as f')
                    ->whereColumn('f.id', 'fm.family_id')
                    ->whereColumn('f.lgd_district_code', 'fm.lgd_district_code')
                    ->where('f.created_by_local_body_code', $this->filterSubdivision);
            });
        }
        if ($this->filterBlockUrban) {
            $query->where('fm.lgd_block_mc_code', $this->filterBlockUrban);
        }
        if ($this->filterGpWard) {
            $query->where('fm.lgd_gp_ward_code', $this->filterGpWard);
        }

        $mode = strtolower($this->createMode);
        if ($mode === 'o' || $mode === 'c') {
            $query->whereRaw("LOWER(fm.create_mode) = ?", [$mode]);
        } elseif ($mode === 'ay') {
            $query->whereExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('cross_check.lb_data_paid_apy as cc')
                    ->whereColumn('cc.family_id', 'fm.family_id')
                    ->whereColumn('cc.lgd_district_code', 'fm.lgd_district_code');
                if ($this->filterDistrict) {
                    $q->where('cc.lgd_district_code', $this->filterDistrict);
                }
            });
        }

        // Apply Hold Type condition
        $actualHoldType = explode('_', $this->holdType)[0];
        $query->where('fm.next_level_role_id', $actualHoldType);

        if (!empty(trim($this->search))) {
            $search = trim($this->search);
            if (is_numeric($search)) {
                $query->where(function ($q) use ($search) {
                    if (strlen($search) === 10) {
                        $q->where('fm.mobile_no', $search);
                    } elseif (strlen($search) === 12) {
                        $q->where('fm.aadhaar_no', $search);
                    }
                });
            } else {
                $query->whereRaw("LOWER(fm.member_name) LIKE ?", ['%' . strtolower($search) . '%']);
            }
        }

        $submissions = $query->orderBy('fm.created_at', 'asc')->paginate($this->perPage);

        $maps = $this->getLocationMaps();

        return view('livewire.process-application.held-up-applications-list', [
            'submissions' => $submissions,
            'districtsMap' => $maps['districtsMap'],
            'blocksMap' => $maps['blocksMap'],
            'gpsMap' => $maps['gpsMap'],
            'allDistricts' => $maps['districtsMap'],
        ]);
    }

    public function exportExcel()
    {
        if (!$this->isSearchClicked) {
            session()->flash('error', 'Please search first before exporting.');
            return;
        }

        [$where, $bindings] = $this->buildWhere();

        try {
            $actualHoldType = explode('_', $this->holdType)[0];
            $prefix = $actualHoldType == 17 ? '_AY_Verifier_Hold_Data' : '_AY_Approver_Hold_Data';
            return app(\App\Services\ApplicationExportService::class)->exportData(
                $where,
                $bindings,
                $this->filterDistrict,
                $prefix
            );
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
            return;
        }
    }

    private function buildWhere(): array
    {
        if ($this->isDistrictLocked) {
            $this->filterDistrict = $this->getSessionDistrictId();
        }

        $conditions = [];
        $bindings   = [];

        $actualHoldType = explode('_', $this->holdType)[0];
        $conditions[] = 'fm.applying_for_annapurna_bhandar = true';
        $conditions[] = 'fm.next_level_role_id = ?';
        $bindings[]   = $actualHoldType;

        if ($this->filterDistrict) {
            $conditions[] = 'fm.created_by_dist_code = ?';
            $bindings[]   = $this->filterDistrict;
            $conditions[] = 'fm.lgd_district_code = ?';
            $bindings[]   = $this->filterDistrict;
        }

        if ($this->filterSubdivision) {
            $conditions[] = 'f.created_by_local_body_code = ?';
            $bindings[]   = $this->filterSubdivision;
        }

        if ($this->filterBlockUrban) {
            $conditions[] = 'fm.lgd_block_mc_code = ?';
            $bindings[]   = $this->filterBlockUrban;
        }

        if ($this->filterGpWard) {
            $conditions[] = 'fm.lgd_gp_ward_code = ?';
            $bindings[]   = $this->filterGpWard;
        }

        $mode = strtolower($this->createMode);
        if ($mode === 'o' || $mode === 'c') {
            $conditions[] = 'LOWER(fm.create_mode) = ?';
            $bindings[]   = $mode;
        } elseif ($mode === 'ay') {
            $conditions[] = 'EXISTS (
                SELECT 1 
                FROM cross_check.lb_data_paid_apy as cc 
                WHERE cc.family_id = fm.family_id 
                  AND cc.lgd_district_code = fm.lgd_district_code' .
                ($this->filterDistrict ? ' AND cc.lgd_district_code = ?' : '') . '
            )';
            if ($this->filterDistrict) {
                $bindings[] = $this->filterDistrict;
            }
        }

        if (!empty(trim($this->search))) {
            $search = trim($this->search);
            if (is_numeric($search)) {
                if (strlen($search) === 10) {
                    $conditions[] = 'fm.mobile_no = ?';
                    $bindings[]   = $search;
                } elseif (strlen($search) === 12) {
                    $conditions[] = 'fm.aadhaar_no = ?';
                    $bindings[]   = $search;
                }
            } else {
                $conditions[] = 'LOWER(fm.member_name) LIKE ?';
                $bindings[]   = '%' . strtolower($search) . '%';
            }
        }

        return [implode(' AND ', $conditions), $bindings];
    }

    #[On('filtersApplied')]
    public function handleFiltersApplied($filters)
    {
        $this->filterDistrict = $filters['district_id'] ?? $this->filterDistrict;
        $this->filterRuralUrban = $filters['rural_urban'] ?? null;
        $this->filterSubdivision = $filters['subdivision_id'] ?? null;
        $this->filterBlockUrban = $filters['blockurban'] ?? null;
        $this->filterGpWard = $filters['gp_ward'] ?? null;
        $this->filterEntryBy = $filters['entry_by'] ?? 'All';

        $this->resetPage();
    }

    public function toggleFamilyMembers($familyId, $districtId = null, $blockMcCode = null, $gpWardCode = null)
    {
        $familyId = (string) $familyId;
        if ($this->expandedFamilyId === $familyId) {
            $this->expandedFamilyId = null;
            $this->familyMembers = [];
        } else {
            $this->expandedFamilyId = $familyId;
            $dId = $districtId ?: $this->filterDistrict;
            $query = DB::connection($this->conn)->table('dbt_apy.family_members');
            if ($dId) {
                $query->where('lgd_district_code', $dId);
            }
            if ($blockMcCode) {
                $query->where('lgd_block_mc_code', $blockMcCode);
            }
            if ($gpWardCode) {
                $query->where('lgd_gp_ward_code', $gpWardCode);
            }
            $this->familyMembers = json_decode(json_encode($query
                ->where('family_id', $familyId)
                ->where('is_deleted', false)
                ->whereRaw('(applying_for_annapurna_bhandar IS NULL OR applying_for_annapurna_bhandar = false)')
                ->select('member_name', 'relation_with_head_of_family', 'aadhaar_no', 'mobile_no')
                ->get()), true);
        }
    }

    public function openPreviewModal($familyId, $districtCode = null)
    {
        if (!WorkFlowPermissionHelper::canPreviewRejectedApplication()) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'You do not have permission to preview applications.']);
            return;
        }
        try {
            $districtCode = $districtCode ?: $this->filterDistrict;
            $data = PdfReceiptHelper::getApplicationDataForPdf($familyId, $districtCode);
            if (! $data) {
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);
                return;
            }
            $this->previewFormData = $data['formData'];
            $this->previewMembers = $data['mappedMembers'];
            $this->previewFamilyId = $familyId;
            $this->previewAppSerialDisplay = $data['appSerialDisplay'];
            $this->previewHofName = $data['hof']->member_name ?? 'N/A';
            $this->previewDate = \Carbon\Carbon::parse($data['family']->created_at)->format('d-M-Y h:i A');

            $this->uploadedDocuments = [];
            if (!empty($data['formData']['aadhaar_doc'])) {
                $this->uploadedDocuments['1050_hof'] = $data['formData']['aadhaar_doc'];
            }
            if (!empty($data['formData']['epic_doc'])) {
                $this->uploadedDocuments['102_hof'] = $data['formData']['epic_doc'];
            }
            if (!empty($data['formData']['disability_doc'])) {
                $this->uploadedDocuments['123_hof'] = $data['formData']['disability_doc'];
            }
            foreach ($data['mappedMembers'] as $idx => $member) {
                if (!empty($member['aadhaar_doc'])) {
                    $this->uploadedDocuments['1050_member_' . $idx] = $member['aadhaar_doc'];
                }
                if (!empty($member['epic_doc'])) {
                    $this->uploadedDocuments['102_member_' . $idx] = $member['epic_doc'];
                }
                if (!empty($member['disability_doc'])) {
                    $this->uploadedDocuments['123_member_' . $idx] = $member['disability_doc'];
                }
            }

            $this->previewModalOpen = true;
        } catch (\Exception $e) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to load preview data: ' . $e->getMessage()]);
        }
    }

    public function downloadApplication($familyId, $districtCode = null)
    {
        if (!WorkFlowPermissionHelper::canPreviewRejectedApplication()) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'You do not have permission to download applications.']);
            return;
        }
        try {
            $districtCode = $districtCode ?: $this->filterDistrict;
            return PdfReceiptHelper::downloadApplicationPdf(
                $familyId,
                $districtCode,
                $this->previewFamilyId == $familyId ? $this->previewFormData : null,
                $this->previewFamilyId == $familyId ? $this->previewMembers : null,
                $this->previewFamilyId == $familyId ? $this->previewAppSerialDisplay : null,
                $this->previewFamilyId == $familyId ? $this->previewHofName : null,
                $this->previewFamilyId == $familyId ? $this->previewDate : null
            );
        } catch (\Exception $e) {
            Log::error('Download error: ' . $e->getMessage(), ['exception' => $e]);
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to download application: ' . $e->getMessage()]);
        }
    }

    public function getSecureDocumentUrl($docId)
    {
        $actualDocId = $this->uploadedDocuments[$docId] ?? $docId;
        if (empty($actualDocId) || $actualDocId === 'pending' || $actualDocId === true) {
            return ['success' => false, 'message' => 'Document is not available.'];
        }

        try {
            $documentService = app(\App\Services\DocumentService::class);
            $response = $documentService->downloadDocument($actualDocId);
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
        } catch (\Throwable $e) {
            Log::error('Secure doc url error: ' . $e->getMessage());
        }

        return ['success' => false, 'message' => 'Failed to retrieve document.'];
    }

    public function downloadDocument($docId)
    {
        $actualDocId = $this->uploadedDocuments[$docId] ?? $docId;
        if (empty($actualDocId) || $actualDocId === 'pending' || $actualDocId === true) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Document is not available.']);
            return;
        }

        try {
            $documentService = app(\App\Services\DocumentService::class);
            $response = $documentService->downloadDocument($actualDocId);
            if ($response->successful()) {
                $contentType = $response->header('Content-Type');
                $contentDisposition = $response->header('Content-Disposition');
                $filename = 'downloaded_file';

                if ($contentDisposition && preg_match('/filename="?([^"; ]+)"?/', $contentDisposition, $matches)) {
                    $filename = trim($matches[1]);
                } else {
                    $extensions = [
                        'application/msword' => '.doc',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => '.docx',
                        'application/pdf' => '.pdf',
                        'image/jpeg' => '.jpg',
                        'image/png' => '.png',
                        'application/vnd.ms-excel' => '.xls',
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => '.xlsx',
                        'text/plain' => '.txt',
                        'application/zip' => '.zip',
                    ];

                    $typeString = is_array($contentType) ? ($contentType[0] ?? '') : ($contentType ?? '');
                    $ext = $extensions[$typeString] ?? '';
                    $filename .= $ext;
                }

                return response()->streamDownload(function () use ($response) {
                    echo $response->body();
                }, $filename, [
                    'Content-Type' => is_array($contentType) ? ($contentType[0] ?? 'application/octet-stream') : ($contentType ?? 'application/octet-stream'),
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('Download document error: ' . $e->getMessage());
        }

        $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to download document.']);
    }
}
