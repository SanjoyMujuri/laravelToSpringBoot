<?php

namespace App\Livewire\JksPaeMarking;

use Livewire\Component;
use App\Facades\ZoneDB;
use App\Helpers\WorkFlowPermissionHelper;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class JksPaeMarking extends Component
{
    // Search fields
    public string $search_type = 'aadhaar_no';
    public string $search_value = '';
    public $selected_district = '';
    public bool $is_district_disabled = false;
    public $districts = [];
    public $session_block_id = null;
    public $session_subdivision_id = null;
    public bool $canPrioritize = false;

    // Search results
    public ?array $searchResults = null;

    // Location maps
    public array $districtsMap = [];
    public array $blocksMap = [];
    public array $gpsMap = [];

    // Modal state
    public bool $showModal = false;
    public $selectedFamilyId = null;
    public $selectedFamilyAppId = null;
    public $selectedFamilyHof = null;
    public string $markingType = 'jks'; // 'jks' or 'pae'
    public string $jks_id = '';
    public string $jks_date = '';

    protected $validationAttributes = [
        'selected_district' => 'district',
        'search_value' => 'search value',
        'search_type' => 'search type',
        'jks_id' => 'JKS ID',
        'jks_date' => 'JKS Date',
    ];

    public function mount()
    {
        $this->canPrioritize = WorkFlowPermissionHelper::canAnnapurnaYojanaPrioritizeApplication();
        $rawDistricts = $this->getMasterDataArray('districts.js', 'districts');
        $this->districts = array_map(function ($d) {
            return [
                'lgd_code' => $d['id'],
                'name' => $d['text'],
            ];
        }, $rawDistricts);

        $select_lgd = session('lgd_session');
        if (! empty($select_lgd['district_id'])) {
            $this->selected_district = (int) Crypt::decryptString($select_lgd['district_id']);
            $this->is_district_disabled = true;
        } else {
            $this->selected_district = '';
            $this->is_district_disabled = false;
        }

        if (! empty($select_lgd['block_id'])) {
            $this->session_block_id = (int) Crypt::decryptString($select_lgd['block_id']);
        }

        if (! empty($select_lgd['subdivision_id'])) {
            $this->session_subdivision_id = (int) Crypt::decryptString($select_lgd['subdivision_id']);
        }

        $this->loadLocationMaps();
    }

    public function updatedSearchType(): void
    {
        $this->search_value = '';
        $this->searchResults = null;
        $this->resetErrorBag();
    }

    public function updatedSelectedDistrict(): void
    {
        $select_lgd = session('lgd_session');
        if (! empty($select_lgd['district_id'])) {
            $this->selected_district = (int) Crypt::decryptString($select_lgd['district_id']);
        }
        $this->search_value = '';
        $this->searchResults = null;
        $this->resetErrorBag();
    }

    public function track(): void
    {
        $this->resetErrorBag();
        $this->searchResults = null;

        $type = $this->search_type;
        $value = trim($this->search_value);
        $district = $this->selected_district;

        $select_lgd = session('lgd_session');
        if (! empty($select_lgd['district_id'])) {
            $sessionDistId = (int) Crypt::decryptString($select_lgd['district_id']);
            if ((int) $district !== $sessionDistId) {
                $msg = 'You are not authorized to search records for other districts.';
                $this->addError('selected_district', $msg);
                $this->dispatch('toastr', [
                    'type' => 'error',
                    'message' => $msg,
                ]);
                return;
            }
        }

        if (empty($district)) {
            $msg = 'Please select a district.';
            $this->addError('selected_district', $msg);
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => $msg,
            ]);
            return;
        }
        if (empty($value)) {
            $msg = 'Please enter a search value.';
            $this->addError('search_value', $msg);
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => $msg,
            ]);
            return;
        }
        if (! $this->validateInput($type, $value)) {
            return;
        }

        try {
            $results = $this->queryDatabase($type, $value);
            $this->searchResults = $results;
        } catch (\Exception $dbException) {
            Log::error('Database tracking failed in JksPaeMarking: ' . $dbException->getMessage());
            $msg = 'An error occurred while tracking.';
            $this->addError('search_value', $msg);
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => $msg,
            ]);
            $this->searchResults = [];
        }
    }

    protected function validateInput(string $type, string $value): bool
    {
        if ($type === 'aadhaar_no') {
            if (! is_numeric($value) || strlen($value) !== 12) {
                $msg = 'Aadhaar Number must be a 12-digit number.';
                $this->addError('search_value', $msg);
                $this->dispatch('toastr', [
                    'type' => 'error',
                    'message' => $msg,
                ]);
                return false;
            }
        } elseif ($type === 'mobile_no') {
            if (! is_numeric($value) || strlen($value) !== 10) {
                $msg = 'Mobile Number must be a 10-digit number.';
                $this->addError('search_value', $msg);
                $this->dispatch('toastr', [
                    'type' => 'error',
                    'message' => $msg,
                ]);
                return false;
            }
        } elseif ($type === 'application_id') {
            if (! is_numeric($value) || strlen($value) !== 12) {
                $msg = 'Application ID must be a 12-digit number.';
                $this->addError('search_value', $msg);
                $this->dispatch('toastr', [
                    'type' => 'error',
                    'message' => $msg,
                ]);
                return false;
            }

            $districtId = (int) $this->selected_district;
            $prefix = (int) substr($value, 0, 3);
            if ($prefix !== $districtId) {
                $msg = 'The Application ID does not match the selected district.';
                $this->addError('search_value', $msg);
                $this->dispatch('toastr', [
                    'type' => 'error',
                    'message' => $msg,
                ]);
                return false;
            }
        }

        return true;
    }

    protected function queryDatabase(string $type, string $value): array
    {
        $connection = ZoneDB::getReadConnection((int) $this->selected_district);

        $query = DB::connection($connection)
            ->table('dbt_apy.families as f')
            ->join('dbt_apy.family_members as fm', function ($join) {
                $join->on('fm.family_id', '=', 'f.id')
                    ->on('fm.lgd_district_code', '=', 'f.lgd_district_code')
                    ->on('fm.lgd_block_mc_code', '=', 'f.lgd_block_mc_code')
                    ->on('fm.lgd_gp_ward_code', '=', 'f.lgd_gp_ward_code');
            })
            ->select([
                'f.id as family_id',
                'f.create_mode',
                'f.tmp_application_id',
                'f.app_serial',
                'f.created_by_dist_code',
                'f.created_at',
                'f.updated_at',
                'f.lgd_district_code',
                'f.lgd_block_mc_code',
                'f.lgd_gp_ward_code',
                'f.jks_id',
                'f.jks_date',
                'fm.member_name as hof_name',
                'fm.mobile_no as contact_no',
                'fm.aadhaar_no as hof_aadhaar',
                DB::raw("CONCAT(LPAD(f.created_by_dist_code::text, 3, '0'), f.app_serial::text) as application_id")
            ])
            ->where('fm.is_hof', true)
            ->where('fm.is_deleted', false)
            ->where('f.is_deleted', false)
            ->where('fm.next_level_role_id', '>=', 10);

        // Apply LGD Session Constraints first to optimize query execution
        $query->where('f.lgd_district_code', (int) $this->selected_district);
        if ($this->session_block_id) {
            $query->where('f.lgd_block_mc_code', (int) $this->session_block_id);
            $query->where('f.created_by_local_body_code', (int) $this->session_block_id);
        }
        if ($this->session_subdivision_id) {
            $query->where('f.created_by_local_body_code', (int) $this->session_subdivision_id);
        }

        // Apply Search Value Filter
        if ($type === 'application_id') {
            if (strlen($value) === 12) {
                $value = substr($value, 3);
            }
            if (!is_numeric($value) || (float)$value > 2147483647) {
                return [];
            }
            $query->where('f.app_serial', (int) $value);
        } elseif ($type === 'aadhaar_no') {
            $query->where('fm.aadhaar_no', $value);
        } elseif ($type === 'mobile_no') {
            $query->where('fm.mobile_no', $value);
        }

        $result = $query->first();

        return $result ? [$result] : [];
    }

    public function openMarkModal($familyId, $applicationId, $hofName, $jksId = '', $jksDate = '')
    {
        $this->selectedFamilyId = $familyId;
        $this->selectedFamilyAppId = $applicationId;
        $this->selectedFamilyHof = $hofName;

        $this->jks_id = $jksId ?? '';
        $this->jks_date = !empty($jksDate) ? \Carbon\Carbon::parse($jksDate)->format('Y-m-d') : '';

        if ($this->jks_id === '0000000000000') {
            $this->markingType = 'pae';
        } elseif ($this->jks_id === '9999999999999') {
            $this->markingType = 'prioritize';
        } else {
            $this->markingType = 'jks';
        }

        $this->showModal = true;
    }

    public function submitMarking()
    {
        $rules = [
            'markingType' => 'required|in:jks,pae,prioritize',
        ];

        if ($this->markingType === 'jks') {
            $rules['jks_id'] = 'required|string|max:100';
            $rules['jks_date'] = 'required|date';
        }

        $this->validate($rules, [
            'jks_id.required' => 'Please enter JKS ID.',
            'jks_date.required' => 'Please select JKS Date.',
        ]);

        if ($this->markingType === 'pae') {
            $finalJksId = '0000000000000';
            $finalJksDate = now()->format('Y-m-d');
        } elseif ($this->markingType === 'prioritize' && $this->canPrioritize) {
            $finalJksId = '9999999999999';
            $finalJksDate = now()->format('Y-m-d');
        } else {
            $finalJksId = trim($this->jks_id);
            $finalJksDate = $this->jks_date;
        }

        try {
            $connectionWrite = ZoneDB::getWriteConnection((int) $this->selected_district);
            $updateQuery = DB::connection($connectionWrite)->table('dbt_apy.families')
                ->where('lgd_district_code', (int) $this->selected_district)
                ->where('id', $this->selectedFamilyId);
            if ($this->session_block_id) {
                $updateQuery->where('lgd_block_mc_code', (int) $this->session_block_id);
                // $updateQuery->where('created_by_local_body_code', (int) $this->session_block_id);
            }
            if ($this->session_subdivision_id) {
                $updateQuery->where('created_by_local_body_code', (int) $this->session_subdivision_id);
            }
            $updateQuery->update([
                'jks_id' => $finalJksId,
                'jks_date' => $finalJksDate,
                'updated_at' => now(),
            ]);

            // Also update family_members table with the same session constraints
            $memberUpdateQuery = DB::connection($connectionWrite)->table('dbt_apy.family_members')
                ->where('lgd_district_code', (int) $this->selected_district)
                ->where('family_id', $this->selectedFamilyId);
            if ($this->session_block_id) {
                $memberUpdateQuery->where('lgd_block_mc_code', (int) $this->session_block_id);
                // $memberUpdateQuery->where('created_by_local_body_code', (int) $this->session_block_id);
            }
            if ($this->session_subdivision_id) {
                $memberUpdateQuery->where('created_by_local_body_code', (int) $this->session_subdivision_id);
            }
            $memberUpdateQuery->update([
                'jks_id' => $finalJksId,
                'jks_date' => $finalJksDate,
                'updated_at' => now(),
            ]);

            $this->dispatch('toastr', [
                'type' => 'success',
                'message' => 'Application marked successfully!',
            ]);
            $this->showModal = false;
            $this->track();
        } catch (\Exception $e) {
            Log::error('JksPaeMarking submit error: ' . $e->getMessage());
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'Failed to save marking details.',
            ]);
        }
    }

    public function resetSearch(): void
    {
        $this->search_type = 'aadhaar_no';
        $this->search_value = '';
        $this->searchResults = null;
        $this->resetErrorBag();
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

    protected function loadLocationMaps()
    {
        try {
            $rawDistricts = $this->getMasterDataArray('districts.js', 'districts');
            foreach ($rawDistricts as $d) {
                $this->districtsMap[$d['id']] = strtoupper($d['text']);
            }

            $rawBlocks = $this->getMasterDataArray('blocks.js', 'blocks');
            foreach ($rawBlocks as $b) {
                $this->blocksMap[$b['id']] = strtoupper($b['text']);
            }
            $rawUlbs = $this->getMasterDataArray('ulbs.js', 'ulbs');
            foreach ($rawUlbs as $u) {
                $this->blocksMap[$u['id']] = strtoupper($u['text']);
            }

            $rawGps = $this->getMasterDataArray('gps.js', 'gps');
            foreach ($rawGps as $g) {
                $this->gpsMap[$g['id']] = strtoupper($g['text']);
            }
            $rawWards = $this->getMasterDataArray('ulb_wards.js', 'ulb_wards');
            foreach ($rawWards as $w) {
                $this->gpsMap[$w['id']] = strtoupper($w['text']);
            }
        } catch (\Exception $e) {
            Log::error('Error loading locations map: ' . $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.jks-pae-marking.jks-pae-marking');
    }
}
