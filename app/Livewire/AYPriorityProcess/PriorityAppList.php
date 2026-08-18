<?php

namespace App\Livewire\AYPriorityProcess;

use App\Facades\ZoneDB;

use App\Helpers\PdfReceiptHelper;
use App\Services\DynamicExcelService;
use App\Services\PriorityAppService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class PriorityAppList extends Component
{
    use WithPagination;

    // Active tab state
    public string $activeTab = 'under_submitted';

    // Search and Filters
    public string $search = '';
    public int $perPage = 10;
    public array $filters = [];

    // Checkbox selections
    public array $selectedMemberIds = [];
    public bool $selectAll = false;

    // Action Modal state
    public bool $showActionModal = false;
    public string $actionType = 'Verified'; // 'Verified' or 'Rejected'
    public string $remarks = '';

    // Preview Modal state
    public bool $previewModalOpen = false;
    public $previewFamilyId = null;
    public array $previewFormData = [];
    public array $previewMembers = [];
    public string $previewAppSerialDisplay = '';
    public string $previewHofName = '';
    public string $previewDate = '';
    public array $uploadedDocuments = [];

    // Rejection Info Modal state
    public bool $showRejectionModal = false;
    public array $rejectionInfoList = [];
    public string $rejectionModalMemberName = '';
    public string $rejectionModalAppSerial = '';

    // Location maps
    public array $districtsMap = [];
    public array $blocksMap = [];
    public array $gpsMap = [];

    // Cache for tab counts (refreshed on filter/tab change)
    protected array $_tabCountsCache = [];

    protected PriorityAppService $priorityAppService;

    public function boot(PriorityAppService $priorityAppService)
    {
        $this->priorityAppService = $priorityAppService;
    }

    public function mount()
    {
        $this->activeTab = 'under_submitted';
        $this->loadLocationMaps();
    }

    private function getMasterDataArray(string $filename): array
    {
        return \Illuminate\Support\Facades\Cache::rememberForever('master_data_json_' . $filename, function () use ($filename) {
            $filePath = public_path('js/master-data/' . $filename);
            if (!file_exists($filePath)) {
                $filePath = base_path('public/js/master-data/' . $filename);
                if (!file_exists($filePath)) return [];
            }
            $content = file_get_contents($filePath);
            $startPos = strpos($content, '[');
            $endPos = strrpos($content, ']');
            if ($startPos === false || $endPos === false) return [];
            $js = substr($content, $startPos, $endPos - $startPos + 1);
            $json = preg_replace('/([{,]\s*)([a-zA-Z_][a-zA-Z0-9_]*)\s*:/', '$1"$2":', $js);
            $json = preg_replace('/,\s*([}\]])/', '$1', $json);
            $json = preg_replace('!/\*.*?\*/!s', '', $json);
            $json = preg_replace('!//.*?[\r\n]!', '', $json);
            $decoded = json_decode($json, true);
            return is_array($decoded) ? $decoded : [];
        });
    }

    protected function loadLocationMaps(): void
    {
        try {
            foreach ($this->getMasterDataArray('districts.js') as $d) $this->districtsMap[$d['id']] = strtoupper($d['text']);
            foreach ($this->getMasterDataArray('blocks.js') as $b) $this->blocksMap[$b['id']] = strtoupper($b['text']);
            foreach ($this->getMasterDataArray('ulbs.js') as $u) $this->blocksMap[$u['id']] = strtoupper($u['text']);
            foreach ($this->getMasterDataArray('gps.js') as $g) $this->gpsMap[$g['id']] = strtoupper($g['text']);
            foreach ($this->getMasterDataArray('ulb_wards.js') as $w) $this->gpsMap[$w['id']] = strtoupper($w['text']);
        } catch (\Exception $e) {
            // Log::error('Error loading location maps: ' . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to load location maps.']);
        }
    }

    #[On('filtersApplied')]
    public function filtersApplied(array $filters): void
    {
        $this->filters = $filters;
        $this->_tabCountsCache = [];
        $this->resetPage();
        $this->resetSelection();
    }

    public function updatedActiveTab()
    {
        $this->_tabCountsCache = [];
        $this->resetPage();
        $this->resetSelection();
    }

    public function switchTab(string $tabKey)
    {
        if (array_key_exists($tabKey, PriorityAppService::getTabRoleMap())) {
            $this->activeTab = $tabKey;
            $this->resetPage();
            $this->resetSelection();
        }
    }

    public function updatedSearch()
    {
        $this->resetPage();
        $this->resetSelection();
    }

    public function doSearch($value = '')
    {
        $value = trim($value);

        if ($value === '') {
            $this->search = '';
            $this->resetPage();
            $this->resetSelection();
            $this->dispatch('hideloader');
            return;
        }

        if (strlen($value) >= 3) {
            $this->search = $value;
            $this->resetPage();
            $this->resetSelection();
        }

        $this->dispatch('hideloader');
    }

    public function updatedSelectAll($value)
    {
        if ($value) {
            $currentPageItems = $this->priorityAppService
                ->getApplicationsPaginated($this->activeTab, array_merge($this->filters, ['search' => $this->search]), null, $this->perPage);

            $memberIds = [];
            foreach ($currentPageItems->items() as $app) {
                $mList = is_string($app->members_json ?? null) ? json_decode($app->members_json, true) : (array) ($app->members_json ?? []);
                foreach ($mList as $m) {
                    if (!empty($m['id'])) {
                        $memberIds[] = (string) $m['id'];
                    }
                }
            }
            $this->selectedMemberIds = array_values(array_unique($memberIds));
        } else {
            $this->selectedMemberIds = [];
        }
    }

    public function resetSelection()
    {
        $this->selectedMemberIds = [];
        $this->selectAll = false;
        $this->actionType = 'Verified';
        $this->remarks = '';
    }

    /**
     * Open Action Modal for selected items.
     * Optionally pre-select all members of a given family.
     */
    public function openActionModal(?string $familyId = null, string $actionType = 'Verified')
    {
        // If a familyId is passed, auto-select all that family's members from current page
        if ($familyId) {
            $queryFilters = array_merge($this->filters, ['search' => $this->search]);
            $page = $this->priorityAppService
                ->getApplicationsPaginated($this->activeTab, $queryFilters, null, $this->perPage);

            $matched = collect($page->items())->firstWhere(fn($a) => (string) $a->family_id === $familyId);
            if ($matched) {
                $mList = is_string($matched->members_json ?? null)
                    ? json_decode($matched->members_json, true)
                    : (array) ($matched->members_json ?? []);
                $ids = collect($mList)->pluck('id')->filter()->map(fn($id) => (string) $id)->values()->all();
                $this->selectedMemberIds = array_values(array_unique(array_merge($this->selectedMemberIds, $ids)));
            }
        }

        if (empty($this->selectedMemberIds)) {
            $this->dispatch('toastr', [
                'type' => 'warning',
                'message' => 'Please tick at least one member checkbox first.',
            ]);
            return;
        }

        $this->actionType = $actionType;
        $this->remarks = '';
        $this->showActionModal = true;
    }

    /**
     * Submit action in Action Modal.
     */
    public function submitAction()
    {
        $this->validate([
            'remarks' => 'required|string|min:3|max:1000',
        ], [
            'remarks.required' => 'Please enter verification remarks for this action.',
            'remarks.min' => 'Remarks must be at least 3 characters.',
        ]);

        // Resolve LGD district code from filters or session
        $sessionLgd  = $this->priorityAppService->getSessionLgdInfo();
        $lgdDistCode = $this->filters['district_id'] ?? $sessionLgd['district_id'] ?? null;

        $res = $this->priorityAppService->processTabAction(
            $this->activeTab,
            $this->selectedMemberIds,
            $this->actionType,
            $this->remarks,
            $lgdDistCode ? (int) $lgdDistCode : null
        );

        if ($res['success']) {
            $this->dispatch('toastr', [
                'type' => 'success',
                'message' => $res['message'],
            ]);
            $this->showActionModal = false;
            $this->_tabCountsCache = [];
            $this->resetSelection();
            $this->resetPage();
        } else {
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => $res['message'],
            ]);
        }
    }

    /**
     * Open Rejection Info Modal — load all reject logs for given member.
     */
    public function openRejectionModal(string $memberId, string $familyId, ?int $lgdDistrictCode = null): void
    {
        try {
            $sessionLgd  = $this->priorityAppService->getSessionLgdInfo();
            $distCode    = $lgdDistrictCode ?: ($this->filters['district_id'] ?? $sessionLgd['district_id'] ?? null);
            $connRead    = $distCode ? ZoneDB::getReadConnection((int) $distCode) : ZoneDB::getReadConnection();

            // Fetch reject-type op_types or any op_type containing REJECT
            $rejectOpTypes = collect(config('ay_op_type_map', []))
                ->filter(fn($v) => ($v['icon'] ?? '') === 'reject')
                ->keys()
                ->merge(['REJECTED', 'REJECT'])
                ->unique()
                ->values()
                ->all();

            $rows = DB::connection($connRead)
                ->table('dbt_apy.accept_reject_info')
                ->where('lgd_district_code', (int) $distCode)
                ->where(function ($q) use ($memberId, $familyId) {
                    $q->where('member_id', $memberId)
                        ->orWhere(function ($sub) use ($familyId) {
                            $sub->where('family_id', $familyId)->whereNull('member_id');
                        });
                })
                ->where(function ($q) use ($rejectOpTypes) {
                    if (!empty($rejectOpTypes)) {
                        $q->whereRaw('op_type = ANY(?::text[])', ['{' . implode(',', $rejectOpTypes) . '}'])
                            ->orWhere('op_type', 'ILIKE', '%REJECT%');
                    } else {
                        $q->where('op_type', 'ILIKE', '%REJECT%');
                    }
                })
                ->orderByDesc('created_at')
                ->get(['remarks', 'op_type', 'created_at', 'user_id'])
                ->toArray();

            $this->rejectionInfoList = array_map(fn($r) => (array) $r, $rows);

            // Batch-fetch user names safely if userIds exist
            $userIds = collect($this->rejectionInfoList)
                ->pluck('user_id')
                ->filter()
                ->unique()
                ->values()
                ->all();

            $userNames = [];
            if (!empty($userIds)) {
                try {
                    $userNames = DB::connection('psql_conRead')
                        ->table('users')
                        ->whereRaw('id = ANY(?::int[])', ['{' . implode(',', $userIds) . '}'])
                        ->pluck('name', 'id')
                        ->all();
                } catch (\Throwable $uEx) {
                    Log::warning('Could not fetch user names for rejection info: ' . $uEx->getMessage());
                }
            }

            // Attach user name to each row
            $this->rejectionInfoList = array_map(function ($row) use ($userNames) {
                $row['user_name'] = $userNames[$row['user_id'] ?? null] ?? null;
                return $row;
            }, $this->rejectionInfoList);

            $this->rejectionModalMemberName = $memberId;
            $this->showRejectionModal = true;
        } catch (\Exception $e) {
            Log::error('PriorityApp rejection modal error: ' . $e->getMessage());
            $this->dispatch('toastr', [
                'type'    => 'error',
                'message' => 'Failed to load rejection info: ' . $e->getMessage(),
            ]);
        }
    }



    public function exportExcel()
    {
        try {
            ini_set('memory_limit', '1024M');
            set_time_limit(0);

            $queryFilters = array_merge($this->filters, ['search' => $this->search]);
            $query = $this->priorityAppService->getApplicationsQuery($this->activeTab, $queryFilters);

            $tabMap = PriorityAppService::getTabRoleMap();
            $tabTitle = $tabMap[$this->activeTab]['name'] ?? ucwords(str_replace('_', ' ', $this->activeTab));
            $reportTitle = 'Annapurna Yojana Priority Applications - ' . strtoupper($tabTitle);
            $cleanTabName = preg_replace('/[^A-Za-z0-9]/', '_', $tabTitle);
            $fileName = 'Priority_Applications_' . $cleanTabName . '_' . date('Ymd_His') . '.csv';

            return response()->streamDownload(
                function () use ($query, $reportTitle) {
                    $file = fopen('php://output', 'w');

                    // UTF-8 BOM for Excel / CSV compatibility
                    fputs($file, "\xEF\xBB\xBF");

                    // Title Header row
                    fputcsv($file, [$reportTitle], ',', '"', '\\');
                    fputcsv($file, [], ',', '"', '\\');

                    // Column Headings
                    fputcsv($file, [
                        'Sl. No.',
                        'Application No.',
                        'Applicant Name',
                        'Mobile No.',
                        'Aadhaar No.',
                        'EPIC No.',
                        'Head of Family (HOF)',
                        'District',
                        'Block/Municipality',
                        'GP/Ward',
                        'Address',
                    ], ',', '"', '\\');

                    $slNo = 1;

                    foreach ($query->cursor() as $app) {
                        $membersList = is_string($app->members_json ?? null)
                            ? json_decode($app->members_json, true)
                            : (array) ($app->members_json ?? []);

                        $appSerialDisplay = $this->formatAppSerialNo($app);
                        $distName = $this->getDistrictName($app->lgd_district_code);
                        $blockName = $app->lgd_block_mc_code ? $this->getBlockName($app->lgd_block_mc_code) : '';
                        $gpName = $app->lgd_gp_ward_code ? $this->getGpName($app->lgd_gp_ward_code) : '';

                        if (empty($membersList)) {
                            $rawAadhaar = $app->hof_aadhaar ?? '';
                            $maskedAadhaar = $rawAadhaar ? str_repeat('X', max(0, strlen($rawAadhaar) - 4)) . substr($rawAadhaar, -4) : '';

                            fputcsv($file, [
                                $slNo++,
                                '="' . $appSerialDisplay . '"',
                                $app->hof_name ?? '—',
                                $app->hof_mobile ?? '—',
                                $maskedAadhaar ?: '—',
                                $app->hof_epic ?? '—',
                                $app->hof_name ?? '—',
                                $distName,
                                $blockName,
                                $gpName,
                                $app->address ?? '—',
                            ], ',', '"', '\\');
                        } else {
                            foreach ($membersList as $m) {
                                $rawAadhaar = $m['aadhaar_no'] ?? '';
                                $maskedAadhaar = $rawAadhaar ? str_repeat('X', max(0, strlen($rawAadhaar) - 4)) . substr($rawAadhaar, -4) : '';

                                fputcsv($file, [
                                    $slNo++,
                                    '="' . $appSerialDisplay . '"',
                                    $m['member_name'] ?? '—',
                                    $m['mobile_no'] ?? '—',
                                    $maskedAadhaar ?: '—',
                                    $m['epic_no'] ?? '—',
                                    $app->hof_name ?? ($m['member_name'] ?? '—'),
                                    $distName,
                                    $blockName,
                                    $gpName,
                                    $app->address ?? '—',
                                ], ',', '"', '\\');
                            }
                        }
                    }

                    fclose($file);
                },
                $fileName,
                [
                    'Content-Type' => 'text/csv; charset=UTF-8',
                    'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
                ]
            );
        } catch (\Exception $e) {
            Log::error('PriorityAppList exportCsv error: ' . $e->getMessage(), ['exception' => $e]);
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'Failed to export CSV: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Single Family Accept Action
     */
    public function acceptFamilyAction(string $familyId, string $remarks = 'Single Family Accept')
    {
        $res = $this->priorityAppService->acceptSingleFamily($familyId, $remarks);
        if ($res['success']) {
            $this->dispatch('toastr', ['type' => 'success', 'message' => $res['message']]);
            $this->resetSelection();
            $this->resetPage();
        } else {
            $this->dispatch('toastr', ['type' => 'error', 'message' => $res['message']]);
        }
    }

    /**
     * Open Preview Modal for a specific application.
     */
    public function viewDetails(string $familyId, ?int $lgdDistrictCode = null)
    {
        $this->openPreviewModal($familyId, $lgdDistrictCode);
    }

    public function openPreviewModal(string $familyId, ?int $lgdDistrictCode = null)
    {
        try {
            $sessionLgd = $this->priorityAppService->getSessionLgdInfo();
            $districtCode = $lgdDistrictCode ?: ($this->filters['district_id'] ?? $sessionLgd['district_id'] ?? null);
            $data = PdfReceiptHelper::getApplicationDataForPdf($familyId, $districtCode);
            if (!$data) {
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
            // Log::error('PriorityApp preview error: ' . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to load preview data: ' . $e->getMessage()]);
        }
    }

    public function downloadApplication($familyId, $districtCode = null)
    {
        try {
            $sessionLgd = $this->priorityAppService->getSessionLgdInfo();
            $districtCode = $districtCode ?: ($this->filters['district_id'] ?? $sessionLgd['district_id'] ?? null);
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
            // Log::error('PriorityApp download error: ' . $e->getMessage(), ['exception' => $e]);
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
            // Log::error('Secure doc url error: ' . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to retrieve document.']);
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
            // Log::error('Download document error: ' . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to download document.']);
        }

        $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to download document.']);
    }

    public function isTabActive(string $key): bool
    {
        return strtolower((string) $this->activeTab) === strtolower((string) $key);
    }

    public function getTabStyle(string $key): string
    {
        $isActive = $this->isTabActive($key);

        if ($isActive) {
            return match ($key) {
                'under_rejected' => 'bg-gradient-to-r from-red-600 via-red-700 to-rose-700 text-white shadow-xl shadow-red-500/40 ring-4 ring-red-400/80 scale-[1.04] border-2 border-white',
                'under_reverted' => 'bg-gradient-to-r from-orange-500 via-orange-600 to-amber-600 text-white shadow-xl shadow-orange-500/40 ring-4 ring-orange-400/80 scale-[1.04] border-2 border-white',
                'under_submitted' => 'bg-gradient-to-r from-blue-600 via-indigo-600 to-blue-700 text-white shadow-xl shadow-blue-600/50 ring-4 ring-blue-400/80 scale-[1.04] border-2 border-white',
                'enquiry_done' => 'bg-gradient-to-r from-purple-600 via-purple-700 to-indigo-700 text-white shadow-xl shadow-purple-500/40 ring-4 ring-purple-400/80 scale-[1.04] border-2 border-white',
                'under_further_verification' => 'bg-gradient-to-r from-teal-600 via-teal-700 to-cyan-700 text-white shadow-xl shadow-teal-500/40 ring-4 ring-teal-400/80 scale-[1.04] border-2 border-white',
                'accepted_applications' => 'bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-700 text-white shadow-xl shadow-emerald-500/40 ring-4 ring-emerald-400/80 scale-[1.04] border-2 border-white',
                default => 'bg-gradient-to-r from-amber-600 to-orange-600 text-white shadow-xl shadow-amber-500/40 ring-4 ring-amber-400/80 scale-[1.04] border-2 border-white',
            };
        }

        return match ($key) {
            'under_rejected' => 'bg-rose-50 text-red-900 border-2 border-rose-300 hover:bg-rose-100 hover:border-red-500 shadow-sm',
            'under_reverted' => 'bg-amber-50 text-amber-950 border-2 border-amber-400 hover:bg-amber-100 hover:border-amber-600 shadow-sm',
            'under_submitted' => 'bg-blue-50 text-blue-900 border-2 border-blue-300 hover:bg-blue-100 hover:border-blue-500 shadow-sm',
            'enquiry_done' => 'bg-purple-50 text-purple-900 border-2 border-purple-300 hover:bg-purple-100 hover:border-purple-500 shadow-sm',
            'under_further_verification' => 'bg-teal-50 text-teal-950 border-2 border-teal-300 hover:bg-teal-100 hover:border-teal-500 shadow-sm',
            'accepted_applications' => 'bg-emerald-50 text-emerald-950 border-2 border-emerald-300 hover:bg-emerald-100 hover:border-emerald-500 shadow-sm',
            default => 'bg-slate-50 text-slate-900 border-2 border-slate-300 hover:bg-slate-100 shadow-sm',
        };
    }

    public function getTabBadgeStyle(string $key): string
    {
        $isActive = $this->isTabActive($key);

        return match ($key) {
            'under_rejected' => $isActive ? 'bg-white text-red-900 shadow-md' : 'bg-red-200 text-red-950 border border-red-300',
            'under_reverted' => $isActive ? 'bg-white text-amber-900 shadow-md' : 'bg-amber-200 text-amber-950 border border-amber-400',
            'under_submitted' => $isActive ? 'bg-white text-blue-900 shadow-md' : 'bg-blue-200 text-blue-950 border border-blue-300',
            'enquiry_done' => $isActive ? 'bg-white text-purple-900 shadow-md' : 'bg-purple-200 text-purple-950 border border-purple-300',
            'under_further_verification' => $isActive ? 'bg-white text-teal-900 shadow-md' : 'bg-teal-200 text-teal-950 border border-teal-300',
            'accepted_applications' => $isActive ? 'bg-white text-emerald-900 shadow-md' : 'bg-emerald-200 text-emerald-950 border border-emerald-300',
            default => $isActive ? 'bg-white text-slate-900 shadow-md' : 'bg-slate-200 text-slate-900 border border-slate-300',
        };
    }

    public function getBulkActionLabel(): string
    {
        $count = count($this->selectedMemberIds);
        return match ($this->activeTab) {
            'under_submitted' => "Process Submitted ({$count})",
            'under_reverted' => "Process Reverted ({$count})",
            'under_rejected' => "Process Rejected ({$count})",
            'enquiry_done' => "Process Enquiry ({$count})",
            'under_further_verification' => "Process Verification ({$count})",
            'accepted_applications' => "Process Accepted ({$count})",
            default => "Process Selected ({$count})",
        };
    }

    public function formatAppSerialNo($app): string
    {
        return str_pad($app->created_by_dist_code ?? '00', 3, '0', STR_PAD_LEFT) . ($app->app_serial ?? '—');
    }

    public function getDistrictName(?int $code): string
    {
        return $this->districtsMap[$code] ?? (string) ($code ?? '—');
    }

    public function getBlockName(?int $code): string
    {
        return $this->blocksMap[$code] ?? (string) ($code ?? '—');
    }

    public function getGpName(?int $code): string
    {
        return $this->gpsMap[$code] ?? (string) ($code ?? '—');
    }

    public function getStatusBadgeStyle(?int $roleId, ?string $fallback = null): string
    {
        $roleId = (int) ($roleId ?? 0);
        $isRejectFallback = !empty($fallback) && str_contains(strtoupper($fallback), 'REJECT');

        return match (true) {
            $roleId < 0 || $isRejectFallback => 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/40 dark:text-red-300 dark:border-red-900/50',
            in_array($roleId, [4, 5, 6, 7, 8, 9]) => 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-900/50',
            $roleId === 10 => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-900/50',
            in_array($roleId, [13, 15]) => 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/40 dark:text-purple-300 dark:border-purple-900/50',
            in_array($roleId, [11, 17]) => 'bg-teal-50 text-teal-700 border-teal-200 dark:bg-teal-950/40 dark:text-teal-300 dark:border-teal-900/50',
            $roleId === 18 => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-900/50',
            $roleId === 20 => 'bg-teal-100 text-teal-800 border-teal-300 dark:bg-teal-900/50 dark:text-teal-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300',
        };
    }

    public function getStatusLabel(?int $roleId, ?string $fallback = null): string
    {
        $roleId = (int) ($roleId ?? 0);
        $isRejectFallback = !empty($fallback) && str_contains(strtoupper($fallback), 'REJECT');

        return match (true) {
            $roleId < 0 || $isRejectFallback => 'Under rejected',
            in_array($roleId, [4, 5, 6, 7, 8, 9]) => 'Under reverted',
            $roleId === 10 => 'Under Submitted',
            in_array($roleId, [13, 15]) => 'Enquiry Done',
            in_array($roleId, [11, 17]) => 'Under further verification',
            $roleId === 18 => 'Accepted Application',
            $roleId === 20 => 'Verified',
            default => !empty($fallback) ? $fallback : 'Submitted',
        };
    }

    /**
     * Compute tab counts lazily — runs only once per render cycle.
     * Resets when filtersApplied or tab changes.
     */
    protected function computeTabCounts(): array
    {
        if (!empty($this->_tabCountsCache)) {
            return $this->_tabCountsCache;
        }
        $this->_tabCountsCache = $this->priorityAppService->getTabCounts($this->filters);
        return $this->_tabCountsCache;
    }

    public function render()
    {
        $queryFilters = array_merge($this->filters, ['search' => $this->search]);
        $applications = $this->priorityAppService
            ->getApplicationsPaginated($this->activeTab, $queryFilters, null, $this->perPage);

        $tabCounts = $this->computeTabCounts();
        $tabMap    = PriorityAppService::getTabRoleMap();

        return view('livewire.ay-priority-process.priority-app-list', [
            'applications'  => $applications,
            'tabCounts'     => $tabCounts,
            'tabMap'        => $tabMap,
            'districtsMap'  => $this->districtsMap,
            'blocksMap'     => $this->blocksMap,
            'gpsMap'        => $this->gpsMap,
        ]);
    }
}
