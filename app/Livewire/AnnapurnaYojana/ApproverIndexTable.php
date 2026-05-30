<?php

namespace App\Livewire\AnnapurnaYojana;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;

class ApproverIndexTable extends Component
{
    use WithPagination;

    // ── LGD Filter values (populated by filtersApplied event) ──────────────
    public $district_id    = null;
    public $rural_urban    = null; // 1 = Urban · 2 = Rural
    public $subdivision_id = null;
    public $blockurban     = null; // block_id (Rural) or municipality_id (Urban)
    public $gp_ward        = null; // panchayat_id (Rural) or ward_id (Urban)

    // ── Other filters ───────────────────────────────────────────────────────
    public string $gender  = '';
    public string $search  = '';
    public int    $perPage = 15;
    public string $application_queue = 'pending'; // 'pending' or 'reverted'

    // ── Modal action properties ─────────────────────────────────────────────
    public $showActionModal = false;
    public $selectedFamilyId = null;
    public $selectedMemberId = null;
    public $modalOpType = 'Approve'; // 'Approve', 'Revert', 'Reject'
    public $modalRemarks = '';

    protected $queryString = [
        'search'            => ['except' => ''],
        'gender'            => ['except' => ''],
        'application_queue' => ['except' => 'pending'],
    ];

    // ── Listen to FilterLgdMaster dispatch ──────────────────────────────────
    #[On('filtersApplied')]
    public function filtersApplied(array $filters): void
    {
        $this->district_id    = $filters['district_id']    ?? null;
        $this->rural_urban    = $filters['rural_urban']    ?? null;
        $this->subdivision_id = $filters['subdivision_id'] ?? null;
        $this->blockurban     = $filters['blockurban']     ?? null;
        $this->gp_ward        = $filters['gp_ward']        ?? null;
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }
    public function updatingGender(): void
    {
        $this->resetPage();
    }

    public function mount()
    {
        $this->ensureSchema();

        // Populate session-based default LGD filters
        $select_lgd = session('lgd_session');

        if (!empty($select_lgd['district_id'])) {
            $this->district_id = (int) \Illuminate\Support\Facades\Crypt::decryptString($select_lgd['district_id']);
        }

        if (!empty($select_lgd['block_id'])) {
            $this->blockurban = (int) \Illuminate\Support\Facades\Crypt::decryptString($select_lgd['block_id']);
            $this->rural_urban = 2;
        }

        if (!empty($select_lgd['subdivision_id'])) {
            $this->subdivision_id = (int) \Illuminate\Support\Facades\Crypt::decryptString($select_lgd['subdivision_id']);
            $this->rural_urban = 1;
        }
    }

    /**
     * Run dynamic ALTER TABLE commands to ensure verification/approval remarks and document columns exist.
     */
    protected function ensureSchema(): void
    {
        try {
            $conn = DB::connection('pgsql_annapurna');

            // Columns to add to families
            $familiesCols = [
                'next_level_role_id' => 'SMALLINT DEFAULT 0',
                'is_reverted' => 'SMALLINT DEFAULT 0',
                'verification_datetime' => 'TIMESTAMP WITHOUT TIME ZONE',
                'approval_datetime' => 'TIMESTAMP WITHOUT TIME ZONE',
                'verification_remarks' => 'TEXT',
                'verification_doc_path' => 'TEXT',
                'approval_remarks' => 'TEXT',
                'approval_doc_path' => 'TEXT'
            ];

            foreach ($familiesCols as $colName => $colType) {
                $exists = $conn->selectOne("
                    SELECT 1 
                    FROM information_schema.columns 
                    WHERE table_schema = 'dbt_apy' 
                      AND table_name = 'families' 
                      AND column_name = ?
                ", [$colName]);

                if (!$exists) {
                    $conn->statement("ALTER TABLE dbt_apy.families ADD COLUMN {$colName} {$colType}");
                }
            }

            // Columns to add to family_members
            $membersCols = [
                'next_level_role_id' => 'SMALLINT DEFAULT 0',
                'is_reverted' => 'SMALLINT DEFAULT 0',
                'verification_datetime' => 'TIMESTAMP WITHOUT TIME ZONE',
                'approval_datetime' => 'TIMESTAMP WITHOUT TIME ZONE'
            ];

            foreach ($membersCols as $colName => $colType) {
                $exists = $conn->selectOne("
                    SELECT 1 
                    FROM information_schema.columns 
                    WHERE table_schema = 'dbt_apy' 
                      AND table_name = 'family_members' 
                      AND column_name = ?
                ", [$colName]);

                if (!$exists) {
                    $conn->statement("ALTER TABLE dbt_apy.family_members ADD COLUMN {$colName} {$colType}");
                }
            }

            // Clean up any non-applying members who accidentally got role ID updated
            $conn->statement("
                UPDATE dbt_apy.family_members 
                SET    next_level_role_id = 0, 
                       is_reverted = 0 
                WHERE  COALESCE(applying_for_annapurna_bhandar, false) = false 
                  AND  next_level_role_id != 0
            ");
        } catch (\Exception $e) {
            \Log::warning('Dynamic schema update failed on index: ' . $e->getMessage());
        }
    }

    public function setQueue($queue): void
    {
        if (in_array($queue, ['pending', 'reverted'])) {
            $this->application_queue = $queue;
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->search        = '';
        $this->gender        = '';
        $this->district_id   = null;
        $this->rural_urban   = null;
        $this->subdivision_id = null;
        $this->blockurban    = null;
        $this->gp_ward       = null;
        $this->application_queue = 'pending';
        $this->resetPage();
        $this->dispatch('resetChildFilters');
    }

    /**
     * Build shared WHERE clause and bindings for Approver Queue.
     */
    private function buildWhere(): array
    {
        $conditions = [];
        $bindings   = [];

        $conditions[] = 'COALESCE(fm.applying_for_annapurna_bhandar, false) = true';
        $conditions[] = "fm.gender ILIKE 'Female'";
        $conditions[] = "fm.date_of_birth IS NOT NULL AND fm.date_of_birth::text != '' AND EXTRACT(YEAR FROM AGE(fm.date_of_birth::date)) >= 25 AND EXTRACT(YEAR FROM AGE(fm.date_of_birth::date)) < 60";

        // Apply queue filtration
        if ($this->application_queue === 'reverted') {
            $conditions[] = 'COALESCE(fm.is_reverted, 0) = 1';
            $conditions[] = 'COALESCE(fm.next_level_role_id, 0) = 50'; // Reverted by Approver to Verifier
        } else {
            $conditions[] = 'COALESCE(fm.is_reverted, 0) = 0';
            $conditions[] = 'COALESCE(fm.next_level_role_id, 0) = 50'; // Verified applications pending approval
        }

        if ($this->district_id) {
            $conditions[] = 'fm.created_by_dist_code = ?';
            $bindings[]   = $this->district_id;
        }

        if ($this->subdivision_id) {
            $muniIds = \App\Models\Municipality::where('subdivision_id', $this->subdivision_id)->pluck('id')->toArray();
            if (!empty($muniIds)) {
                $placeholders = implode(',', array_fill(0, count($muniIds), '?'));
                $conditions[] = "f.ulb IN ({$placeholders})";
                foreach ($muniIds as $id) {
                    $bindings[] = $id;
                }
            } else {
                $conditions[] = '1 = 0';
            }
        }

        if ($this->rural_urban == 1) {
            if ($this->blockurban) {
                $conditions[] = 'f.ulb = ?';
                $bindings[]   = $this->blockurban;
            }
            if ($this->gp_ward) {
                $conditions[] = 'f.lgd_gp_ward_code = ?';
                $bindings[]   = $this->gp_ward;
            }
        } elseif ($this->rural_urban == 2) {
            if ($this->blockurban) {
                $conditions[] = 'fm.created_by_local_body_code = ?';
                $bindings[]   = $this->blockurban;
            }
            if ($this->gp_ward) {
                $conditions[] = 'f.lgd_gp_ward_code = ?';
                $bindings[]   = $this->gp_ward;
            }
        }

        if ($this->gender !== '') {
            $conditions[] = 'fm.gender ILIKE ?';
            $bindings[]   = $this->gender;
        }

        if ($this->search !== '') {
            $conditions[] = '(CAST(f.application_id AS TEXT) ILIKE ?
                              OR fm.member_name ILIKE ?
                              OR fm.aadhaar_no  ILIKE ?
                              OR fm.mobile_no   ILIKE ?)';
            $term         = '%' . $this->search . '%';
            $bindings[]   = $term;
            $bindings[]   = $term;
            $bindings[]   = $term;
            $bindings[]   = $term;
        }

        return [implode(' AND ', $conditions), $bindings];
    }

    /**
     * Action Modal controls
     */
    public function openActionModal($familyId, $opType = 'Approve', $memberId = null)
    {
        $this->selectedFamilyId = (int)$familyId;
        $this->selectedMemberId = $memberId ? (int)$memberId : null;
        $this->modalOpType = $opType;
        $this->modalRemarks = '';
        $this->resetErrorBag();
        $this->showActionModal = true;
    }

    public function closeActionModal()
    {
        $this->showActionModal = false;
        $this->selectedFamilyId = null;
        $this->selectedMemberId = null;
        $this->modalRemarks = '';
        $this->resetErrorBag();
    }

    public function render()
    {
        [$where, $bindings] = $this->buildWhere();

        // ── 1. Count distinct families ───────────────────────────────────────
        $countSql = "
            SELECT COUNT(DISTINCT f.id) AS total
            FROM   dbt_apy.families f
            INNER  JOIN dbt_apy.family_members fm ON fm.family_id = f.id
            WHERE  {$where}
        ";

        $total = (int) DB::connection('pgsql_annapurna')
            ->selectOne($countSql, $bindings)
            ->total;

        // ── 2. Paginate family IDs ───────────────────────────────────────────
        $page   = $this->getPage();
        $offset = ($page - 1) * $this->perPage;

        $familyIdSql = "
            SELECT DISTINCT f.id AS family_id
            FROM   dbt_apy.families f
            INNER  JOIN dbt_apy.family_members fm ON fm.family_id = f.id
            WHERE  {$where}
            ORDER  BY f.id ASC
            LIMIT  ? OFFSET ?
        ";

        $familyIds = collect(
            DB::connection('pgsql_annapurna')
                ->select($familyIdSql, array_merge($bindings, [$this->perPage, $offset]))
        )->pluck('family_id')->toArray();

        // ── 3. Fetch all members for those families ──────────────────────────
        $families = collect();

        if (!empty($familyIds)) {
            // Approver: fetch ONLY eligible, verified members matching the queue (role=50)
            $placeholders   = implode(',', array_fill(0, count($familyIds), '?'));
            
            $revertedVal = $this->application_queue === 'reverted' ? 1 : 0;
            $roleIdVal   = 50;

            // Bind family IDs first, then queue values
            $memberBindings = array_merge($familyIds, [$revertedVal, $roleIdVal]);

            $membersSql = "
                SELECT
                    f.id                                 AS family_id,
                    CAST(f.application_id AS TEXT)       AS application_id,
                    f.area_type,
                    f.lgd_gp_ward_code,
                    f.ulb,
                    fm.created_by_dist_code,
                    fm.created_by_local_body_code,
                    f.application_status,
                    f.next_level_role_id,
                    f.is_reverted,
                    f.total_family_members,
                    fm.id                                AS member_id,
                    fm.member_name,
                    fm.is_hof,
                    fm.mobile_no,
                    fm.aadhaar_no,
                    fm.date_of_birth,
                    fm.gender,
                    fm.social_category,
                    fm.digital_ration_card_no,
                    fm.applying_for_annapurna_bhandar,
                    fm.next_level_role_id                AS member_role_id,
                    fm.is_reverted                       AS member_is_reverted
                FROM   dbt_apy.families f
                INNER  JOIN dbt_apy.family_members fm ON fm.family_id = f.id
                WHERE  fm.family_id IN ({$placeholders})
                  AND  COALESCE(fm.applying_for_annapurna_bhandar, false) = true
                  AND  fm.gender ILIKE 'Female'
                  AND  fm.date_of_birth IS NOT NULL
                  AND  fm.date_of_birth::text != ''
                  AND  EXTRACT(YEAR FROM AGE(fm.date_of_birth::date)) >= 25
                  AND  EXTRACT(YEAR FROM AGE(fm.date_of_birth::date)) < 60
                  AND  COALESCE(fm.is_reverted, 0) = ?
                  AND  COALESCE(fm.next_level_role_id, 0) = ?
                ORDER  BY f.id ASC, fm.next_level_role_id DESC, fm.id ASC
            ";

            $rows = DB::connection('pgsql_annapurna')->select($membersSql, $memberBindings);

            // Resolve location names dynamically
            $this->resolveLocationNames($rows);

            $families = collect($rows)->groupBy('family_id');
        }

        // ── 5. Paginator for links ───────────────────────────────────────────
        $paginator = new LengthAwarePaginator(
            $families->values(),
            $total,
            $this->perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return view('livewire.annapurna-yojana.approver-index-table', [
            'families'  => $families,
            'paginator' => $paginator,
        ]);
    }

    /**
     * Bulk resolve LGD names from the default connection to avoid N+1 queries.
     */
    protected function resolveLocationNames(array $rows): void
    {
        if (empty($rows)) return;

        $districtIds = [];
        $blockIds = [];
        $gpIds = [];
        $ulbIds = [];
        $wardIds = [];

        foreach ($rows as $row) {
            if (!empty($row->created_by_dist_code)) $districtIds[] = $row->created_by_dist_code;
            if ($row->area_type === 'Rural') {
                if (!empty($row->created_by_local_body_code)) $blockIds[] = $row->created_by_local_body_code;
                if (!empty($row->lgd_gp_ward_code)) $gpIds[] = $row->lgd_gp_ward_code;
            } else {
                if (!empty($row->ulb)) $ulbIds[] = $row->ulb;
                if (!empty($row->lgd_gp_ward_code)) $wardIds[] = $row->lgd_gp_ward_code;
            }
        }

        $districts = !empty($districtIds) ? \App\Models\District::whereIn('id', array_unique($districtIds))->pluck('name', 'id') : collect();
        $blocks = !empty($blockIds) ? \App\Models\Block::whereIn('id', array_unique($blockIds))->pluck('name', 'id') : collect();
        $gps = !empty($gpIds) ? \App\Models\Panchayat::whereIn('id', array_unique($gpIds))->pluck('name', 'id') : collect();
        $ulbs = !empty($ulbIds) ? \App\Models\Municipality::whereIn('id', array_unique($ulbIds))->pluck('name', 'id') : collect();
        $wards = !empty($wardIds) ? \App\Models\Ward::whereIn('id', array_unique($wardIds))->pluck('name', 'id') : collect();

        foreach ($rows as $row) {
            $row->district = $districts[$row->created_by_dist_code] ?? null;
            if ($row->area_type === 'Rural') {
                $row->block = $blocks[$row->created_by_local_body_code] ?? null;
                $row->gp = $gps[$row->lgd_gp_ward_code] ?? null;
                $row->ward = null;
                $row->ulb = null;
            } else {
                $row->block = null;
                $row->gp = null;
                $row->ulb = $ulbs[$row->ulb] ?? null;
                $row->ward = $wards[$row->lgd_gp_ward_code] ?? null;
            }
            $row->status = $row->application_status ?? null;
        }
    }
}
