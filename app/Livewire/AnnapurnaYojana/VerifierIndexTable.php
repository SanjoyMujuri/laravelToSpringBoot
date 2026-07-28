<?php

namespace App\Livewire\AnnapurnaYojana;

use App\Facades\ZoneDB;
use App\Models\Block;
use App\Models\District;
use App\Models\Municipality;
use App\Models\Panchayat;
use App\Models\Ward;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Crypt;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\VerifierDataExport;
use Illuminate\Support\Facades\Auth;

class VerifierIndexTable extends Component
{
    use WithPagination;

    // ── LGD Filter values (populated by filtersApplied event) ──────────────
    public $district_id = null;
    public $rural_urban = null; // 1 = Urban · 2 = Rural
    public $subdivision_id = null;
    public $blockurban = null; // block_id (Rural) or municipality_id (Urban)
    public $gp_ward = null; // panchayat_id (Rural) or ward_id (Urban)

    // ── Other filters ───────────────────────────────────────────────────────
    public string $search = '';
    public int $perPage = 15;
    public int $verifier_filter = 0; // 0=>ALL · 1=>Under Enquiry · 2=>After Enquiry · 3=>After Accepting · 7=>Paid on July
    public string $create_mode_filter = ''; // '' => All, 'online' => C, 'office' => O/o

    public $all = true;
    public $conn = null;
    public $enquiry_conn = false;
    public $enquiry_processed_conn = false;
    public $accepted_applications_conn = true;
    public $july_lot_conn = true;
    public $paid_on_june_conn = false;
    public $jks_entry_conn = true;
    public $physical_application_conn = true;

    protected $queryString = [
        'search' => ['except' => ''],
        //  'verifier_filter' => ['except' => 7],
        'create_mode_filter' => ['except' => ''],
    ];

    // ── Listen to FilterLgdMaster dispatch ──────────────────────────────────
    #[On('filtersApplied')]
    public function filtersApplied(array $filters): void
    {
        $this->dispatch('hideLoader');
        if (!empty($filters['district_id'])) {
            $this->district_id = $filters['district_id'];
        }
        if (!empty($filters['rural_urban'])) {
            $this->rural_urban = $filters['rural_urban'];
        }
        if (!empty($filters['subdivision_id'])) {
            $this->subdivision_id = $filters['subdivision_id'];
        }
        $this->blockurban = !empty($filters['blockurban']) ? $filters['blockurban'] : null;
        $this->gp_ward = !empty($filters['gp_ward']) ? $filters['gp_ward'] : null;

        // Persist the chosen LGD filter so it survives navigation away and back.
        session([
            'apy_verifier_lgd_filter' => [
                'district_id' => $this->district_id,
                'rural_urban' => $this->rural_urban,
                'subdivision_id' => $this->subdivision_id,
                'blockurban' => $this->blockurban,
                'gp_ward' => $this->gp_ward,
            ]
        ]);

        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }
    public function boot(): void
    {
        if (empty($this->conn)) {
            $this->conn = ZoneDB::getWriteConnection();
        }
    }

    public function mount()
    {
        // $this->conn = ZoneDB::getReadConnection();
        $this->conn = ZoneDB::getWriteConnection();

        // ── Restore persisted LGD filter (set when user changed the filter) ──
        $saved = session('apy_verifier_lgd_filter');
        if (!empty($saved)) {
            $this->district_id = $saved['district_id'] ?? null;
            $this->rural_urban = $saved['rural_urban'] ?? null;
            $this->subdivision_id = $saved['subdivision_id'] ?? null;
            $this->blockurban = $saved['blockurban'] ?? null;
            $this->gp_ward = $saved['gp_ward'] ?? null;
            return;
        }

        // ── Fall back: populate from the user's login lgd_session ─────────────
        $select_lgd = session('lgd_session');

        if (!empty($select_lgd['district_id'])) {
            $this->district_id = (int) Crypt::decryptString($select_lgd['district_id']);
        }

        if (!empty($select_lgd['block_id'])) {
            $this->blockurban = (int) Crypt::decryptString($select_lgd['block_id']);
            $this->rural_urban = 2;
        }

        if (!empty($select_lgd['subdivision_id'])) {
            $this->subdivision_id = (int) Crypt::decryptString($select_lgd['subdivision_id']);
            $this->rural_urban = 1;
        }
    }
    public function resetFilters(): void
    {
        $this->search = '';
        $this->verifier_filter = 0;
        $this->create_mode_filter = '';

        // ── Clear persisted LGD filter and restore login defaults ─────────────
        session()->forget('apy_verifier_lgd_filter');

        $this->district_id = null;
        $this->rural_urban = null;
        $this->subdivision_id = null;
        $this->blockurban = null;
        $this->gp_ward = null;

        $select_lgd = session('lgd_session');
        if (!empty($select_lgd['district_id'])) {
            $this->district_id = (int) Crypt::decryptString($select_lgd['district_id']);
        }
        if (!empty($select_lgd['block_id'])) {
            $this->blockurban = (int) Crypt::decryptString($select_lgd['block_id']);
            $this->rural_urban = 2;
        }
        if (!empty($select_lgd['subdivision_id'])) {
            $this->subdivision_id = (int) Crypt::decryptString($select_lgd['subdivision_id']);
            $this->rural_urban = 1;
        }

        $this->resetPage();
        $this->dispatch('resetChildFilters');
    }

    /**
     * Reset create_mode_filter and page when verifier_filter tab changes.
     */
    public function updatedVerifierFilter(): void
    {
        $this->create_mode_filter = '';
        $this->resetPage();
    }

    public function updatedCreateModeFilter(): void
    {
        $this->resetPage();
    }

    public function exportExcel()
    {
        [$where, $bindings] = $this->buildWhere();

        $sql = "
            SELECT DISTINCT 
                f.id AS family_id,
                f.app_serial,
                f.created_by_dist_code,
                f.area_type,
                f.lgd_district_code AS family_lgd_district_code,
                f.lgd_block_mc_code,
                f.lgd_gp_ward_code,
                f.create_mode,
                hof.member_name,
                hof.mobile_no
            FROM   dbt_apy.families f
            JOIN   dbt_apy.family_members fm ON fm.family_id = f.id
            LEFT JOIN dbt_apy.family_members hof ON hof.family_id = f.id AND COALESCE(hof.is_hof, false) = true
            WHERE  {$where} 
              AND fm.is_deleted = false 
              AND (fm.gender='F' AND fm.applying_for_annapurna_bhandar = true AND (fm.next_level_role_id = 13 OR fm.next_level_role_id = 15 OR fm.next_level_role_id = 18))
        ";

        $rows = DB::connection($this->conn)->select($sql, $bindings);

        if (empty($rows)) {
            session()->flash('error', 'No data found to export.');
            return;
        }

        $this->resolveLocationNames($rows);

        $exportData = [];
        foreach ($rows as $row) {
            $appId = $row->app_serial ? $row->created_by_dist_code . $row->app_serial : '';

            $parts = [];
            if (strtoupper($row->area_type ?? '') === 'RURAL') {
                if ($row->district ?? null)
                    $parts[] = 'Dist: ' . $row->district;
                if ($row->block ?? null)
                    $parts[] = 'Block: ' . $row->block;
                if ($row->gp ?? null)
                    $parts[] = 'GP: ' . $row->gp;
            } else {
                if ($row->district ?? null)
                    $parts[] = 'Dist: ' . $row->district;
                if ($row->ulb ?? null)
                    $parts[] = 'ULB: ' . $row->ulb;
                if ($row->ward ?? null)
                    $parts[] = 'Ward: ' . $row->ward;
            }
            $address = $parts ? implode(' / ', $parts) : '';

            $entryMode = strtoupper($row->create_mode ?? '') === 'C' ? 'Citizen' : 'Office';

            $exportData[] = [
                $appId,
                $row->member_name ?? '',
                $row->mobile_no ?? '',
                $address,
                $entryMode
            ];
        }

        $filename = 'Verifier_Data_' . date('Ymd_His') . '.xlsx';
        return Excel::download(new VerifierDataExport($exportData), $filename);
    }

    /**
     * Build shared WHERE clause and bindings for Verifier Queue.
     * Filters on FAMILY level (f.next_level_role_id).
     * Verifier sees: f.next_level_role_id IN (15, 18)
     *   - filter 1 = after enquiry  (role=15)
     *   - filter 2 = accepted       (role=18)
     */
    private function buildWhere(): array
    {
        $conditions = [];
        $bindings = [];

        if ($this->district_id) {
            $conditions[] = 'f.lgd_district_code = ?';
            $bindings[] = $this->district_id;
            $conditions[] = 'f.created_by_dist_code = ?';
            $bindings[] = $this->district_id;
        }
        if ($this->rural_urban == 1) {
            // Urban
            if ($this->subdivision_id) {
                $conditions[] = 'f.created_by_local_body_code = ' . (int) $this->subdivision_id;
            }
            if ($this->blockurban) {
                $conditions[] = 'f.lgd_block_mc_code = ?';
                $bindings[] = $this->blockurban;
            }
            if ($this->gp_ward) {
                $conditions[] = 'f.lgd_gp_ward_code = ?';
                $bindings[] = $this->gp_ward;
            }
        } elseif ($this->rural_urban == 2) {
            // Rural
            if ($this->blockurban) {
                $conditions[] = 'f.created_by_local_body_code = ' . (int) $this->blockurban;
                $conditions[] = 'f.lgd_block_mc_code = ?';
                $bindings[] = $this->blockurban;
            }
            if ($this->gp_ward) {
                $conditions[] = 'f.lgd_gp_ward_code = ?';
                $bindings[] = $this->gp_ward;
            }
        } else {
            if ($this->subdivision_id) {
                $conditions[] = 'f.created_by_local_body_code = ' . (int) $this->subdivision_id;
            } elseif ($this->blockurban) {
                $conditions[] = 'f.created_by_local_body_code = ' . (int) $this->blockurban;
            }
        }



        if ($this->district_id) {
            $this->all = true;
            $this->enquiry_conn = true;
            $this->enquiry_processed_conn = true;
            $this->accepted_applications_conn = true;
            $this->july_lot_conn = true;
            $this->paid_on_june_conn = true;
            $this->jks_entry_conn = true;
            $this->physical_application_conn = true;
        }


        // Verifier tab filter:
        if ($this->verifier_filter == 0 && $this->all) {
            // Tab: ALL
            $conditions[] = "((f.next_level_role_id = 15 AND fm.next_level_role_id = 15) OR (f.next_level_role_id = 13 AND fm.next_level_role_id = 13))";
        } elseif ($this->verifier_filter == 7 && $this->july_lot_conn) {
            // Tab (Paid on July): members paid in APY with applied for annapurna bhandar
            $conditions[] = "((f.next_level_role_id = 15 AND fm.next_level_role_id = 15) OR (f.next_level_role_id = 13 AND fm.next_level_role_id = 13))";
            $conditions[] = "fm.july_payment = true";
        } elseif ($this->verifier_filter == 1 && $this->enquiry_conn) {
            // Tab 1: Under Enquiry
            $conditions[] = "(f.under_enquiry  = TRUE OR fm.under_enquiry  = TRUE) AND ((f.next_level_role_id = 15 AND fm.next_level_role_id = 15) OR (f.next_level_role_id = 13 AND fm.next_level_role_id = 13))";
        } elseif ($this->verifier_filter == 4 && $this->paid_on_june_conn) {
            // Tab 2 (Paid on June): members paid in APY with applied for annapurna bhandar
            $conditions[] = "((f.next_level_role_id = 15 AND fm.next_level_role_id = 15) OR (f.next_level_role_id = 13 AND fm.next_level_role_id = 13))";
            $conditions[] = "fm.lb_data_paid_apy = true";
        } elseif ($this->verifier_filter == 5 && $this->jks_entry_conn) {
            // Tab 3: JKS Entry
            $conditions[] = "((f.next_level_role_id = 15 AND fm.next_level_role_id = 15) OR (f.next_level_role_id = 13 AND fm.next_level_role_id = 13))";
            $conditions[] = "(f.jks_id IS NOT NULL AND f.jks_id <> '0000000000000')";
        } elseif ($this->verifier_filter == 6 && $this->physical_application_conn) {
            // Tab 4: Physical Application -Earlier
            $conditions[] = "((f.next_level_role_id = 15 AND fm.next_level_role_id = 15) OR (f.next_level_role_id = 13 AND fm.next_level_role_id = 13))";
            $conditions[] = "(f.jks_id IS NOT NULL AND f.jks_id = '0000000000000')";
        } elseif ($this->verifier_filter == 2 && $this->enquiry_processed_conn) {
            // Tab 3: Pending after Enquiry (next_level_role_id = 15)
            $conditions[] = "((f.next_level_role_id = 15 AND fm.next_level_role_id = 15) OR (f.next_level_role_id = 13 AND fm.next_level_role_id = 13))";
            // if ($this->enquiry_conn) {
            //     $conditions[] = "(f.under_enquiry  = FALSE OR fm.under_enquiry  = FALSE)";
            // }
            $conditions[] = '(f.under_enquiry  = FALSE AND fm.under_enquiry  = FALSE)';
        } elseif ($this->verifier_filter == 3 && $this->accepted_applications_conn) {
            // Tab 4: After Accepting the Application (role=18)
            $conditions[] = "f.next_level_role_id = 18 AND fm.next_level_role_id = 18";
            // if ($this->district_id != 315) {
            //     $conditions[] = "fm.july_payment = true";
            // }
            // if ($this->enquiry_conn) {
            //     $conditions[] = "(f.under_enquiry  = FALSE AND fm.under_enquiry  = FALSE)";
            // }
        } else {
            // Default: show both or all applicable
            $defaultConds = [
                "(f.next_level_role_id = 15 AND fm.next_level_role_id = 15)",
                "(f.next_level_role_id = 18 AND fm.next_level_role_id = 18)"
            ];
            if ($this->enquiry_conn) {
                $defaultConds[] = '(f.under_enquiry  = FALSE AND fm.under_enquiry  = FALSE)';
            }
            $conditions[] = "(" . implode(" OR ", $defaultConds) . ")";
        }

        // Application Entry Mode filter
        if ($this->create_mode_filter === 'online') {
            $conditions[] = "(f.create_mode = 'C' OR f.create_mode = 'c') AND (fm.create_mode = 'C' OR fm.create_mode = 'c')";
        } elseif ($this->create_mode_filter === 'office') {
            $conditions[] = "(f.create_mode = 'O' OR f.create_mode = 'o') AND (fm.create_mode = 'O' OR fm.create_mode = 'o')";
        }





        if ($this->search !== '') {
            $searchTerm = trim($this->search);

            if (preg_match('/^\d{12}$/', $searchTerm)) {
                // If length is 12, trim first 3 digits and search on app_serial
                $conditions[] = 'f.app_serial = ?';
                $bindings[] = substr($searchTerm, 3);
            } elseif (preg_match('/^\d{9}$/', $searchTerm)) {
                // If length is 9, search directly on app_serial
                $conditions[] = 'f.app_serial = ?';
                $bindings[] = $searchTerm;
            } else {
                $conditions[] = '(CAST(f.tmp_application_id AS TEXT) ILIKE ?
                                  OR CAST(f.app_serial AS TEXT) ILIKE ?
                                  OR hof.member_name ILIKE ?
                                  OR hof.mobile_no   ILIKE ?)';

                $term = '%' . $searchTerm . '%';
                $bindings[] = $term;
                $bindings[] = $term;
                $bindings[] = $term;
                $bindings[] = $term;
            }
        }

        return [implode(' AND ', $conditions), $bindings];
    }

    public function render()
    {
        [$where, $bindings] = $this->buildWhere();

        $joinHof = "";
        if ($this->search !== '') {
            $joinHof = "LEFT JOIN dbt_apy.family_members hof 
                        ON hof.family_id = f.id 
                       AND hof.lgd_district_code = f.lgd_district_code 
                       AND COALESCE(hof.is_hof, false) = true";
        }

        if ($this->verifier_filter == 4) {
            $memberFilter = "fm.gender='F' AND fm.applying_for_annapurna_bhandar = true AND fm.lb_data_paid_apy = true AND (fm.next_level_role_id = 13 OR fm.next_level_role_id = 15)";
        } elseif ($this->verifier_filter == 7) {
            $memberFilter = "fm.gender='F' AND fm.applying_for_annapurna_bhandar = true AND fm.july_payment = true AND (fm.next_level_role_id = 13 OR fm.next_level_role_id = 15)";
        } elseif ($this->verifier_filter == 0) {
            $memberFilter = "fm.gender='F' AND fm.applying_for_annapurna_bhandar = true AND (fm.next_level_role_id = 13 OR fm.next_level_role_id = 15)";
        } else {
            $memberFilter = "fm.gender='F' AND fm.applying_for_annapurna_bhandar = true AND (fm.next_level_role_id = 13 OR fm.next_level_role_id = 15 OR fm.next_level_role_id = 18)";
        }

        $countSql = "
            SELECT COUNT(DISTINCT f.id) AS total
            FROM   dbt_apy.families f
            JOIN   dbt_apy.family_members fm 
                   ON fm.family_id = f.id AND fm.lgd_district_code = f.lgd_district_code
            {$joinHof}
            WHERE  {$where} 
              AND  fm.is_deleted = false 
              AND  f.is_deleted = false 
              AND  ({$memberFilter})
        ";

        $total = (int) DB::connection($this->conn)
            ->selectOne($countSql, $bindings)
            ->total;

        // ── 2. Get paginated family IDs ──────────────────────────────────────
        $page = $this->getPage();
        $offset = ($page - 1) * $this->perPage;

        $familyIdsSql = "
            SELECT DISTINCT f.id AS family_id, f.created_at
            FROM   dbt_apy.families f
            JOIN   dbt_apy.family_members fm 
                   ON fm.family_id = f.id AND fm.lgd_district_code = f.lgd_district_code
            {$joinHof}
            WHERE  {$where} 
              AND  fm.is_deleted = false 
              AND  f.is_deleted = false 
              AND  ({$memberFilter})
            ORDER  BY f.created_at DESC, f.id ASC
            LIMIT  ? OFFSET ?
        ";
        $familyIdRows = DB::connection($this->conn)
            ->select($familyIdsSql, array_merge($bindings, [$this->perPage, $offset]));
        $familyIds = array_map(fn($r) => $r->family_id, $familyIdRows);
        if (empty($familyIds)) {
            $paginator = new LengthAwarePaginator(
                collect(),
                $total,
                $this->perPage,
                $page,
                ['path' => request()->url(), 'query' => request()->query()]
            );
            return view('livewire.annapurna-yojana.verifier-index-table', [
                'families' => collect(),
                'paginator' => $paginator,
            ]);
        }
        $placeholders = implode(',', array_fill(0, count($familyIds), '?::uuid'));
        $districtFilter = "";
        $memberBindings = [];
        if ($this->district_id) {
            $districtFilter = "f.lgd_district_code = ? AND fm.lgd_district_code = ? AND ";
            $memberBindings[] = $this->district_id;
            $memberBindings[] = $this->district_id;
        }
        $memberBindings = array_merge($memberBindings, $familyIds);

        $membersSql = "
            SELECT
                f.id                               AS family_id,
                f.app_serial,
                f.created_by_dist_code,
                f.next_level_role_id               AS family_role_id,
                f.total_family_members,
                f.area_type,
                f.lgd_district_code                AS family_lgd_district_code,
                f.lgd_block_mc_code,
                f.lgd_gp_ward_code,
                f.created_at,
                f.create_mode,
                CAST(f.tmp_application_id AS TEXT) AS application_id,
                fm.id                              AS member_id,
                fm.member_name,
                fm.is_hof,
                fm.gender,
                fm.date_of_birth,
                fm.aadhaar_no,
                fm.mobile_no,
                fm.applying_for_annapurna_bhandar,
                fm.next_level_role_id              AS member_role_id,
                fm.family_serial,
                fm.lgd_district_code               AS member_lgd_district_code,
                f.enquiry_remarks
            FROM   dbt_apy.families f
            JOIN   dbt_apy.family_members fm 
                   ON fm.family_id = f.id AND fm.lgd_district_code = f.lgd_district_code
            WHERE  {$districtFilter}
                   f.id IN ({$placeholders}) 
              AND fm.is_deleted = false 
              AND f.is_deleted = false
            ORDER  BY f.created_at DESC, f.id ASC, fm.is_hof DESC, fm.id ASC
        ";

        $rows = DB::connection($this->conn)->select($membersSql, $memberBindings);

        // if (Auth::id() == 33028 && $this->verifier_filter == 2) {
        //     dump($familyIdsSql);
        //     dump($countSql);
        //     dump($membersSql);
        // }
        // ── 4. Resolve location names ────────────────────────────────────────
        $this->resolveLocationNames($rows);
        // ── 5. Group by family_id ────────────────────────────────────────────
        $families = collect($rows)->groupBy('family_id');
        // ── 6. Paginator ─────────────────────────────────────────────────────
        $paginator = new LengthAwarePaginator(
            $families,
            $total,
            $this->perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return view('livewire.annapurna-yojana.verifier-index-table', [
            'families' => $families,
            'paginator' => $paginator,
        ]);
    }


    /**
     * Bulk resolve LGD names to avoid N+1 queries.
     * Works with the flat member rows — family location fields are aliased as family_*.
     */
    protected function resolveLocationNames(array $rows): void
    {
        if (empty($rows))
            return;

        $districtIds = [];
        $blockIds = [];
        $gpIds = [];
        $ulbIds = [];
        $wardIds = [];

        foreach ($rows as $row) {
            $distCode = $row->family_lgd_district_code ?? null;
            $blockCode = $row->lgd_block_mc_code ?? null;
            $gpCode = $row->lgd_gp_ward_code ?? null;
            $areaType = strtoupper($row->area_type ?? '');

            if ($distCode)
                $districtIds[] = $distCode;
            if ($areaType === 'RURAL') {
                if ($blockCode)
                    $blockIds[] = $blockCode;
                if ($gpCode)
                    $gpIds[] = $gpCode;
            } else {
                if ($blockCode)
                    $ulbIds[] = $blockCode;
                if ($gpCode)
                    $wardIds[] = $gpCode;
            }
        }

        $districts = !empty($districtIds) ? District::whereIn('lgd_code', array_unique($districtIds))->pluck('name', 'lgd_code') : collect();
        $blocks = !empty($blockIds) ? Block::whereIn('lgd_code', array_unique($blockIds))->pluck('name', 'lgd_code') : collect();
        $gps = !empty($gpIds) ? Panchayat::whereIn('lgd_code', array_unique($gpIds))->pluck('name', 'lgd_code') : collect();
        $ulbs = !empty($ulbIds) ? Municipality::whereIn('lgd_code', array_unique($ulbIds))->pluck('name', 'lgd_code') : collect();
        $wards = !empty($wardIds) ? Ward::whereIn('lgd_code', array_unique($wardIds))->pluck('name', 'lgd_code') : collect();

        foreach ($rows as $row) {
            $distCode = $row->family_lgd_district_code ?? null;
            $blockCode = $row->lgd_block_mc_code ?? null;
            $gpCode = $row->lgd_gp_ward_code ?? null;
            $areaType = strtoupper($row->area_type ?? '');

            $row->district = $districts[$distCode] ?? null;
            if ($areaType === 'RURAL') {
                $row->block = $blocks[$blockCode] ?? null;
                $row->gp = $gps[$gpCode] ?? null;
                $row->ward = null;
                $row->ulb = null;
            } else {
                $row->block = null;
                $row->gp = null;
                $row->ulb = $ulbs[$blockCode] ?? null;
                $row->ward = $wards[$gpCode] ?? null;
            }
        }
    }
}
