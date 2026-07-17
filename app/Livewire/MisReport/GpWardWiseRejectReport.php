<?php

namespace App\Livewire\MisReport;

use App\Facades\ZoneDB;
use App\Helpers\PdfReceiptHelper;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\DynamicTableExport;
use App\Helpers\WorkFlowPermissionHelper;
use Illuminate\Pagination\LengthAwarePaginator;

class GpWardWiseRejectReport extends Component
{
    use WithPagination;

    public $perPage = 10;
    public $search = '';
    public $report_category = 'rejected';

    // Properties for Application Preview Modal
    public $previewModalOpen = false;
    public $previewFamilyId;
    public $previewFormData = [];
    public $previewMembers = [];
    public $previewAppSerialDisplay;
    public $previewHofName;
    public $previewDate;
    public $uploadedDocuments = [];

    // Filters from session
    public $district_id;
    public $block_mc_code;
    // Filters from LGD filter component
    public $filterGpWard = null;

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingReportCategory(): void
    {
        $this->resetPage();
    }
    // Maps for resolving names
    public $districtsMap = [];
    public $blocksMap = [];
    public $gpsMap = [];

    public $showReport = false;
    public $reportGeneratedAt = null;
    public $tempFilters = [];
    public string $connRead = 'psql_conRead';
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
        $query = DB::connection($this->connRead)->table('cross_check.family_members_apy_july as d')
            ->where('d.lgd_district_code', $this->district_id)
            ->where('d.lgd_block_mc_code', $this->block_mc_code);
        if ($this->report_category === 'rejected') {
            $query->where(function ($q) {
                $q->where('d.is_eligible', false)
                    ->orWhere('d.detail_status', -1);
            });
        } else {
            $query->whereNotIn('d.aadhaar_seeding_status', ['0', '00'])
                ->whereNotNull('d.aadhaar_seeding_status')
                ->where('d.is_eligible', true);
        }
        if (!empty($this->filterGpWard)) {
            $query->where('d.lgd_gp_ward_code', $this->filterGpWard);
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
            $isPaymentFailed = $this->report_category === 'payment_failed';

            $selectColumns = [
                'd.lgd_district_code',
                'd.app_serial',
                'd.member_name',
                'd.mobile_no',
                'd.aadhaar_no',
                'd.address',
                'd.epic_no',
            ];

            if ($isPaymentFailed) {
                $selectColumns[] = 'd.aadhaar_seeding_status';
                $selectColumns[] = 'd.aadhaar_seeding_remarks';
            }

            $query   = $this->getBaseQuery();
            $results = $query->select($selectColumns)->orderBy('d.member_name', 'asc')->get();

            if ($results->isEmpty()) {
                $this->dispatch('toastr', ['type' => 'info', 'message' => 'No records found to export.']);
                return;
            }

            $exportData = collect();
            foreach ($results as $index => $row) {
                $maskedAadhaar = $row->aadhaar_no ? \App\Helpers\PdfReceiptHelper::maskAadhaar($row->aadhaar_no) : 'N/A';

                $entry = [
                    'sl_no'      => $index + 1,
                    'app_serial' => $row->lgd_district_code . $row->app_serial,
                    'member_name'=> $row->member_name,
                    'mobile_no'  => $row->mobile_no ?? 'N/A',
                    'aadhaar_no' => $maskedAadhaar,
                    'epic_no'    => $row->epic_no ?? 'N/A',
                    'address'    => $row->address ?? 'N/A',
                ];

                if ($isPaymentFailed) {
                    $status  = trim($row->aadhaar_seeding_status ?? '');
                    $remarks = trim($row->aadhaar_seeding_remarks ?? '');
                    $entry['failed_reason'] = collect([$status, $remarks])->filter()->implode(' - ') ?: 'N/A';
                }

                $exportData->push($entry);
            }

            $gpWardName = $this->gpsMap[$this->filterGpWard] ?? $this->filterGpWard;
            if (empty($gpWardName) && !empty($this->filterGpWard)) {
                $gpWardName = $this->filterGpWard;
            }

            $reportTitle = $isPaymentFailed
                ? 'Total Payment Failed Applicants For Annapurna Yojana'
                : 'Total Under Enquiry Applicants For Annapurna Yojana';

            $columnHeadings = [
                'Sl. No.',
                'Application Serial',
                'Member Name',
                'Mobile No',
                'Aadhaar No',
                'EPIC No',
                'Address',
            ];

            if ($isPaymentFailed) {
                $columnHeadings[] = 'Failed Reason';
            }

            $headings = [
                [$reportTitle],
                ['District: ' . ($this->districtsMap[$this->district_id] ?? $this->district_id) . ' (LGD Code: ' . $this->district_id . ')'],
                ['Block/Municipality: ' . ($this->blocksMap[$this->block_mc_code] ?? $this->block_mc_code) . ' | GP/Ward: ' . $gpWardName],
                [],
                $columnHeadings,
            ];

            $fileNamePrefix = $isPaymentFailed ? 'GP_Ward_Payment_Failed_List_' : 'GP_Ward_under_enquiry_List_';
            $fileName = $fileNamePrefix . date('Ymd_His') . '.xlsx';
            return Excel::download(new DynamicTableExport($exportData, $headings), $fileName);
        } catch (\Exception $e) {
            Log::error('GP/Ward wise export error: ' . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to export Excel. ' . $e->getMessage()]);
        }
    }

    public function openPreviewModal($familyId, $districtCode = null)
    {
        if (!WorkFlowPermissionHelper::canPreviewRejectedApplication()) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'You do not have permission to preview applications.']);
            return;
        }
        try {
            $districtCode = $districtCode ?: $this->district_id;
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
            // Log::error('Preview error: ' . $e->getMessage(), ['exception' => $e]);
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to load preview data: ' . $e->getMessage()]);
        }
    }

    public function downloadApplication($familyId, $districtCode = null)
    {
        if (!\App\Helpers\WorkFlowPermissionHelper::canPreviewRejectedApplication()) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'You do not have permission to download applications.']);
            return;
        }
        try {
            $districtCode = $districtCode ?: $this->district_id;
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

    public function render()
    {
        $beneficiaries = collect();

        if ($this->showReport && !empty($this->district_id) && !empty($this->block_mc_code)) {
            $query = $this->getBaseQuery();
            $total = $query->count(DB::raw('1'));
            $page = $this->getPage();
            $offset = ($page - 1) * $this->perPage;
            $items = $query->select([
                'd.family_id',
                'd.lgd_district_code',
                'd.app_serial',
                'd.member_name',
                'd.mobile_no',
                'd.aadhaar_no',
                'd.address',
                'd.epic_no',
                'd.aadhaar_seeding_status',
                'd.aadhaar_seeding_remarks'
            ])->orderBy('d.member_name', 'asc')
                ->offset($offset)
                ->limit($this->perPage)
                ->get();

            $items->transform(function ($item) {
                $item->aadhaar_no = $item->aadhaar_no ? \App\Helpers\PdfReceiptHelper::maskAadhaar($item->aadhaar_no) : 'N/A';
                return $item;
            });

            $beneficiaries = new LengthAwarePaginator(
                $items,
                $total,
                $this->perPage,
                $page,
                ['path' => request()->url(), 'query' => request()->query()]
            );
        }

        return view('livewire.mis-report.gp-ward-wise-reject-report', [
            'beneficiaries' => $beneficiaries,
        ]);
    }
}
