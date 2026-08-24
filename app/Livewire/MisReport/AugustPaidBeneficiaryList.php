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

class AugustPaidBeneficiaryList extends Component
{
    use WithPagination;

    public $perPage = 10;

    // Filters from session
    public $district_id;
    public $block_mc_code;

    // Filters from LGD filter component
    public $filterGpWard = null;

    public $districtsMap = [];
    public $blocksMap = [];
    public $gpsMap = [];
    public $showReport = false;
    public $reportGeneratedAt = null;
    public string $connRead = 'psql_conRead';

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public function mount()
    {
        $this->loadLocationMaps();
        $this->applySessionLgd();
    }

    private function applySessionLgd(): void
    {
        $select_lgd = session('lgd_session');
        if (!empty($select_lgd['district_id'])) {
            $this->district_id = (int) Crypt::decryptString($select_lgd['district_id']);
        }
        if (!empty($select_lgd['block_id'])) {
            $this->block_mc_code = (int) Crypt::decryptString($select_lgd['block_id']);
        } elseif (!empty($select_lgd['subdivision_id'])) {
            $this->block_mc_code = (int) Crypt::decryptString($select_lgd['subdivision_id']);
        }
    }

    #[On('filtersApplied')]
    public function handleFiltersApplied(array $filters): void
    {
        $this->applySessionLgd();
        $districtId = !empty($filters['district_id']) ? $filters['district_id'] : $this->district_id;
        $blockMcCode = !empty($filters['blockurban']) ? $filters['blockurban'] : $this->block_mc_code;
        $gpWard = !empty($filters['gp_ward']) ? $filters['gp_ward'] : null;
        $isReset = !empty($filters['is_reset']);

        if ($isReset) {
            $this->showReport = false;
            $this->filterGpWard = null;
            $this->resetPage();
            $this->dispatch('hideLoader');
            return;
        }

        if (empty($districtId)) {
            $this->dispatch('toastr', ['type' => 'warning', 'message' => 'Please select District.']);
            $this->dispatch('hideLoader');
            return;
        }
        if (empty($blockMcCode)) {
            $this->dispatch('toastr', ['type' => 'warning', 'message' => 'Please select Block/Municipality.']);
            $this->dispatch('hideLoader');
            return;
        }
        if (empty($gpWard)) {
            $this->dispatch('toastr', ['type' => 'warning', 'message' => 'Please select Gram Panchayat/Ward.']);
            $this->dispatch('hideLoader');
            return;
        }

        $this->filterGpWard = (int) $gpWard;
        $this->district_id = (int) $districtId;
        $this->block_mc_code = (int) $blockMcCode;
        $this->showReport = true;
        $this->reportGeneratedAt = now()->format('l jS F Y h:i:s A');
        $this->resetPage();
        $this->dispatch('hideLoader');
    }

    private function getMasterDataArray($filename, $varName)
    {
        $filePath = public_path('js/master-data/' . $filename);
        if (!file_exists($filePath)) {
            $filePath = base_path('public/js/master-data/' . $filename);
            if (!file_exists($filePath)) {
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

    private function getBaseQuery()
    {
        $query = DB::connection($this->connRead)
            ->table('cross_check.apy_data_prep_07082026_1526')
            ->where('lgd_district_code', $this->district_id)
            ->where('lgd_block_mc_code', $this->block_mc_code)
            ->where('is_sent', true);

        if (!empty($this->filterGpWard)) {
            $query->where('lgd_gp_ward_code', $this->filterGpWard);
        }

        return $query;
    }

    public function exportExcel()
    {
        if (empty($this->district_id) || empty($this->block_mc_code)) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'LGD scope is not fully defined.']);
            return;
        }

        try {
            $query = $this->getBaseQuery();
            $results = $query->select([
                'member_name',
                'aadhaar_no',
                'mobile_no',
                'epic_no',
                'address',
                'app_serial',
                'lgd_district_code',
                'lgd_block_mc_code',
                'lgd_gp_ward_code',
                'date_of_birth',
                'payment_response',
                'payment_remarks'
            ])->orderBy('member_name', 'asc')->get();

            if ($results->isEmpty()) {
                $this->dispatch('toastr', ['type' => 'info', 'message' => 'No beneficiary records found to export.']);
                return;
            }

            $paymentStatuses = config('constants.payment_status_descriptions') ?? [];
            $exportData = collect();

            foreach ($results as $index => $row) {
                $dob = $row->date_of_birth ? date('d-M-Y', strtotime($row->date_of_birth)) : 'N/A';
                $maskedAadhaar = $row->aadhaar_no ? \App\Helpers\PdfReceiptHelper::maskAadhaar($row->aadhaar_no) : 'N/A';
                $maskedMobile = $row->mobile_no ? substr(trim($row->mobile_no), 0, 2) . 'XXXXXX' . substr(trim($row->mobile_no), -2) : 'N/A';
                $statusDesc = $paymentStatuses[(string)$row->payment_response] ?? $row->payment_response ?? 'N/A';
                $remarksDesc = $paymentStatuses[(string)$row->payment_response] ?? $row->payment_remarks ?? $row->payment_response ?? 'N/A';
                $distName = $this->districtsMap[$row->lgd_district_code] ?? $row->lgd_district_code;
                $blkName = $this->blocksMap[$row->lgd_block_mc_code] ?? $row->lgd_block_mc_code;
                $gpName = $this->gpsMap[$row->lgd_gp_ward_code] ?? $row->lgd_gp_ward_code;

                $exportData->push([
                    'sl_no' => $index + 1,
                    'app_serial' => (string) (($row->lgd_district_code && $row->app_serial) ? ($row->lgd_district_code . $row->app_serial) : ($row->app_serial ?? 'N/A')),
                    'member_name' => $row->member_name,
                    'mobile_no' => $maskedMobile,
                    'date_of_birth' => $dob,
                    'aadhaar_no' => $maskedAadhaar,
                    'epic_no' => $row->epic_no ?? 'N/A',
                    'address' => $row->address ?? 'N/A',
                    'district' => $distName,
                    'block' => $blkName,
                    'gp_ward' => $gpName,
                    'payment_status' => $statusDesc
                ]);
            }

            $gpWardName = $this->gpsMap[$this->filterGpWard] ?? $this->filterGpWard;
            if (empty($gpWardName) && !empty($this->filterGpWard)) {
                $gpWardName = $this->filterGpWard;
            }

            $auditStr = \App\Helpers\ExportHelper::getDownloadAuditMetadata();
            $properties = \App\Helpers\ExportHelper::getExcelProperties('August Paid Beneficiary List');

            $headings = [
                ['August Paid Beneficiary List For Annapurna Yojana'],
                ['District: ' . ($this->districtsMap[$this->district_id] ?? $this->district_id)],
                [
                    'Block/Municipality: ' . ($this->blocksMap[$this->block_mc_code] ?? $this->block_mc_code) . ' | GP/Ward: ' . $gpWardName
                ],
                [$auditStr],
                [],
                [
                    'Sl. No.',
                    'Application Id',
                    'Member Name',
                    'Mobile No',
                    'Date of Birth',
                    'Aadhaar No',
                    'EPIC NO',
                    'Address',
                    'District',
                    'Block/Municipality',
                    'GP/Ward',
                    'Payment Status'
                ]
            ];

            $fileName = 'August_Paid_Beneficiary_List_' . date('Ymd_His') . '.xlsx';
            return Excel::download(new DynamicTableExport($exportData, $headings, [], $properties), $fileName);
        } catch (\Exception $e) {
            Log::error('August Paid Beneficiary export error: ' . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to export Excel. ' . $e->getMessage()]);
        }
    }

    public function render()
    {
        $beneficiaries = collect();

        if ($this->showReport && !empty($this->district_id) && !empty($this->block_mc_code)) {
            $query = $this->getBaseQuery();
            $total = $query->count(DB::raw('1'));

            $page = $this->getPage();
            $offset = ($page - 1) * $this->perPage;

            $items = $query->select([
                'member_name',
                'aadhaar_no',
                'mobile_no',
                'epic_no',
                'address',
                'app_serial',
                'lgd_district_code',
                'lgd_block_mc_code',
                'lgd_gp_ward_code',
                'date_of_birth',
                'payment_response',
                'payment_remarks'
            ])->orderBy('member_name', 'asc')
                ->offset($offset)
                ->limit($this->perPage)
                ->get();

            $paymentStatuses = config('constants.payment_status_descriptions') ?? [];
            $items->transform(function ($row) use ($paymentStatuses) {
                $row->formatted_dob = $row->date_of_birth ? date('d-M-Y', strtotime($row->date_of_birth)) : 'N/A';
                $row->masked_aadhaar = $row->aadhaar_no ? \App\Helpers\PdfReceiptHelper::maskAadhaar($row->aadhaar_no) : 'N/A';
                $row->masked_mobile = $row->mobile_no ? substr(trim($row->mobile_no), 0, 2) . 'XXXXXX' . substr(trim($row->mobile_no), -2) : 'N/A';
                $row->status_desc = $paymentStatuses[(string)$row->payment_response] ?? $row->payment_response ?? 'N/A';
                $row->is_success = in_array((string)$row->payment_response, ['0', '00']);
                $row->computed_remarks = $paymentStatuses[(string)$row->payment_response] ?? $row->payment_remarks ?? $row->payment_response ?? 'N/A';
                return $row;
            });

            $beneficiaries = new LengthAwarePaginator(
                $items,
                $total,
                $this->perPage,
                $page,
                ['path' => request()->url(), 'query' => request()->query()]
            );
        }

        return view('livewire.mis-report.august-paid-beneficiary-list', [
            'beneficiaries' => $beneficiaries,
        ]);
    }
}
