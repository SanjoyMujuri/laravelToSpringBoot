<?php

namespace App\Livewire\ProcessApplication;

use App\Facades\ZoneDB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\On;
use Livewire\Component;

class AYApplicationSearch extends Component
{
    // ── Search Fields ──────────────────────────────────────────────
    public string $searchType  = 'application_id'; // 'application_id' | 'mobile_no' | 'aadhaar_no'
    public string $searchValue = '';

    // ── District fallback (shown when session has no district) ─────
    /** Manually chosen district when lgd_session has no district_id */
    public ?string $selectedDistrict = null;
    /** Populated from public/js/master-data/districts.js in mount() */
    public array $districts = [];

    // ── Resolved from lgd_session ──────────────────────────────────
    public ?int $districtId    = null;
    public ?int $blockId       = null;
    public ?int $subdivisionId = null;
    public array $results      = [];
    public bool  $searched     = false;
    public ?string $searchTime = null;
    public ?string $errorMsg   = null;
    public ?string $expandedFamilyId = null;
    public array   $familyMembers    = [];
    // ── Preview panel ─────────────────────────────────────────────
    public ?string $selectedFamilyId = null;
    public ?int $selectedFamilyDistrict = null;
    public bool    $showPreview      = false;

    // ── Member Edit Modal & Staged Edits ──────────────────────────
    public bool $showEditMemberModal = false;
    public ?string $editingMemberId = null;
    public ?string $editingFamilyId = null;
    public ?int $editingLgdDistrictCode = null;
    public ?string $editingMemberName = null;

    // 3 Editable Fields
    public string $editGender = 'F';
    public string $editDob = '';
    public string $editApplyingForAnnapurna = '0';
    public ?string $updateSuccessMsg = null;

    /** Staged pending edits: [ member_id => [ id, family_id, lgd_district_code, member_name, gender, date_of_birth, applying_for_annapurna_bhandar ] ] */
    public array $pendingMemberEdits = [];
    protected ?string $conn = null;
    public function mount(): void
    {
        $this->districts = $this->getMasterDataArray('districts.js');
        $this->resolveSessionLocation();
        if ($this->districtId && ! $this->selectedDistrict) {
            $this->selectedDistrict = (string) $this->districtId;
        }
        $this->resolveConnection();
    }

    public function boot(): void
    {
        $this->resolveConnection();
    }

    /**
     * Parse a JS master-data file (e.g. districts.js) and return an array
     * of ['id' => ..., 'text' => ...] entries.
     * Same approach used by SubmittedApplicationsList and similar components.
     */
    private function getMasterDataArray(string $filename): array
    {
        $filePath = public_path('js/master-data/' . $filename);
        if (! file_exists($filePath)) {
            return [];
        }
        $content  = file_get_contents($filePath);
        $startPos = strpos($content, '[');
        $endPos   = strrpos($content, ']');
        if ($startPos === false || $endPos === false) {
            return [];
        }
        $jsArrayStr = substr($content, $startPos, $endPos - $startPos + 1);
        $jsonStr    = preg_replace('/([{,]\s*)([a-zA-Z_][a-zA-Z0-9_]*)\s*:/', '$1"$2":', $jsArrayStr);
        $jsonStr    = preg_replace('/,\s*([}\]])/', '$1', $jsonStr);
        $jsonStr    = preg_replace('!/\*.*?\*/!s', '', $jsonStr);
        $jsonStr    = preg_replace('!//.*?[\r\n]!', '', $jsonStr);
        $decoded    = json_decode($jsonStr, true);
        return is_array($decoded) ? $decoded : [];
    }

    /** Returns the effective district id: manual selection first, session second. */
    public function effectiveDistrictId(): ?int
    {
        if ($this->selectedDistrict) {
            return (int) $this->selectedDistrict;
        }
        return $this->districtId;
    }

    /** When user changes manual district dropdown, re-resolve DB connection and reset search results. */
    public function updatedSelectedDistrict(): void
    {
        $this->resolveConnection();
        $this->resetSearchResults();
    }

    private function resetSearchResults(): void
    {
        $this->searchValue      = '';
        $this->results          = [];
        $this->searched         = false;
        $this->searchTime       = null;
        $this->errorMsg         = null;
        $this->expandedFamilyId = null;
        $this->familyMembers    = [];
        $this->showPreview      = false;
        $this->selectedFamilyId = null;
        $this->selectedFamilyDistrict = null;
        $this->resetErrorBag();
    }

    private function resolveSessionLocation(): void
    {
        $lgd = session('lgd_session', []);

        if (! empty($lgd['district_id'])) {
            try {
                $this->districtId = (int) Crypt::decryptString($lgd['district_id']);
            } catch (\Throwable $e) {
                Log::warning('AYApplicationSearch: failed to decrypt district_id – ' . $e->getMessage());
            }
        }

        if (! empty($lgd['block_id'])) {
            try {
                $this->blockId = (int) Crypt::decryptString($lgd['block_id']);
            } catch (\Throwable $e) {
                // non-fatal
            }
        }

        if (! empty($lgd['subdivision_id'])) {
            try {
                $this->subdivisionId = (int) Crypt::decryptString($lgd['subdivision_id']);
            } catch (\Throwable $e) {
                // non-fatal
            }
        }

        // Fallback: try from Auth user
        if (! $this->districtId) {
            $user = Auth::user();
            if ($user) {
                $this->districtId = $user->district_id ?? $user->lgd_district_code ?? null;
            }
        }
    }

    private function resolveConnection(): void
    {
        try {
            $this->conn = $this->districtId
                ? ZoneDB::getReadConnection($this->districtId)
                : ZoneDB::getReadConnection();
        } catch (\Throwable $e) {
            $this->conn = config(
                'zone_database.zones.' . config('zone_database.default_zone', 'zone1') . '.zone_read',
                'pgsql'
            );
        }
    }

    // ─────────────────────────────────────────────────────────────
    // Validation
    // ─────────────────────────────────────────────────────────────

    protected function rules(): array
    {
        $valueRules = match ($this->searchType) {
            'aadhaar_no'     => 'required|digits:12',
            'mobile_no'      => 'required|digits:10',
            'application_id' => 'required|string|min:4|max:20',
            default          => 'required|string|min:1',
        };

        return [
            'searchType'  => 'required|in:application_id,mobile_no,aadhaar_no',
            'searchValue' => $valueRules,
        ];
    }

    protected $validationAttributes = [
        'searchValue' => 'search value',
        'searchType'  => 'search type',
    ];

    // ─────────────────────────────────────────────────────────────
    // Actions
    // ─────────────────────────────────────────────────────────────

    public function search(): void
    {
        $startTime = microtime(true);

        $this->errorMsg   = null;
        $this->results    = [];
        $this->searched   = true;
        $this->showPreview = false;
        $this->selectedFamilyId = null;
        $this->expandedFamilyId = null;
        $this->familyMembers    = [];

        $this->validate();

        $effectiveDistrict = $this->effectiveDistrictId();

        if (! $effectiveDistrict) {
            $this->errorMsg = 'Please select a district before searching.';
            return;
        }

        try {
            $results = $this->fetchFamilies();
            $this->results   = $results;
            $this->searchTime = round(microtime(true) - $startTime, 4);
        } catch (\Throwable $e) {
            Log::error('AYApplicationSearch::search error – ' . $e->getMessage());
            $this->errorMsg = 'An error occurred while searching. Please try again.';
        }
    }

    public function clearSearch(): void
    {
        $this->resetSearchResults();
        if ($this->districtId) {
            $this->selectedDistrict = (string) $this->districtId;
        }
    }

    public function toggleMembers(string $familyId, int $lgdDistrictCode): void
    {
        if ($this->expandedFamilyId === $familyId) {
            $this->expandedFamilyId = null;
            $this->familyMembers    = [];
            return;
        }

        $this->expandedFamilyId = $familyId;
        $this->familyMembers    = $this->fetchMembers($familyId, $lgdDistrictCode);
    }

    public function openPreview(string $familyId): void
    {
        $this->selectedFamilyId = $familyId;
        $family = collect($this->results)->firstWhere('family_id', $familyId);
        $this->selectedFamilyDistrict = (int) ($family['lgd_district_code'] ?? $family['created_by_dist_code'] ?? $this->effectiveDistrictId());
        $this->showPreview      = true;
    }

    public function closePreview(): void
    {
        $this->showPreview      = false;
        $this->selectedFamilyId = null;
    }

    // ─────────────────────────────────────────────────────────────
    // Data fetching
    // ─────────────────────────────────────────────────────────────

    private function fetchFamilies(): array
    {
        $districtId = (int) $this->effectiveDistrictId();
        $value      = trim($this->searchValue);

        // Build base WHERE conditions
        $baseSql = "
            SELECT
                f.id                  AS family_id,
                f.app_serial,
                f.created_by_dist_code,
                f.lgd_district_code,
                f.lgd_block_mc_code,
                f.lgd_gp_ward_code,
                f.next_level_role_id,
                f.application_status,
                f.create_mode,
                f.created_at,
                CASE
                    WHEN f.app_serial IS NOT NULL
                    THEN CONCAT(LPAD(f.created_by_dist_code::text, 3, '0'), f.app_serial::text)
                    ELSE f.tmp_application_id::text
                END                   AS application_id,
                fm.member_name        AS hof_name,
                fm.mobile_no          AS contact_no,
                fm.aadhaar_no         AS hof_aadhaar
            FROM dbt_apy.families AS f
            INNER JOIN dbt_apy.family_members AS fm
                ON fm.family_id = f.id
               AND fm.is_hof = true
               AND fm.is_deleted = false
            WHERE f.is_deleted = false
              AND f.lgd_district_code = :district_id
              AND f.next_level_role_id > 10
        ";

        $params = ['district_id' => $districtId];

        // Optional location constraints from session
        if ($this->blockId) {
            $baseSql .= ' AND f.lgd_block_mc_code = :block_id';
            $params['block_id'] = $this->blockId;
        }

        if ($this->subdivisionId) {
            $baseSql .= ' AND f.created_by_local_body_code = :subdivision_id';
            $params['subdivision_id'] = $this->subdivisionId;
        }

        // Search-type specific filter
        switch ($this->searchType) {
            case 'application_id':
                // Support both full "304XXXXX" and just serial digits
                $numericVal = preg_replace('/[^0-9]/', '', $value);
                if (strlen($numericVal) > 3 && (int) substr($numericVal, 0, 3) === $districtId) {
                    $serial = (int) substr($numericVal, 3);
                    $baseSql .= ' AND f.app_serial = :app_serial';
                    $params['app_serial'] = $serial;
                } else {
                    $serial = (int) $numericVal;
                    $baseSql .= ' AND f.app_serial = :app_serial';
                    $params['app_serial'] = $serial;
                }
                break;

            case 'mobile_no':
                // Search on family_members mobile
                $baseSql .= " AND EXISTS (
                    SELECT 1 FROM dbt_apy.family_members fm2
                    WHERE fm2.family_id = f.id
                      AND fm2.lgd_district_code = :district_id2
                      AND fm2.mobile_no = :mobile_no
                      AND fm2.is_deleted = false
                )";
                $params['district_id2'] = $districtId;
                $params['mobile_no']    = $value;
                break;

            case 'aadhaar_no':
                // Search on family_members aadhaar
                $baseSql .= " AND EXISTS (
                    SELECT 1 FROM dbt_apy.family_members fm2
                    WHERE fm2.family_id = f.id
                      AND fm2.lgd_district_code = :district_id2
                      AND fm2.aadhaar_no = :aadhaar_no
                      AND fm2.is_deleted = false
                )";
                $params['district_id2'] = $districtId;
                $params['aadhaar_no']   = $value;
                break;
        }

        $baseSql .= ' ORDER BY f.created_at DESC LIMIT 50';

        $rows = DB::connection($this->conn)->select($baseSql, $params);

        return array_map(fn($r) => (array) $r, $rows);
    }

    private function fetchMembers(string $familyId, int $lgdDistrictCode): array
    {
        $rows = DB::connection($this->conn)
            ->table('dbt_apy.family_members')
            ->where('lgd_district_code', $lgdDistrictCode)
            ->where('family_id', $familyId)
            ->where('is_deleted', false)
            ->where('is_hof', false)
            ->select([
                'id',
                'member_name',
                'relation_with_head_of_family',
                'aadhaar_no',
                'mobile_no',
                'next_level_role_id',
                'application_status',
                'detail_status',
                'applying_for_annapurna_bhandar',
                'lgd_district_code',
            ])
            ->get();

        return json_decode(json_encode($rows), true);
    }

    public string $previewKey = '1';

    // ─────────────────────────────────────────────────────────────
    // Staged Edits Handlers (from AYMemberEditModal component)
    // ─────────────────────────────────────────────────────────────

    #[On('memberEditStaged')]
    public function handleMemberEditStaged(array $payload): void
    {
        if (empty($payload['id'])) {
            return;
        }

        $memberId = $payload['id'];
        $this->pendingMemberEdits[$memberId] = $payload;

        $memberName = $payload['member_name'] ?? 'Member';
        $this->updateSuccessMsg = "Changes for {$memberName} staged! Click 'Final Submit' at the bottom of the preview panel to save.";

        // Ensure preview panel stays open!
        $this->showPreview = true;
        if (! empty($payload['family_id'])) {
            $this->selectedFamilyId = $payload['family_id'];
        }
    }

    #[On('memberUpdatedDirectly')]
    public function handleMemberUpdatedDirectly(array $payload): void
    {
        $name = $payload['member_name'] ?? 'Member';
        $this->updateSuccessMsg = "Member '{$name}' has been updated directly in the database!";

        // Refresh search results & refresh preview
        $this->results = $this->fetchFamilies();
        $this->showPreview = true;
        $this->previewKey = uniqid();
    }

    public function closeEditMemberModal(): void
    {
        $this->showEditMemberModal = false;
        $this->editingMemberId = null;
        $this->editingFamilyId = null;
        $this->editingLgdDistrictCode = null;
        $this->editingMemberName = null;
        $this->editGender = 'F';
        $this->editDob = '';
        $this->editApplyingForAnnapurna = '0';
    }

    /** Stage member edit into pendingMemberEdits array (does NOT save to DB yet) */
    public function stageMemberEdit(): void
    {
        $this->validate([
            'editGender' => 'required|in:M,F,Others',
            'editDob' => 'required|date',
            'editApplyingForAnnapurna' => 'required|in:0,1',
        ], [
            'editGender.required' => 'Please select gender.',
            'editDob.required' => 'Please select date of birth.',
            'editApplyingForAnnapurna.required' => 'Please select Annapurna status.',
        ]);

        if (! $this->editingMemberId || ! $this->editingLgdDistrictCode) {
            return;
        }

        $this->pendingMemberEdits[$this->editingMemberId] = [
            'id' => $this->editingMemberId,
            'family_id' => $this->editingFamilyId,
            'lgd_district_code' => $this->editingLgdDistrictCode,
            'member_name' => $this->editingMemberName,
            'gender' => $this->editGender,
            'date_of_birth' => $this->editDob,
            'applying_for_annapurna_bhandar' => ($this->editApplyingForAnnapurna === '1'),
        ];

        $memberName = $this->editingMemberName;
        $this->closeEditMemberModal();
        $this->updateSuccessMsg = "Changes for {$memberName} staged! Click 'Final Submit' below to apply changes to the database.";
    }

    public function removePendingMemberEdit(string $memberId): void
    {
        unset($this->pendingMemberEdits[$memberId]);
    }

    public function clearPendingMemberEdits(): void
    {
        $this->pendingMemberEdits = [];
        $this->updateSuccessMsg = null;
    }

    /** Permanently update all staged member edits into database */
    public function submitFinalMemberUpdates(): void
    {
        if (empty($this->pendingMemberEdits)) {
            $this->errorMsg = 'No staged member changes to submit.';
            return;
        }

        try {
            $updatedCount = 0;
            foreach ($this->pendingMemberEdits as $memberId => $data) {
                $lgdDistrictCode = (int) $data['lgd_district_code'];
                $connWrite = ZoneDB::getWriteConnection($lgdDistrictCode);

                DB::connection($connWrite)
                    ->table('dbt_apy.family_members')
                    ->where('lgd_district_code', $lgdDistrictCode)
                    ->whereRaw('id = ?::uuid', [$memberId])
                    ->update([
                        'gender' => $data['gender'],
                        'date_of_birth' => $data['date_of_birth'],
                        'applying_for_annapurna_bhandar' => $data['applying_for_annapurna_bhandar'],
                        'updated_at' => now(),
                    ]);
                $updatedCount++;
            }

            $this->pendingMemberEdits = [];
            $this->updateSuccessMsg = "All {$updatedCount} member updates have been successfully submitted and saved to the database.";

            // Refresh search results & refresh preview component with fresh DB data
            $this->results = $this->fetchFamilies();
            $this->showPreview = true;
            $this->previewKey = uniqid();
        } catch (\Throwable $e) {
            Log::error('AYApplicationSearch::submitFinalMemberUpdates error – ' . $e->getMessage());
            $this->errorMsg = 'Failed to submit member updates: ' . $e->getMessage();
        }
    }

    // ─────────────────────────────────────────────────────────────
    // Render
    // ─────────────────────────────────────────────────────────────

    public function render()
    {
        return view('livewire.process-application.ay-application-search');
    }
}
