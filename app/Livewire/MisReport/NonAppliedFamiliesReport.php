<?php

namespace App\Livewire\MisReport;

use App\Exports\DynamicTableExport;
use App\Facades\ZoneDB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

/**
 * NonAppliedFamiliesReport
 *
 * lists members of families that have NOT applied for Annapurna Yojana
 * (meaning no member has applying_for_annapurna_bhandar = true).
 */
class NonAppliedFamiliesReport extends Component
{
    use WithPagination;

    public $perPage = 10;
    public $search  = '';

    // Preview modal properties
    public $previewModalOpen = false;
    public $previewFamilyId;
    public $previewFormData = [];
    public $previewMembers = [];
    public $previewAppSerialDisplay;
    public $previewHofName;
    public $previewDate;
    public $uploadedDocuments = [];

    // Session-based LGD filters
    public $district_id;
    public $block_mc_code;

    // Filter from LGD filter component
    public $filterGpWard = null;

    // Name maps for display
    public $districtsMap = [];
    public $blocksMap    = [];
    public $gpsMap       = [];

    public $showReport       = false;
    public $reportGeneratedAt = null;

    /** Dynamic Zone Database Connection Name */
    public $conn;

    // ── Livewire lifecycle hooks ──────────────────────────────────────────────

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }
    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function mount(): void
    {
        $this->loadLocationMaps();
        $this->applySessionLgd();
        $this->resolveConnection();
    }

    public function boot(): void
    {
        $this->resolveConnection();
    }

    // ── Session LGD resolver ──────────────────────────────────────────────────

    private function applySessionLgd(): void
    {
        $lgd = session('lgd_session', []);
        if (!empty($lgd['district_id'])) {
            $this->district_id = (int) Crypt::decryptString($lgd['district_id']);
        }
        if (!empty($lgd['block_id'])) {
            $this->block_mc_code = (int) Crypt::decryptString($lgd['block_id']);
        } elseif (!empty($lgd['subdivision_id'])) {
            $this->block_mc_code = (int) Crypt::decryptString($lgd['subdivision_id']);
        }
    }

    /**
     * Resolves the zone database connection name depending on the selected district_id.
     */
    private function resolveConnection(): void
    {
        try {
            if ($this->district_id) {
                $this->conn = ZoneDB::getReadConnection((int) $this->district_id);
            } else {
                $this->conn = ZoneDB::getReadConnection();
            }
        } catch (\Exception $e) {
            $this->conn = config('zone_database.zones.' . config('zone_database.default_zone', 'zone1') . '.zone_read', 'pgsql');
        }
    }

    // ── LGD filter panel event ────────────────────────────────────────────────

    #[On('filtersApplied')]
    public function handleFiltersApplied(array $filters): void
    {
        $this->applySessionLgd();

        $districtId  = !empty($filters['district_id']) ? $filters['district_id'] : $this->district_id;
        $blockMcCode = !empty($filters['blockurban'])  ? $filters['blockurban']  : $this->block_mc_code;
        $gpWard      = !empty($filters['gp_ward'])     ? $filters['gp_ward']     : null;
        $isReset     = !empty($filters['is_reset']);

        if ($isReset) {
            $this->showReport   = false;
            $this->filterGpWard = null;
            $this->search       = '';
            $this->previewModalOpen = false;
            $this->previewFamilyId = null;
            $this->resetPage();
            $this->resolveConnection();
            $this->dispatch('hideLoader');
            return;
        }

        if (empty($districtId)) {
            $this->dispatch('toastr', ['type' => 'warning', 'message' => 'Please select a district.']);
            $this->dispatch('hideLoader');
            return;
        }
        if (empty($blockMcCode)) {
            $this->dispatch('toastr', ['type' => 'warning', 'message' => 'Please select a block/municipality.']);
            $this->dispatch('hideLoader');
            return;
        }

        $this->filterGpWard      = !empty($gpWard) ? (int) $gpWard : null;
        $this->district_id       = (int) $districtId;
        $this->block_mc_code     = (int) $blockMcCode;
        $this->showReport        = true;
        $this->reportGeneratedAt = now()->format('l jS F Y h:i:s A');
        $this->previewModalOpen = false;
        $this->previewFamilyId  = null;
        $this->resolveConnection();
        $this->resetPage();
        $this->dispatch('hideLoader');
    }

    // ── Master-data helpers ───────────────────────────────────────────────────

    private function getMasterDataArray(string $filename): array
    {
        $filePath = public_path('js/master-data/' . $filename);
        if (!file_exists($filePath)) {
            $filePath = base_path('public/js/master-data/' . $filename);
            if (!file_exists($filePath)) return [];
        }
        $content  = file_get_contents($filePath);
        $startPos = strpos($content, '[');
        $endPos   = strrpos($content, ']');
        if ($startPos === false || $endPos === false) return [];
        $js      = substr($content, $startPos, $endPos - $startPos + 1);
        $json    = preg_replace('/([{,]\s*)([a-zA-Z_][a-zA-Z0-9_]*)\s*:/', '$1"$2":', $js);
        $json    = preg_replace('/,\s*([}\]])/', '$1', $json);
        $json    = preg_replace('!/\*.*?\*/!s', '', $json);
        $json    = preg_replace('!//.*?[\r\n]!', '', $json);
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : [];
    }

    protected function loadLocationMaps(): void
    {
        try {
            foreach ($this->getMasterDataArray('districts.js')  as $d) $this->districtsMap[$d['id']] = strtoupper($d['text']);
            foreach ($this->getMasterDataArray('blocks.js')     as $b) $this->blocksMap[$b['id']]    = strtoupper($b['text']);
            foreach ($this->getMasterDataArray('ulbs.js')       as $u) $this->blocksMap[$u['id']]    = strtoupper($u['text']);
            foreach ($this->getMasterDataArray('gps.js')        as $g) $this->gpsMap[$g['id']]       = strtoupper($g['text']);
            foreach ($this->getMasterDataArray('ulb_wards.js')  as $w) $this->gpsMap[$w['id']]       = strtoupper($w['text']);
        } catch (\Exception $e) {
            Log::error('NonAppliedFamiliesReport: location maps error – ' . $e->getMessage());
        }
    }

    // ── Action details ────────────────────────────────────────────────────────

    public function viewDetails($familyId, $distCode = null)
    {
        $this->openPreviewModal($familyId, $distCode);
    }

    public function openPreviewModal($familyId, $districtCode = null)
    {
        try {
            $districtCode = $districtCode ?: $this->district_id;
            $data = \App\Helpers\PdfReceiptHelper::getApplicationDataForPdf($familyId, $districtCode);
            if (! $data) {
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);
                $this->dispatch('hideLoader');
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
            $this->dispatch('hideLoader');
        } catch (\Exception $e) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to load preview data: ' . $e->getMessage()]);
            $this->dispatch('hideLoader');
        }
    }

    public function downloadApplication($familyId, $districtCode = null)
    {
        try {
            $districtCode = $districtCode ?: $this->district_id;
            return \App\Helpers\PdfReceiptHelper::downloadApplicationPdf(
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
            return ['success' => false, 'message' => 'Failed to retrieve document from storage server.'];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'Failed to generate document link.'];
        }
    }

    // ── Core query ────────────────────────────────────────────────────────────

    /**
     * Lists members (family_members) directly whose families have no members with
     * applying_for_annapurna_bhandar = true.
     * Evaluates strictly on partition key parameters.
     */
    private function getBaseQuery()
    {
        $query = DB::connection($this->conn)
            ->table('dbt_apy.family_members as m')
            // condition: NO MEMBER in the family has applied (applying_for_annapurna_bhandar = true)
            ->whereNotExists(function ($sub) {
                $sub->select(DB::raw('1'))
                    ->from('dbt_apy.family_members as fm')
                    ->whereColumn('fm.family_id', 'm.family_id')
                    ->whereColumn('fm.lgd_district_code', 'm.lgd_district_code')
                    ->whereColumn('fm.created_by_dist_code', 'm.created_by_dist_code')
                    ->where('fm.applying_for_annapurna_bhandar', true)
                    ->where('fm.is_deleted', false);
            })
            ->where('m.is_deleted', false)
            ->where('m.lgd_district_code', (int) $this->district_id)
            ->where('m.created_by_dist_code', (int) $this->district_id)
            ->where('m.lgd_block_mc_code', (int) $this->block_mc_code);

        if (!empty($this->filterGpWard)) {
            $query->where('m.lgd_gp_ward_code', (int) $this->filterGpWard);
        }

        if (!empty(trim($this->search))) {
            $s = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($s) {
                $q->where('m.member_name', 'ilike', $s)
                    ->orWhere('m.mobile_no', 'ilike', $s)
                    ->orWhere('m.aadhaar_no', 'ilike', $s)
                    ->orWhere('m.family_serial', 'ilike', $s);
            });
        }

        return $query;
    }

    // ── Excel Export ──────────────────────────────────────────────────────────

    public function exportExcel()
    {
        if (empty($this->district_id) || empty($this->block_mc_code)) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'LGD scope is not fully defined.']);
            return;
        }

        try {
            $results = $this->getBaseQuery()
                ->select([
                    'm.family_id',
                    'm.family_serial',
                    'm.member_name',
                    'm.relation_with_head_of_family as relation',
                    'm.date_of_birth',
                    'm.aadhaar_no',
                    'm.epic_no',
                    'm.mobile_no',
                    'm.lgd_gp_ward_code',
                    'm.lgd_block_mc_code',
                    'm.lgd_district_code',
                    'm.created_by_dist_code',
                ])
                ->orderBy('m.member_name', 'asc')
                ->get();

            if ($results->isEmpty()) {
                $this->dispatch('toastr', ['type' => 'info', 'message' => 'No data found.']);
                return;
            }

            // Fetch families and HOF maps to map details without DB joins
            $familyIds = $results->pluck('family_id')->filter()->unique()->toArray();
            $familiesMap = [];
            $hofMap = [];

            if (!empty($familyIds)) {
                $familiesMap = DB::connection($this->conn)
                    ->table('dbt_apy.families')
                    ->where('lgd_district_code', (int) $this->district_id)
                    ->whereIn('id', $familyIds)
                    ->where('is_deleted', false)
                    ->get(['id', 'app_serial', 'address', 'create_mode', 'created_by_dist_code'])
                    ->keyBy('id')
                    ->all();

                $hofMap = DB::connection($this->conn)
                    ->table('dbt_apy.family_members')
                    ->where('lgd_district_code', (int) $this->district_id)
                    ->whereIn('family_id', $familyIds)
                    ->where('is_hof', true)
                    ->where('is_deleted', false)
                    ->get(['family_id', 'member_name'])
                    ->keyBy('family_id')
                    ->all();
            }

            $gpWardName = $this->filterGpWard
                ? ($this->gpsMap[$this->filterGpWard] ?? $this->filterGpWard)
                : 'All GP/Ward';

            $exportData = collect();
            foreach ($results as $i => $row) {
                $family = $familiesMap[$row->family_id] ?? null;
                $hof = $hofMap[$row->family_id] ?? null;

                $createdDist = $family ? $family->created_by_dist_code : $row->created_by_dist_code;
                $appSerial = $family ? $family->app_serial : '';

                $appId = $appSerial ? (str_pad($createdDist, 3, '0', STR_PAD_LEFT) . $appSerial) : '—';
                $memberId = str_pad($createdDist, 3, '0', STR_PAD_LEFT) . $row->family_serial;

                $distName   = $this->districtsMap[$row->lgd_district_code] ?? $row->lgd_district_code;
                $blockName  = $this->blocksMap[$row->lgd_block_mc_code] ?? $row->lgd_block_mc_code;
                $gpName     = $this->gpsMap[$row->lgd_gp_ward_code] ?? $row->lgd_gp_ward_code;
                $addressVal = $family ? $family->address : '';
                $fullAddress = implode(', ', array_filter([$distName, $blockName, $gpName, $addressVal]));

                $mode = strtolower($family->create_mode ?? '');
                $entryMode = ($mode === 'o') ? 'Office' : (($mode === 'c') ? 'Citizen' : 'N/A');

                $maskedAadhaar = !empty($row->aadhaar_no) ? 'XXXX-XXXX-' . substr(trim($row->aadhaar_no), -4) : '—';

                $exportData->push([
                    'sl_no'      => $i + 1,
                    'app_id'     => $appId,
                    'member_id'  => $memberId,
                    'member_name' => $row->member_name ?? '—',
                    'hof_details' => ($hof->member_name ?? '—') . ' (Relation: ' . ($row->relation ?? '—') . ')',
                    'dob'        => $row->date_of_birth ? date('d-M-Y', strtotime($row->date_of_birth)) : '—',
                    'aadhaar_no' => $maskedAadhaar,
                    'epic_no'    => $row->epic_no ?? '—',
                    'mobile_no'  => $row->mobile_no ?? '—',
                    'entry_mode' => $entryMode,
                    'address'    => $fullAddress,
                ]);
            }

            $headings = [
                ['Annapurna Yojana – Non-Applied Families Member List'],
                ['District: ' . ($this->districtsMap[$this->district_id] ?? $this->district_id)],
                ['Block/Municipality: ' . ($this->blocksMap[$this->block_mc_code] ?? $this->block_mc_code) . ' | GP/Ward: ' . $gpWardName],
                ['Generated At: ' . now()->format('d-M-Y h:i A')],
                [],
                ['Sl. No.', 'Application ID', 'Member ID', 'Member Name', 'HOF Details', 'DOB', 'Aadhaar No.', 'EPIC No.', 'Mobile No.', 'Entry Mode', 'Address'],
            ];

            $fileName = 'Non_Applied_Families_' . date('Ymd_His') . '.xlsx';
            return Excel::download(new DynamicTableExport($exportData, $headings), $fileName);
        } catch (\Exception $e) {
            Log::error('NonAppliedFamiliesReport exportExcel: ' . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Excel export failed: ' . $e->getMessage()]);
        }
    }

    // ── Render ────────────────────────────────────────────────────────────────

    public function render()
    {
        $families = new LengthAwarePaginator(
            collect(),
            0,
            $this->perPage,
            1,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        if ($this->showReport && !empty($this->district_id) && !empty($this->block_mc_code)) {
            try {
                $query  = $this->getBaseQuery();
                $total  = $query->count(DB::raw('1'));
                $page   = $this->getPage();
                $offset = ($page - 1) * $this->perPage;

                $items = $query->select([
                    'm.family_id',
                    'm.family_serial',
                    'm.member_name',
                    'm.relation_with_head_of_family as relation_with_head_of_family',
                    'm.date_of_birth',
                    'm.aadhaar_no',
                    'm.epic_no',
                    'm.mobile_no',
                    'm.lgd_gp_ward_code',
                    'm.lgd_block_mc_code',
                    'm.lgd_district_code',
                    'm.created_by_dist_code',
                ])
                    ->orderBy('m.member_name', 'asc')
                    ->offset($offset)
                    ->limit($this->perPage)
                    ->get();

                // Fetch families and HOF maps for these items
                $familyIds = $items->pluck('family_id')->filter()->unique()->toArray();
                $familiesMap = [];
                $hofMap = [];

                if (!empty($familyIds)) {
                    $familiesMap = DB::connection($this->conn)
                        ->table('dbt_apy.families')
                        ->where('lgd_district_code', (int) $this->district_id)
                        ->whereIn('id', $familyIds)
                        ->where('is_deleted', false)
                        ->get(['id', 'app_serial', 'address', 'create_mode', 'created_by_dist_code'])
                        ->keyBy('id')
                        ->all();

                    $hofMap = DB::connection($this->conn)
                        ->table('dbt_apy.family_members')
                        ->where('lgd_district_code', (int) $this->district_id)
                        ->whereIn('family_id', $familyIds)
                        ->where('is_hof', true)
                        ->where('is_deleted', false)
                        ->get(['family_id', 'member_name'])
                        ->keyBy('family_id')
                        ->all();
                }

                // Map extra details onto items
                foreach ($items as $item) {
                    $family = $familiesMap[$item->family_id] ?? null;
                    $hof = $hofMap[$item->family_id] ?? null;

                    $createdDist = $family ? $family->created_by_dist_code : $item->created_by_dist_code;
                    $appSerial = $family ? $family->app_serial : '';

                    $item->app_id = $appSerial ? (str_pad($createdDist, 3, '0', STR_PAD_LEFT) . $appSerial) : '—';
                    $item->member_id = str_pad($createdDist, 3, '0', STR_PAD_LEFT) . $item->family_serial;

                    $item->hof_name = $hof ? $hof->member_name : '—';
                    $item->create_mode = $family ? $family->create_mode : '';
                    $item->address = $family ? $family->address : '';
                    $item->created_by_dist_code = $createdDist;
                }

                $families = new LengthAwarePaginator(
                    $items,
                    $total,
                    $this->perPage,
                    $page,
                    ['path' => request()->url(), 'query' => request()->query()]
                );
            } catch (\Exception $e) {
                Log::error('NonAppliedFamiliesReport render: ' . $e->getMessage());
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to load data.']);
            }
        }

        return view('livewire.mis-report.non-applied-families-report', [
            'families' => $families,
        ]);
    }
}
