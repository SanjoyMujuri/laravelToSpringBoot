<?php

namespace App\Livewire\MisReport;

use App\Facades\ZoneDB;
use App\Helpers\WorkFlowPermissionHelper;
use App\Models\Block;
use App\Models\District;
use App\Models\Municipality;
use App\Models\Subdivision;
use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use App\Exports\DynamicTableExport;
use Maatwebsite\Excel\Facades\Excel;


class OtherLocationEntriesReport extends Component
{
    public $userLocalBodyCode = null;
    public $isSubdivision = false;
    public $subMuniCodes = [];
    public $localBodyName = '';

    // Cache of counts
    public array $summaryStats = [];
    public array $otherLocationCounts = [];

    public function mount()
    {
        // 1. Authorize
        if (!WorkFlowPermissionHelper::canSeeOtherLocationEntryMis()) {
            abort(403, 'Unauthorized access to other location entries report.');
        }

        // 2. Retrieve session LGD details
        $lgd = session('lgd_session', []);

        if (!empty($lgd['block_id'])) {
            $this->userLocalBodyCode = (int) Crypt::decryptString($lgd['block_id']);
            $this->isSubdivision = false;
            $block = Block::where('lgd_code', $this->userLocalBodyCode)->first();
            $this->localBodyName = $block ? $block->name : 'Block (' . $this->userLocalBodyCode . ')';
        } elseif (!empty($lgd['subdivision_id'])) {
            $this->userLocalBodyCode = (int) Crypt::decryptString($lgd['subdivision_id']);
            $this->isSubdivision = true;
            $subdivision = Subdivision::where('ref_code', $this->userLocalBodyCode)->first();
            $this->localBodyName = $subdivision ? $subdivision->name : 'Subdivision (' . $this->userLocalBodyCode . ')';

            if ($subdivision) {
                $this->subMuniCodes = Municipality::where('subdivision_id', $subdivision->id)
                     ->pluck('lgd_code')
                     ->map(fn($code) => (int) $code)
                     ->toArray();
            }
        } else {
            abort(403, 'Verifier location context missing from session.');
        }

        $this->loadSummaryData();
    }

    public function loadSummaryData()
    {
        $sql = "
            SELECT 
                lgd_block_mc_code,
                lgd_district_code,
                is_hof,
                applying_for_annapurna_bhandar
            FROM dbt_apy.family_members
            WHERE is_deleted = false
              AND created_by_local_body_code = ?
        ";

        $results = [];
        foreach (['zone1_read', 'zone2_read'] as $conn) {
            try {
                $rows = DB::connection($conn)->select($sql, [$this->userLocalBodyCode]);
                if (is_array($rows)) {
                    $results = array_merge($results, $rows);
                }
            } catch (\Exception $e) {
                Log::error("OtherLocationEntriesReport [{$conn}]: " . $e->getMessage());
            }
        }

        // Aggregate by district and block/municipality
        $aggregated = [];
        $otherFamilies = 0;
        $otherMembers = 0;
        $otherApyMembers = 0;

        foreach ($results as $row) {
            if (!is_object($row)) {
                continue;
            }
            $blockCode = (int) $row->lgd_block_mc_code;
            $distCode = (int) $row->lgd_district_code;

            // Classify own vs other (mismatch check in PHP)
            $isOwn = false;
            if ($this->isSubdivision) {
                $isOwn = in_array($blockCode, $this->subMuniCodes);
            } else {
                $isOwn = ($blockCode === $this->userLocalBodyCode);
            }

            if (!$isOwn) {
                $key = $distCode . '_' . $blockCode;
                $isHof = (bool) $row->is_hof;
                $isApy = (bool) $row->applying_for_annapurna_bhandar;

                $otherMembers++;
                if ($isHof) {
                    $otherFamilies++;
                }
                if ($isApy) {
                    $otherApyMembers++;
                }

                if (!isset($aggregated[$key])) {
                    $aggregated[$key] = [
                        'lgd_block_mc_code' => $blockCode,
                        'lgd_district_code' => $distCode,
                        'family_count' => 0,
                        'member_count' => 0,
                        'apy_member_count' => 0,
                    ];
                }
                $aggregated[$key]['member_count']++;
                if ($isHof) {
                    $aggregated[$key]['family_count']++;
                }
                if ($isApy) {
                    $aggregated[$key]['apy_member_count']++;
                }
            }
        }

        $this->summaryStats = [
            'other_families' => $otherFamilies,
            'other_members' => $otherMembers,
            'other_apy_members' => $otherApyMembers,
        ];

        // Resolve names for other location counts
        if (!empty($aggregated)) {
            $districtCodes = array_unique(array_column($aggregated, 'lgd_district_code'));
            $blockCodes = array_unique(array_column($aggregated, 'lgd_block_mc_code'));

            $districts = District::whereIn('lgd_code', $districtCodes)->pluck('name', 'lgd_code')->toArray();
            $blocks = Block::whereIn('lgd_code', $blockCodes)->pluck('name', 'lgd_code')->toArray();
            $municipalities = Municipality::whereIn('lgd_code', $blockCodes)->pluck('name', 'lgd_code')->toArray();

            foreach ($aggregated as &$item) {
                $bCode = $item['lgd_block_mc_code'];
                $dCode = $item['lgd_district_code'];

                $item['district_name'] = $districts[$dCode] ?? 'Unknown';

                if (isset($blocks[$bCode])) {
                    $item['location_name'] = $blocks[$bCode];
                    $item['type'] = 'Block';
                } elseif (isset($municipalities[$bCode])) {
                    $item['location_name'] = $municipalities[$bCode];
                    $item['type'] = 'Municipality';
                } else {
                    $item['location_name'] = 'Unknown (' . $bCode . ')';
                    $item['type'] = 'Unknown';
                }
            }
            unset($item);

            // Sort by location name
            usort($aggregated, fn($a, $b) => strcmp($a['location_name'], $b['location_name']));
        }

        $this->otherLocationCounts = $aggregated;
    }

    public function exportSummaryExcel()
    {
        $this->loadSummaryData();

        $headings = [
            'Sl. No.',
            'District',
            'Location Name',
            'Location LGD Code',
            'Location Type',
            'Family Application Count',
            'Family Member Count',
            'AY Member Count',
        ];

        $exportData = collect($this->otherLocationCounts)->map(function ($row, $i) {
            return [
                'Sl. No.' => $i + 1,
                'District' => $row['district_name'],
                'Location Name' => $row['location_name'],
                'Location LGD Code' => $row['lgd_block_mc_code'],
                'Location Type' => $row['type'],
                'Family Application Count' => $row['family_count'],
                'Family Member Count' => $row['member_count'],
                'AY Member Count' => $row['apy_member_count'],
            ];
        });

        if (!empty($this->summaryStats)) {
            $exportData->push([
                'Sl. No.' => '',
                'District' => 'Grand Total (Mismatched)',
                'Location Name' => '',
                'Location LGD Code' => '',
                'Location Type' => '',
                'Family Application Count' => $this->summaryStats['other_families'],
                'Family Member Count' => $this->summaryStats['other_members'],
                'AY Member Count' => $this->summaryStats['other_apy_members'],
            ]);
        }

        $filename = 'mismatched_locations_summary_' . now()->format('Ymd_His') . '.xlsx';
        return Excel::download(new DynamicTableExport($exportData, $headings), $filename);
    }

    public function render()
    {
        $this->loadSummaryData();
        return view('livewire.mis-report.other-location-entries-report');
    }
}
