<?php

namespace App\Livewire\ProcessApplication;

use App\Facades\ZoneDB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithPagination;

class SubmittedApplicationsList extends Component
{
    use WithPagination;

    public $search = '';

    public $createMode = 'o';

    public $perPage = 10;

    // Location names mapping
    public $districtsMap = [];

    public $blocksMap = [];

    public $gpsMap = [];

    public $expandedFamilyId = null;

    public $familyMembers = [];

    protected $conn;

    public function toggleFamilyMembers($familyId)
    {
        if ($this->expandedFamilyId === $familyId) {
            $this->expandedFamilyId = null;
            $this->familyMembers = [];
        } else {
            $this->expandedFamilyId = $familyId;
            $this->familyMembers = json_decode(json_encode(DB::connection($this->conn)
                ->table('dbt_apy.family_members')
                ->where('family_id', $familyId)
                ->where('is_deleted', false)
                ->where('is_hof', false)
                ->select('member_name', 'relation_with_head_of_family', 'aadhaar_no', 'mobile_no')
                ->get()), true);
        }
    }

    public function boot()
    {
        $this->conn = ZoneDB::getReadConnection();
    }

    public function mount()
    {
        $this->loadLocationMaps();
        // Initialization that only runs once
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingCreateMode()
    {
        $this->resetPage();
    }

    private function getMasterDataArray($filename, $varName)
    {
        $filePath = public_path('js/master-data/'.$filename);
        if (! file_exists($filePath)) {
            $filePath = base_path('public/js/master-data/'.$filename);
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

    protected function loadLocationMaps()
    {
        try {
            // Districts
            $rawDistricts = $this->getMasterDataArray('districts.js', 'districts');
            foreach ($rawDistricts as $d) {
                $this->districtsMap[$d['id']] = strtoupper($d['text']);
            }

            // Blocks and ULBs
            $rawBlocks = $this->getMasterDataArray('blocks.js', 'blocks');
            foreach ($rawBlocks as $b) {
                $this->blocksMap[$b['id']] = strtoupper($b['text']);
            }
            $rawUlbs = $this->getMasterDataArray('ulbs.js', 'ulbs');
            foreach ($rawUlbs as $u) {
                $this->blocksMap[$u['id']] = strtoupper($u['text']);
            }

            // GPs and Wards
            $rawGps = $this->getMasterDataArray('gps.js', 'gps');
            foreach ($rawGps as $g) {
                $this->gpsMap[$g['id']] = strtoupper($g['text']);
            }
            $rawWards = $this->getMasterDataArray('ulb_wards.js', 'ulb_wards');
            foreach ($rawWards as $w) {
                $this->gpsMap[$w['id']] = strtoupper($w['text']);
            }
        } catch (\Exception $e) {
            Log::error('Error loading locations map: '.$e->getMessage());
        }
    }

    public function render()
    {
        $whereCon = '1=1 ';
        // Apply LGD Location session filter
        $selectLgd = session('lgd_session');
        if (! empty($selectLgd['district_id'])) {
            $districtId = (int) Crypt::decryptString($selectLgd['district_id']);
            $whereCon = 'and f.created_by_dist_code = '.$districtId;
            // $query->where('f.created_by_dist_code', $districtId);
        }

        if (! empty($selectLgd['block_id'])) {
            $blockId = (int) Crypt::decryptString($selectLgd['block_id']);
            $whereCon = 'and f.created_by_local_body_code = '.$blockId;
            // $query->where('f.created_by_local_body_code', $blockId);
        }

        if (! empty($selectLgd['subdivision_id'])) {
            $subdivId = (int) Crypt::decryptString($selectLgd['subdivision_id']);
            $whereCon = 'and f.created_by_local_body_code = '.$subdivId;
            // $query->where('f.created_by_local_body_code', $subdivId);
        }

        // Apply search term
        if (! empty(trim($this->search))) {
            $searchValue = trim($this->search);
            $length = strlen($searchValue);

            if (is_numeric($searchValue)) {
                $numWhere = [];
                if ($length === 10) {
                    $numWhere[] = "fm.mobile_no = '".addslashes($searchValue)."'";
                }
                if ($length === 12) {
                    $numWhere[] = "fm.aadhaar_no = '".addslashes($searchValue)."'";
                }
                $numWhere[] = "CONCAT(LPAD(f.created_by_dist_code::text, 3, '0'), f.app_serial::text) = '".addslashes($searchValue)."'";
                $numWhere[] = "f.app_serial::text = '".addslashes($searchValue)."'";
                
                $whereCon .= " and (" . implode(' OR ', $numWhere) . ")";
            } else {
                $searchTerm = strtolower($searchValue);
                $whereCon .= " and LOWER(fm.member_name) LIKE '%".addslashes($searchTerm)."%'";
            }
        }

        // Always only show data for Office (O)
        $whereCon .= " and (f.create_mode = 'O' or f.create_mode = 'o')";

        $baseSql = "SELECT f.id as family_id, 
            CASE WHEN f.app_serial IS NOT NULL THEN CONCAT(LPAD(f.created_by_dist_code::text, 3, '0'), f.app_serial::text) ELSE f.tmp_application_id::text END as application_id, 
            f.created_at, f.updated_at, f.lgd_district_code, f.lgd_block_mc_code, f.lgd_gp_ward_code, f.download_count, fm.member_name as hof_name, fm.mobile_no as contact_no, fm.aadhaar_no as hof_aadhaar 
            from dbt_apy.families as f inner join dbt_apy.family_members as fm on fm.family_id = f.id where fm.is_hof = true and fm.is_deleted = false  and f.next_level_role_id = 10 ".$whereCon;

        // Count for pagination
        $countSql = 'SELECT COUNT(1) as total FROM dbt_apy.families as f inner join dbt_apy.family_members as fm on fm.family_id = f.id where fm.is_hof = true and fm.is_deleted = false  and f.next_level_role_id = 10 '.$whereCon;
        $totalResult = DB::connection($this->conn)->select($countSql);
        $total = $totalResult[0]->total ?? 0;

        // Paginated results
        $page = method_exists($this, 'getPage') ? $this->getPage() : ($this->page ?? 1);
        $perPage = $this->perPage;
        $offset = ($page - 1) * $perPage;

        $sql = $baseSql." ORDER BY f.created_at ASC LIMIT $perPage OFFSET $offset";
        $items = DB::connection($this->conn)->select($sql);

        $submissions = new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return view('livewire.process-application.submitted-applications-list', [
            'submissions' => $submissions,
            // 'conn' => $this->conn,
        ]);
    }
    public function downloadApplication($familyId)
    {
        try {
            /* 
            $writeConn = ZoneDB::getReadConnection();
            DB::connection($writeConn)
                ->table('dbt_apy.families')
                ->where('id', $familyId)
                ->increment('download_count');
            */
            
            $family = DB::connection($this->conn)->table('dbt_apy.families')->where('id', $familyId)->first();
            if (!$family) {
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);
                return;
            }

            $members = DB::connection($this->conn)->table('dbt_apy.family_members')->where('family_id', $familyId)->where('is_deleted', false)->get();
            $hof = collect($members)->firstWhere('is_hof', true);
            $otherMembers = collect($members)->where('is_hof', false)->values()->all();

            $formData = (array) $family;

            // Address Parsing Logic
            $addressStr = $family->address ?? '';
            $houseNo = '';
            $villageTown = '';
            $postOffice = '';
            $policeStation = '';
            $pincode = '';

            if (preg_match('/PIN\s*([0-9]{6})/i', $addressStr, $matches)) {
                $pincode = $matches[1];
            }
            if (preg_match('/P\.S\.\s*([^,]+)/i', $addressStr, $matches)) {
                $policeStation = trim($matches[1]);
            }
            if (preg_match('/P\.O\.\s*([^,]+)/i', $addressStr, $matches)) {
                $postOffice = trim($matches[1]);
            }

            $beforePo = $addressStr;
            if (stripos($addressStr, 'P.O.') !== false) {
                $beforePo = substr($addressStr, 0, stripos($addressStr, 'P.O.'));
            }
            $beforePo = trim(rtrim(trim($beforePo), ','));

            if (! empty($beforePo)) {
                $commaPos = strpos($beforePo, ',');
                if ($commaPos !== false) {
                    $houseNo = trim(substr($beforePo, 0, $commaPos));
                    $villageTown = trim(substr($beforePo, $commaPos + 1));
                } else {
                    $houseNo = '';
                    $villageTown = $beforePo;
                }
            }

            $formData['police_station'] = $policeStation;
            $formData['post_office'] = $postOffice;
            $formData['village_town'] = $villageTown;
            $formData['house_no'] = $houseNo;
            $formData['pincode'] = $pincode;
            
            $formData['district_id'] = $family->lgd_district_code ?? null;
            $formData['blockurban'] = (($family->area_type ?? '') === 'URBAN') ? ($family->ulb ?? null) : ($family->lgd_block_mc_code ?? null);
            $formData['gpward'] = $family->lgd_gp_ward_code ?? null;

            if ($hof) {
                $formData['hof_name'] = $hof->member_name ?? '';
                $formData['hof_dob'] = $hof->date_of_birth ?? '';
                $formData['hof_gender'] = $hof->gender ?? '';
                $formData['hof_aadhaar'] = $hof->aadhaar_no ?? '';
                $formData['contact_no'] = $hof->mobile_no ?? '';
                $formData['category'] = $hof->social_category ?? '';
                $formData['religion'] = $hof->religion ?? '';
                $formData['hof_applying_for_ay'] = ($hof->applying_for_annapurna_bhandar ?? false) ? 'Yes' : 'No';
                $formData['hof_epic_no'] = $hof->epic_no ?? '';
                $formData['hof_assembly_constituency'] = $hof->assembly_constituency_no ?? '';
                $formData['hof_part_no'] = $hof->part_no ?? '';
                $formData['hof_literate_status'] = $hof->literate_status ?? '';
                $formData['hof_employment_nature'] = $hof->employment_nature ?? '';
                $formData['pays_tax'] = ($hof->pays_income_or_professional_tax ?? false) ? 'Yes' : 'No';
                $formData['total_annual_income'] = $family->total_annual_family_income ?? '';
                $formData['has_pan_card'] = !empty($hof->pan_no) ? 'Yes' : 'No';
                $formData['hof_pan_no'] = $hof->pan_no ?? '';
                $formData['has_pucca_rooms'] = ($hof->has_three_pucca_rooms ?? false) ? 'Yes' : 'No';
                $formData['owns_land'] = ($hof->owns_land ?? false) ? 'Yes' : 'No';
                $formData['owns_4_wheeler'] = ($hof->has_four_wheeler ?? false) ? 'Yes' : 'No';
                $formData['has_health_insurance'] = ($hof->has_health_insurance ?? false) ? 'Yes' : 'No';
                $formData['swasthya_sathi_urn'] = $hof->swasthya_sathi_urn ?? '';
                $formData['has_digital_ration_card'] = ($family->has_digital_ration_card ?? false) ? 'Yes' : 'No';
                $formData['ration_card_type'] = $family->ration_card_type ?? '';
            }

            $mappedMembers = [];
            foreach ($otherMembers as $m) {
                $mappedMembers[] = [
                    'name' => $m->member_name ?? '',
                    'relation' => $m->relation_with_head_of_family ?? '',
                    'dob' => $m->date_of_birth ?? '',
                    'gender' => $m->gender ?? '',
                    'aadhaar' => $m->aadhaar_no ?? '',
                    'contact_no' => $m->mobile_no ?? '',
                    'applying_for_ay' => ($m->applying_for_annapurna_bhandar ?? false) ? 'Yes' : 'No',
                    'category' => $m->social_category ?? '',
                    'religion' => $m->religion ?? '',
                    'epic_no' => $m->epic_no ?? '',
                    'physical_disability' => ($m->physical_disability ?? false) ? 'Yes' : 'No',
                    'physical_disability_percentage' => $m->physical_disability_percentage ?? '',
                    'physical_disability_cert_no' => $m->physical_disability_cert_no ?? '',
                    'has_digital_ration_card' => ($m->has_digital_ration_card ?? false) ? 'Yes' : 'No',
                    'ration_card_type' => $m->ration_card_type ?? '',
                    'has_health_insurance' => ($m->has_health_insurance ?? false) ? 'Yes' : 'No',
                    'swasthya_sathi_urn' => $m->swasthya_sathi_urn ?? '',
                    'member_type' => $m->member_type ?? 'adult',
                ];
            }

            // Format Application ID: created_by_dist_code followed by app_serial
            $appSerialDisplay = $family->tmp_application_id ?? 'N/A';
            if (!empty($family->app_serial)) {
                $distCodePadded = str_pad($family->created_by_dist_code ?? 0, 3, '0', STR_PAD_LEFT);
                $appSerialDisplay = $distCodePadded . $family->app_serial;
            }

            // Map IDs to Names
            $districtsList = collect($this->getMasterDataArray('districts.js', 'districts'));
            $blocksList = collect(array_merge($this->getMasterDataArray('blocks.js', 'blocks'), $this->getMasterDataArray('ulbs.js', 'ulbs')));
            $gpsList = collect(array_merge($this->getMasterDataArray('gps.js', 'gps'), $this->getMasterDataArray('ulb_wards.js', 'ulb_wards')));

            $formData['district_id'] = $districtsList->firstWhere('id', $formData['district_id'])['text'] ?? $formData['district_id'];
            $formData['blockurban'] = $blocksList->firstWhere('id', $formData['blockurban'])['text'] ?? $formData['blockurban'];
            $formData['gpward'] = $gpsList->firstWhere('id', $formData['gpward'])['text'] ?? $formData['gpward'];

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.annapurna-application-receipt', [
                'formData' => $formData,
                'members' => $mappedMembers,
                'districts' => $districtsList->toArray(),
                'blocks' => $blocksList->toArray(),
                'gps' => $gpsList->toArray(),
                'submittedAppId' => $appSerialDisplay,
                'submittedHofName' => $hof->member_name ?? 'N/A',
                'submittedDate' => \Carbon\Carbon::parse($family->created_at)->format('d-M-Y h:i A'),
            ]);

            return response()->streamDownload(function () use ($pdf) {
                echo $pdf->output();
            }, 'Application_Receipt_'.($family->tmp_application_id ?? $familyId).'.pdf');

        } catch (\Exception $e) {
            Log::error('Error generating PDF or incrementing download_count: '.$e->getMessage());
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'Failed to download PDF. Please make sure the download_count column exists.',
            ]);
        }
    }
}
