<?php

namespace App\Livewire\CrossCheck;

use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ApyDataPrepViewer extends Component
{
    use WithPagination;

    public string $connRead = 'psql_conRead';
    public string $tableName = 'cross_check.apy_data_prep_07082026_1526';

    public $selectedDistrict = '';
    public int $perPage = 25;
    public string $searchQuery = '';
    public ?int $totalCount = null;

    /**
     * District mapping property (getter avoids large array serialization in Livewire payload)
     */
    public function getDistrictsProperty(): array
    {
        return [
            303 => '24 PARAGANAS NORTH',
            304 => '24 PARAGANAS SOUTH',
            664 => 'ALIPURDUAR',
            305 => 'BANKURA',
            307 => 'BIRBHUM',
            308 => 'COOCHBEHAR',
            309 => 'DARJEELING',
            310 => 'DINAJPUR DAKSHIN',
            311 => 'DINAJPUR UTTAR',
            312 => 'HOOGHLY',
            313 => 'HOWRAH',
            314 => 'JALPAIGURI',
            703 => 'JHARGRAM',
            702 => 'KALIMPONG',
            316 => 'MALDAH',
            317 => 'MEDINIPUR EAST',
            318 => 'MEDINIPUR WEST',
            319 => 'MURSHIDABAD',
            320 => 'NADIA',
            704 => 'PASCHIM BARDHAMAN',
            306 => 'PURBA BARDHAMAN',
            321 => 'PURULIA',
            315 => 'KMC',
        ];
    }

    public function updatingSelectedDistrict()
    {
        $this->resetPage();
        $this->searchQuery = '';
        $this->totalCount = null;
    }

    public function updatingSearchQuery()
    {
        $this->resetPage();
        $this->totalCount = null;
    }

    public function updatingPerPage()
    {
        $this->resetPage();
    }

    /**
     * Construct optimized query for listing and streaming export
     */
    protected function buildQuery()
    {
        $query = DB::connection($this->connRead)
            ->table($this->tableName)
            ->select(['id', 'member_name'])
            ->where('is_sent', true);

        if (!empty($this->selectedDistrict)) {
            $query->where('lgd_district_code', (int) $this->selectedDistrict);
        }

        $q = trim($this->searchQuery);
        if (!empty($q)) {
            $query->where(function ($sub) use ($q) {
                if (is_numeric($q) && strlen($q) <= 18) {
                    // Fast integer/indexed search on primary key ID
                    $sub->where('id', (int) $q)
                        ->orWhere('member_name', 'ILIKE', "{$q}%");
                } else {
                    $sub->where('member_name', 'ILIKE', "%{$q}%")
                        ->orWhereRaw('id::text ILIKE ?', ["%{$q}%"]);
                }
            });
        }

        return $query;
    }

    /**
     * High-performance unbuffered streaming CSV export for 20+ lakh records
     */
    public function downloadCsv()
    {
        if (empty($this->selectedDistrict)) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Please select a district first.']);
            return;
        }

        try {
            $districtId = (int) $this->selectedDistrict;
            $districts = $this->districts;
            $districtName = $districts[$districtId] ?? 'District_' . $districtId;
            $filename = 'apy_data_prep_' . str_replace(' ', '_', $districtName) . '_' . date('Ymd_His') . '.csv';

            // Clone query to avoid state mutation
            $query = $this->buildQuery()->orderBy('id');

            return response()->streamDownload(
                function () use ($query, $districtName) {
                    // Remove time and memory limits for large data extraction
                    if (function_exists('set_time_limit')) {
                        @set_time_limit(0);
                    }
                    @ini_set('memory_limit', '1024M');
                    if (function_exists('apache_setenv')) {
                        @apache_setenv('no-gzip', '1');
                    }
                    @ini_set('zlib.output_compression', 'Off');

                    // Clear any existing output buffers
                    while (ob_get_level() > 0) {
                        ob_end_clean();
                    }

                    $handle = fopen('php://output', 'w');

                    // UTF-8 BOM for Microsoft Excel compatibility
                    fwrite($handle, "\xEF\xBB\xBF");

                    // Title and Column Headers
                    fputcsv($handle, ['APY Data Prep Report — ' . $districtName . ' — Generated: ' . date('d-m-Y H:i:s')]);
                    fputcsv($handle, ['Sl. No.', 'ID', 'Member Name']);

                    $idx = 0;
                    // Use PostgreSQL unbuffered cursor - memory footprint stays flat < 15MB
                    foreach ($query->cursor() as $row) {
                        $idx++;
                        fputcsv($handle, [
                            $idx,
                            $row->id ?? 'N/A',
                            $row->member_name ?? 'N/A',
                        ]);

                        // Flush stream to network socket every 2000 rows
                        if ($idx % 2000 === 0) {
                            fflush($handle);
                        }
                    }

                    fclose($handle);
                },
                $filename,
                [
                    'Content-Type'        => 'text/csv; charset=UTF-8',
                    'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                    'Pragma'              => 'no-cache',
                    'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
                    'Expires'             => '0',
                ]
            );
        } catch (\Throwable $e) {
            Log::error('ApyDataPrepViewer CSV export failed: ' . $e->getMessage(), ['exception' => $e]);
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'CSV export failed: ' . $e->getMessage()]);
        }
    }

    public function render()
    {
        $data = collect();

        if (!empty($this->selectedDistrict)) {
            try {
                $query = $this->buildQuery();

                // Compute count only on filter change; reuse on subsequent page clicks
                if ($this->totalCount === null) {
                    $this->totalCount = (int) (clone $query)->count();
                }

                $page  = (int) (method_exists($this, 'getPage') ? $this->getPage() : 1);
                $limit = (int) $this->perPage;
                $offset = (int) max(0, ($page - 1) * $limit);

                $rows = $query->orderBy('id')->offset($offset)->limit($limit)->get();

                $data = new \Illuminate\Pagination\LengthAwarePaginator(
                    $rows->map(fn($r) => (array) $r)->toArray(),
                    $this->totalCount,
                    $limit,
                    $page,
                    ['path' => request()->url(), 'query' => request()->query()]
                );
            } catch (\Throwable $e) {
                Log::warning('ApyDataPrepViewer render error: ' . $e->getMessage());
            }
        } else {
            $this->totalCount = 0;
        }

        return view('livewire.cross-check.apy-data-prep-viewer', [
            'rows'      => $data,
            'districts' => $this->districts,
        ]);
    }
}
