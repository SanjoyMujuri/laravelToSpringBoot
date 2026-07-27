<?php

namespace App\Livewire\MisReport;

use App\Exports\DynamicTableExport;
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

    // Selected family for detailed preview
    public $selectedFamilyId = null;
    public $selectedDistCode = null;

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
            $this->selectedFamilyId = null;
            $this->resetPage();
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
        $this->selectedFamilyId  = null;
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
        $this->selectedFamilyId = $familyId;
        $this->selectedDistCode = $distCode ?? $this->district_id;
        $this->dispatch('hideLoader');
    }

    public function closeDetails()
    {
        $this->selectedFamilyId = null;
        $this->selectedDistCode = null;
        $this->dispatch('hideLoader');
    }

    // ── Core query ────────────────────────────────────────────────────────────

    /**
     * Lists members (family_members) whose families have no members with
     * applying_for_annapurna_bhandar = true.
     */
    private function getBaseQuery()
    {
        $query = DB::connection($this->conn)
            ->table('dbt_apy.family_members as m')
            ->join('dbt_apy.families as f', function ($join) {
                $join->on('f.id', '=', 'm.family_id')
                     ->whereColumn('f.lgd_district_code', 'm.lgd_district_code')
                     ->whereColumn('f.created_by_dist_code', 'm.created_by_dist_code');
            })
            // HOF lookup to display in HOF DETAILS column
            ->leftJoin('dbt_apy.family_members as hof', function ($join) {
                $join->on('hof.family_id', '=', 'f.id')
                     ->whereColumn('hof.lgd_district_code', 'f.lgd_district_code')
                     ->whereColumn('hof.created_by_dist_code', 'f.created_by_dist_code')
                     ->where('hof.is_hof', true)
                     ->where('hof.is_deleted', false);
            })
            // condition: NO MEMBER in the family has applied (applying_for_annapurna_bhandar = true)
            ->whereNotExists(function ($sub) {
                $sub->select(DB::raw('1'))
                    ->from('dbt_apy.family_members as fm')
                    ->whereColumn('fm.family_id', 'f.id')
                    ->whereColumn('fm.lgd_district_code', 'f.lgd_district_code')
                    ->whereColumn('fm.created_by_dist_code', 'f.created_by_dist_code')
                    ->where('fm.applying_for_annapurna_bhandar', true)
                    ->where('fm.is_deleted', false);
            })
            ->where('m.is_deleted', false)
            ->where('f.is_deleted', false)
            ->where('m.lgd_district_code', (int) $this->district_id)
            ->where('f.lgd_district_code', (int) $this->district_id)
            ->where('m.created_by_dist_code', (int) $this->district_id)
            ->where('f.created_by_dist_code', (int) $this->district_id)
            ->where('f.lgd_block_mc_code', (int) $this->block_mc_code);

        if (!empty($this->filterGpWard)) {
            $query->where('m.lgd_gp_ward_code', (int) $this->filterGpWard);
        }

        if (!empty(trim($this->search))) {
            $s = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($s) {
                $q->where('m.member_name', 'ilike', $s)
                    ->orWhere('m.mobile_no', 'ilike', $s)
                    ->orWhere('m.aadhaar_no', 'ilike', $s)
                    ->orWhere('f.ration_card_household_id', 'ilike', $s)
                    ->orWhere('f.app_serial', 'ilike', $s);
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
                    'f.id as family_id',
                    DB::raw("LPAD(f.created_by_dist_code::text, 3, '0') || f.app_serial as app_id"),
                    DB::raw("LPAD(f.created_by_dist_code::text, 3, '0') || m.family_serial as member_id"),
                    'm.member_name',
                    'hof.member_name as hof_name',
                    'm.relation_with_head_of_family as relation',
                    'm.date_of_birth',
                    'm.aadhaar_no',
                    'm.epic_no',
                    'm.mobile_no',
                    'f.create_mode',
                    'f.address',
                    'f.lgd_gp_ward_code',
                    'f.lgd_block_mc_code',
                    'f.lgd_district_code',
                    'f.created_by_dist_code',
                ])
                ->orderBy('m.member_name', 'asc')
                ->get();

            if ($results->isEmpty()) {
                $this->dispatch('toastr', ['type' => 'info', 'message' => 'No data found.']);
                return;
            }

            $gpWardName = $this->filterGpWard
                ? ($this->gpsMap[$this->filterGpWard] ?? $this->filterGpWard)
                : 'All GP/Ward';

            $exportData = collect();
            foreach ($results as $i => $row) {
                $distName   = $this->districtsMap[$row->lgd_district_code] ?? $row->lgd_district_code;
                $blockName  = $this->blocksMap[$row->lgd_block_mc_code] ?? $row->lgd_block_mc_code;
                $gpName     = $this->gpsMap[$row->lgd_gp_ward_code] ?? $row->lgd_gp_ward_code;
                $fullAddress = implode(', ', array_filter([$distName, $blockName, $gpName, $row->address]));

                $mode = strtolower($row->create_mode ?? '');
                $entryMode = ($mode === 'o') ? 'Office' : (($mode === 'c') ? 'Citizen' : 'N/A');

                $maskedAadhaar = !empty($row->aadhaar_no) ? 'XXXX-XXXX-' . substr(trim($row->aadhaar_no), -4) : '—';

                $exportData->push([
                    'sl_no'      => $i + 1,
                    'app_id'     => $row->app_id ?? '—',
                    'member_id'  => $row->member_id ?? '—',
                    'member_name' => $row->member_name ?? '—',
                    'hof_details' => ($row->hof_name ?? '—') . ' (Relation: ' . ($row->relation ?? '—') . ')',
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
                    'f.id as family_id',
                    DB::raw("LPAD(f.created_by_dist_code::text, 3, '0') || f.app_serial as app_id"),
                    DB::raw("LPAD(f.created_by_dist_code::text, 3, '0') || m.family_serial as member_id"),
                    'm.member_name',
                    'hof.member_name as hof_name',
                    'm.relation_with_head_of_family as relation_with_head_of_family',
                    'm.date_of_birth',
                    'm.aadhaar_no',
                    'm.epic_no',
                    'm.mobile_no',
                    'f.create_mode',
                    'f.address',
                    'f.lgd_gp_ward_code',
                    'f.lgd_block_mc_code',
                    'f.lgd_district_code',
                    'f.created_by_dist_code',
                ])
                    ->orderBy('m.member_name', 'asc')
                    ->offset($offset)
                    ->limit($this->perPage)
                    ->get();

                $families = new LengthAwarePaginator(
                    $items,
                    $total,
                    $this->perPage,
                    $page,
                    ['path' => request()->url(), 'query' => request()->query()]
                );
            } catch (\Exception $e) {
                dd($e);
                Log::error('NonAppliedFamiliesReport render: ' . $e->getMessage());
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to load data.']);
            }
        }

        return view('livewire.mis-report.non-applied-families-report', [
            'families' => $families,
        ]);
    }
}
