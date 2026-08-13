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
    public ?string $selectedDistrict = null;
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
    public ?string $updateSuccessMsg = null;
    /** Staged pending edits: [ member_id => [ id, family_id, lgd_district_code, member_name, gender, date_of_birth, applying_for_annapurna_bhandar ] ] */
    public array $pendingMemberEdits = [];
    public bool $showFinalConfirmModal = false;
    protected ?string $conn = null;

    public function mount(): void
    {
        $this->districts = $this->getMasterDataArray('districts.js');
        $this->resolveSessionLocation();
        if ($this->districtId && ! $this->selectedDistrict) {
            $this->selectedDistrict = (string) $this->districtId;
        }
        $this->resolveConnection();

        // Always start fresh — reset all search/preview/staging state on page load
        $this->results              = [];
        $this->searched             = false;
        $this->searchValue          = '';
        $this->searchTime           = null;
        $this->errorMsg             = null;
        $this->expandedFamilyId     = null;
        $this->familyMembers        = [];
        $this->showPreview          = false;
        $this->selectedFamilyId     = null;
        $this->selectedFamilyDistrict = null;
        $this->updateSuccessMsg     = null;
        $this->pendingMemberEdits   = [];
        $this->showFinalConfirmModal = false;

        // Show toastr success notification if redirected after a successful save
        if (session()->has('search_success')) {
            $this->dispatch('toastr', [
                'type'    => 'success',
                'message' => session()->pull('search_success'),
            ]);
        }
    }

    public function boot(): void
    {
        $this->resolveConnection();
    }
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

    /** Returns the effective district id: session has precedence to prevent dropdown tampering. */
    public function effectiveDistrictId(): ?int
    {
        if ($this->districtId) {
            return $this->districtId;
        }
        if ($this->selectedDistrict) {
            return (int) $this->selectedDistrict;
        }
        return null;
    }
    public function updatedSelectedDistrict(): void
    {
        if ($this->districtId) {
            $this->selectedDistrict = (string) $this->districtId;
        }
        $this->resolveConnection();
        $this->resetSearchResults();
    }
    public function updatedSearchType(): void
    {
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
            $effDistrict = $this->effectiveDistrictId();
            $this->conn = $effDistrict
                ? ZoneDB::getReadConnection($effDistrict)
                : ZoneDB::getReadConnection();
        } catch (\Throwable $e) {
            $this->conn = config(
                'zone_database.zones.' . config('zone_database.default_zone', 'zone1') . '.zone_read',
                'pgsql'
            );
        }
    }
    protected function rules(): array
    {
        $valueRules = match ($this->searchType) {
            'aadhaar_no'     => 'required|digits:12',
            'mobile_no'      => 'required|digits:10',
            'application_id' => [
                'required',
                'digits:12',
                function ($attribute, $value, $fail) {
                    $districtId = $this->effectiveDistrictId();
                    $prefix = (int) substr($value, 0, 3);
                    if ($prefix !== $districtId) {
                        $fail('The Application ID does not match the selected district.');
                    }
                }
            ],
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

        // Enforce session district validation if present to prevent client-side tampering
        if ($this->districtId && (int)$this->selectedDistrict !== $this->districtId) {
            $this->addError('selectedDistrict', 'You are not authorized to search records for other districts.');
            return;
        }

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

        // Notify the always-mounted ApplicationDetails child component to load the new family
        $this->dispatch(
            'loadApplicationDetails',
            familyId: $familyId,
            distCode: $this->selectedFamilyDistrict
        );

        // Pass already staged member IDs for this family if any exist!
        $familyStagedIds = [];
        foreach ($this->pendingMemberEdits as $mId => $data) {
            if ($data['family_id'] === $familyId) {
                $familyStagedIds[] = $mId;
            }
        }
        if (!empty($familyStagedIds)) {
            $this->dispatch('setStagedMemberIds', ids: $familyStagedIds);
        }

        // Hide the global loader once the preview is ready
        $this->dispatch('hideLoader');
    }

    public function closePreview(): void
    {
        $this->showPreview      = false;
        $this->selectedFamilyId = null;
    }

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
                    THEN LPAD(f.created_by_dist_code::text, 3, '0') || f.app_serial::text
                    ELSE f.tmp_application_id::text
                END                   AS application_id,
                fm.member_name        AS hof_name,
                fm.mobile_no          AS contact_no,
                fm.aadhaar_no         AS hof_aadhaar,
                fm.epic_no            AS hof_epic,
                fm.gender             AS hof_gender,
                fm.applying_for_annapurna_bhandar AS hof_applying_for_annapurna
            FROM dbt_apy.families AS f
            INNER JOIN dbt_apy.family_members AS fm
                ON fm.family_id = f.id
               AND fm.is_hof = true
               AND fm.is_deleted = false
               AND fm.next_level_role_id > 10
            WHERE f.is_deleted = false
              AND f.lgd_district_code = :district_id
              AND f.next_level_role_id > 10
        ";

        $params = ['district_id' => $districtId];
        if ($this->blockId) {
            $baseSql .= ' AND f.lgd_block_mc_code = :block_id';
            $params['block_id'] = $this->blockId;
        }
        if ($this->subdivisionId) {
            $baseSql .= ' AND f.created_by_local_body_code = :subdivision_id';
            $params['subdivision_id'] = $this->subdivisionId;
        }
        switch ($this->searchType) {
            case 'application_id':
                $numericVal = preg_replace('/[^0-9]/', '', $value);
                if (strlen($numericVal) > 3 && (int) substr($numericVal, 0, 3) === $districtId) {
                    $serial = (int) substr($numericVal, 3);
                } else {
                    $serial = -1;
                }
                $baseSql .= ' AND f.app_serial = :app_serial';
                $params['app_serial'] = $serial;
                break;

            case 'mobile_no':
                $baseSql .= " AND EXISTS (
                    SELECT 1 FROM dbt_apy.family_members fm2
                    WHERE fm2.family_id = f.id
                      AND fm2.lgd_district_code = :district_id2
                      AND fm2.mobile_no = :mobile_no
                      AND fm2.is_deleted = false
                      AND fm2.next_level_role_id > 10
                )";
                $params['district_id2'] = $districtId;
                $params['mobile_no']    = $value;
                break;

            case 'aadhaar_no':
                $baseSql .= " AND EXISTS (
                    SELECT 1 FROM dbt_apy.family_members fm2
                    WHERE fm2.family_id = f.id
                      AND fm2.lgd_district_code = :district_id2
                      AND fm2.aadhaar_no = :aadhaar_no
                      AND fm2.is_deleted = false
                      AND fm2.next_level_role_id > 10
                )";
                $params['district_id2'] = $districtId;
                $params['aadhaar_no']   = $value;
                break;
        }
        $baseSql .= ' ORDER BY f.created_at DESC';

        // $rawSql = $baseSql;
        // uksort($params, fn($a, $b) => strlen($b) - strlen($a));
        // foreach ($params as $key => $val) {
        //     $formattedVal = is_numeric($val) ? $val : "'" . addslashes((string)$val) . "'";
        //     $rawSql = str_replace(':' . $key, $formattedVal, $rawSql);
        // }
        // dd($rawSql);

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
                'epic_no',
                'gender',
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

    #[On('memberEditStaged')]
    public function handleMemberEditStaged(
        string $id,
        string $family_id,
        int $lgd_district_code,
        string $member_name,
        string $gender,
        string $date_of_birth,
        bool $applying_for_annapurna_bhandar,
        string $remarks = '',
        ?int $next_level_role_id = null
    ): void {
        $payload = [
            'id'                           => $id,
            'family_id'                    => $family_id,
            'lgd_district_code'            => $lgd_district_code,
            'member_name'                  => $member_name,
            'gender'                       => $gender,
            'date_of_birth'                => $date_of_birth,
            'applying_for_annapurna_bhandar' => $applying_for_annapurna_bhandar,
            'remarks'                      => $remarks,
            'next_level_role_id'           => $next_level_role_id,
        ];

        $this->pendingMemberEdits[$id] = $payload;
        $this->updateSuccessMsg = null; // Do not show persistent green banner on staging

        // Notify child application-details component
        $this->dispatch('memberEditStagedToChild', id: $id);

        // Dispatch temporary auto-dismissing toastr notification instead
        $this->dispatch('toastr', [
            'type' => 'info',
            'message' => "Changes for {$member_name} staged as draft."
        ]);

        // Ensure preview panel stays open!
        $this->showPreview = true;
        $this->selectedFamilyId = $family_id;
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

    public function removePendingMemberEdit(string $memberId): void
    {
        unset($this->pendingMemberEdits[$memberId]);
        $this->dispatch('memberEditRemoved', id: $memberId);
    }

    public function clearPendingMemberEdits(): void
    {
        $this->pendingMemberEdits = [];
        $this->updateSuccessMsg = null;
        $this->dispatch('pendingEditsCleared');
    }

    #[On('closeFinalConfirmModal')]
    public function closeFinalConfirmModal(): void
    {
        $this->showFinalConfirmModal = false;
    }

    public function dismissUpdateSuccessMsg(): void
    {
        $this->updateSuccessMsg = null;
    }

    #[On('openFinalConfirmModal')]
    public function openFinalConfirmModal(): void
    {
        if (empty($this->pendingMemberEdits)) {
            $this->errorMsg = 'No staged member changes to submit.';
            return;
        }
        $this->showFinalConfirmModal = true;
    }
    /** Permanently update all staged member edits into database */
    #[On('submitFinalMemberUpdates')]
    public function submitFinalMemberUpdates(): void
    {
        if (empty($this->pendingMemberEdits)) {
            $this->errorMsg = 'No staged member changes to submit.';
            $this->showFinalConfirmModal = false;
            return;
        }

        /*
        // Collect all changes to print/dd at once for multiple members
        $debugData = [];
        foreach ($this->pendingMemberEdits as $memberId => $data) {
            $lgdDistrictCode = (int) $data['lgd_district_code'];
            $connReadName = ZoneDB::getReadConnection($lgdDistrictCode);
            $member = DB::connection($connReadName)->table('dbt_apy.family_members')
                ->where('id', $memberId)
                ->where('lgd_district_code', $lgdDistrictCode)
                ->first();

            if ($member) {
                $dbDob = $member->date_of_birth ? date('Y-m-d', strtotime($member->date_of_birth)) : null;
                $newDob = $data['date_of_birth'] ? date('Y-m-d', strtotime($data['date_of_birth'])) : null;
                $dbAy = filter_var($member->applying_for_annapurna_bhandar, FILTER_VALIDATE_BOOLEAN);
                $newAy = filter_var($data['applying_for_annapurna_bhandar'], FILTER_VALIDATE_BOOLEAN);

                $genderChanged = ($member->gender !== $data['gender']);
                $dobChanged = ($dbDob !== $newDob);
                $ayChanged = ($dbAy !== $newAy);

                if ($genderChanged || $dobChanged || $ayChanged) {
                    $debugData[] = [
                        'member_id' => $memberId,
                        'member_name' => $member->member_name ?? 'Unknown',
                        'old' => [
                            'gender' => $member->gender,
                            'date_of_birth' => $member->date_of_birth,
                            'applying_for_annapurna_bhandar' => $member->applying_for_annapurna_bhandar,
                        ],
                        'new' => [
                            'gender' => $data['gender'],
                            'date_of_birth' => $data['date_of_birth'],
                            'applying_for_annapurna_bhandar' => $data['applying_for_annapurna_bhandar'],
                        ],
                        'remarks' => $data['remarks'] ?? null,
                    ];
                }
            }
        }
        dd($debugData);
        */

        try {
            $updatedCount = 0;
            // Group edits by database write connection
            $editsByConnection = [];
            foreach ($this->pendingMemberEdits as $memberId => $data) {
                $lgdDistrictCode = (int) $data['lgd_district_code'];
                $connWrite = ZoneDB::getWriteConnection($lgdDistrictCode);
                $editsByConnection[$connWrite][] = [
                    'member_id' => $memberId,
                    'lgd_district_code' => $lgdDistrictCode,
                    'data' => $data
                ];
            }
            // Execute updates in a database transaction per connection
            foreach ($editsByConnection as $connWriteName => $edits) {
                // Cache repeatedly used inputs and connection instances
                $now = now();
                $userId = Auth::id();
                $ipAddress = request()->ip();

                if (empty($edits)) {
                    continue;
                }

                $firstEdit = $edits[0];
                $lgdDistrictCode = $firstEdit['lgd_district_code'];
                $connReadName = ZoneDB::getReadConnection($lgdDistrictCode);
                $connRead = DB::connection($connReadName);
                $connWrite = DB::connection($connWriteName);
                $connWrite->beginTransaction();
                try {
                    $memberIds = array_column($edits, 'member_id');

                    // Bulk fetch member records from the READ connection (no lockForUpdate since read replica)
                    $members = $connRead->table('dbt_apy.family_members')
                        ->whereIn('id', $memberIds)
                        ->select([
                            'id',
                            'gender',
                            'date_of_birth',
                            'applying_for_annapurna_bhandar',
                            'family_serial',
                            'family_id',
                            'lgd_district_code',
                            'created_by_dist_code',
                            'created_by_local_body_code',
                            'create_mode'
                        ])
                        ->get()
                        ->keyBy('id');

                    // Bulk fetch app_serial and tmp_application_id for all relevant families from the READ connection
                    $familyIds = $members->pluck('family_id')->filter()->unique()->toArray();
                    $families = [];
                    if (!empty($familyIds)) {
                        $families = $connRead->table('dbt_apy.families')
                            ->whereIn('id', $familyIds)
                            ->select(['id', 'app_serial', 'tmp_application_id'])
                            ->get()
                            ->keyBy('id');
                    }
                    $auditLogs = [];
                    foreach ($edits as $edit) {
                        $memberId = $edit['member_id'];
                        $lgdDistrictCode = $edit['lgd_district_code'];
                        $data = $edit['data'];

                        // Sanity validation check for staging data
                        if (!isset($data['gender']) || $data['gender'] === '' || empty($data['date_of_birth'])) {
                            Log::warning("AYApplicationSearch::submitFinalMemberUpdates - Invalid staging data format for member {$memberId}.", $data);
                            continue;
                        }

                        if (!isset($members[$memberId])) {
                            Log::warning("AYApplicationSearch::submitFinalMemberUpdates - Member {$memberId} not found in database.");
                            continue;
                        }

                        $member = $members[$memberId];

                        // Normalize date formats to avoid false positives (e.g. YYYY-MM-DD vs timestamp)
                        $dbDob = $member->date_of_birth ? date('Y-m-d', strtotime($member->date_of_birth)) : null;
                        $newDob = $data['date_of_birth'] ? date('Y-m-d', strtotime($data['date_of_birth'])) : null;

                        // Normalize boolean values safely handling 't'/'f' string Hydration quirk
                        $dbAy = filter_var($member->applying_for_annapurna_bhandar, FILTER_VALIDATE_BOOLEAN);
                        $newAy = filter_var($data['applying_for_annapurna_bhandar'], FILTER_VALIDATE_BOOLEAN);

                        // Enforce eligibility rule on backend update to prevent UI inspect element bypass
                        $g = strtoupper(trim($data['gender']));
                        $isFemale = ($g === 'F' || $g === 'FEMALE');
                        $age = 0;
                        if (!empty($newDob)) {
                            $birth = new \DateTime($newDob);
                            $today = new \DateTime();
                            $age = $today->diff($birth)->y;
                        }
                        $isEligible = ($isFemale && $age >= 25 && $age <= 60);
                        if (!$isEligible && $newAy) {
                            $data['applying_for_annapurna_bhandar'] = '0';
                            $newAy = false;
                        }
                        $genderChanged = ($member->gender !== $data['gender']);
                        $dobChanged = ($dbDob !== $newDob);
                        $ayChanged = ($dbAy !== $newAy);

                        $isChanged = $genderChanged || $dobChanged || $ayChanged;

                        if (!$isChanged) {
                            continue;
                        }

                        // Update family member details on the WRITE connection
                        $affected = $connWrite->table('dbt_apy.family_members')
                            ->where('lgd_district_code', $lgdDistrictCode)
                            ->where('id', $memberId)
                            ->update([
                                'gender' => $data['gender'],
                                'date_of_birth' => $data['date_of_birth'],
                                'applying_for_annapurna_bhandar' => $data['applying_for_annapurna_bhandar'],
                                'updated_at' => $now,
                                'updated_by' => $userId,
                            ]);

                        if ($affected > 0) {
                            $updatedCount++;

                            $family = $families->get($member->family_id);
                            $appSerial = $family->app_serial ?? null;
                            $tmpApplicationId = $family->tmp_application_id ?? null;

                            // Log diff only (changed fields) for cleaner audit trail
                            $old_data = [];
                            $new_data = [];
                            if ($genderChanged) {
                                $old_data['gender'] = $member->gender;
                                $new_data['gender'] = $data['gender'];
                            }
                            if ($dobChanged) {
                                $old_data['date_of_birth'] = $member->date_of_birth;
                                $new_data['date_of_birth'] = $data['date_of_birth'];
                            }
                            if ($ayChanged) {
                                $old_data['applying_for_annapurna_bhandar'] = $member->applying_for_annapurna_bhandar;
                                $new_data['applying_for_annapurna_bhandar'] = $data['applying_for_annapurna_bhandar'];
                            }

                            // Collect audit trail record
                            $auditLogs[] = [
                                'tmp_application_id' => $tmpApplicationId,
                                'lgd_district_code' => $member->lgd_district_code ?? null,
                                'created_by_dist_code' => $member->created_by_dist_code ?? null,
                                'created_by_local_body_code' => $member->created_by_local_body_code ?? null,
                                'create_mode' => $member->create_mode ?? null,
                                'op_type' => 'MEMBER_EDITED',
                                'user_id' => $userId,
                                'new_data' => json_encode($new_data, JSON_THROW_ON_ERROR), // json_encode is required as Query Builder insert does not cast arrays automatically
                                'old_data' => json_encode($old_data, JSON_THROW_ON_ERROR),
                                'remarks' => $data['remarks'] ?? 'Member details edited in Search Edit Non Applied Flow',
                                'ip_address' => $ipAddress,
                                'app_serial' => $appSerial,
                                'family_serial' => $member->family_serial ?? null,
                                'family_id' => $member->family_id,
                                'member_id' => $member->id,
                                'created_at' => $now,
                                'created_by' => $userId,
                            ];
                        }
                    }

                    // Perform batch chunk insertion of audit logs for memory safety on the WRITE connection
                    if (!empty($auditLogs)) {
                        foreach (array_chunk($auditLogs, 500) as $chunk) {
                            $connWrite->table('dbt_apy.accept_reject_info')->insert($chunk);
                        }
                    }

                    $connWrite->commit();
                } catch (\Throwable $e) {
                    $connWrite->rollBack();
                    throw $e;
                }
            }

            // Generate tab location guidance based on next_level_role_id of updated members
            $hasAllTab = false;
            $hasAcceptTab = false;
            foreach ($this->pendingMemberEdits as $memberId => $data) {
                $roleId = isset($data['next_level_role_id']) ? (int)$data['next_level_role_id'] : 0;
                if (in_array($roleId, [13, 15])) {
                    $hasAllTab = true;
                } elseif ($roleId === 18) {
                    $hasAcceptTab = true;
                }
            }

            $tabInfo = '';
            if ($hasAllTab && $hasAcceptTab) {
                $tabInfo = " (Updated member(s) will be found in 'All' and 'Accept' tabs.)";
            } elseif ($hasAllTab) {
                $tabInfo = " (Updated member(s) will be found in 'All' tab.)";
            } elseif ($hasAcceptTab) {
                $tabInfo = " (Updated member(s) will be found in 'Accept' tab.)";
            }

            // Clear staging state
            $this->pendingMemberEdits    = [];
            $this->showFinalConfirmModal = false;
            $this->dispatch('pendingEditsCleared');

            // Redirect to the same page to avoid complex DOM morphing conflicts.
            // Flash session so the success toastr fires on reload.
            session()->flash('search_success', "{$updatedCount} member update(s) successfully saved to the database." . $tabInfo);
            $this->redirect(route('edit-non-applied-annapurna-application'), navigate: false);
        } catch (\Throwable $e) {
            Log::error('AYApplicationSearch::submitFinalMemberUpdates failed', [
                'exception' => $e,
                'message' => $e->getMessage()
            ]);
            $this->showFinalConfirmModal = false;

            // Dispatch toastr error event directly to browser
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'Failed to save member updates: ' . $e->getMessage()
            ]);
        }
    }

    public function formatGender(?string $gender): string
    {
        return match (strtoupper(trim((string) $gender))) {
            'F', 'FEMALE' => 'Female',
            'M', 'MALE'   => 'Male',
            'OTHERS', 'O' => 'Others',
            default       => $gender ?: '—',
        };
    }

    public function getStatusLabel(int $roleId): string
    {
        return match (true) {
            $roleId === 30  => 'Approved',
            $roleId === 20  => 'Verified',
            $roleId === 18  => 'Accepted',
            $roleId < 0     => 'Rejected',
            $roleId  <= 9 && $roleId >=4    => 'Reverted',
            $roleId === 15  => 'Enquiry Recomended for Accept',
            $roleId === 13  => 'Enquiry Recomended for Reject',
            $roleId === 17 || $roleId === 26 || $roleId === 25  => 'Pending for Further Verification',
            $roleId === 27  => 'Recomemned for Rejection',
            default          => 'In Process',
        };
    }

    public function getStatusColor(int $roleId): string
    {
        return match (true) {
            $roleId === 30 => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800',
            $roleId === 20 => 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-800',
            $roleId === 18 => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800',
            $roleId < 0    => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800',
            $roleId <= 9 && $roleId >= 4  => 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800',
            $roleId === 15 => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800',
            $roleId === 13 => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800',
            $roleId === 17 || $roleId === 26 || $roleId === 25 => 'bg-gray-100 text-gray-600 border-gray-200 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700',
            $roleId === 27 => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800',
            default         => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800',
        };
    }

    public function render()
    {
        return view('livewire.process-application.ay-application-search');
    }
}
