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

    public array $districts = [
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

    public int $totalCount = 0;

    public function updatingSelectedDistrict()
    {
        $this->resetPage();
        $this->searchQuery = '';
    }

    public function updatingSearchQuery()
    {
        $this->resetPage();
    }

    public function updatingPerPage()
    {
        $this->resetPage();
    }

    protected function buildQuery()
    {
        $query = DB::connection($this->connRead)
            ->table($this->tableName)
            ->select('id', 'member_name')
            ->where('is_sent', true);

        if (!empty($this->selectedDistrict)) {
            $query->where('lgd_district_code', (int)$this->selectedDistrict);
        }

        if (!empty(trim($this->searchQuery))) {
            $q = trim($this->searchQuery);
            $query->where(function ($sub) use ($q) {
                $sub->where('member_name', 'ILIKE', "%{$q}%")
                    ->orWhereRaw('id::text ILIKE ?', ["%{$q}%"]);
            });
        }

        return $query;
    }

    public function downloadCsv()
    {
        if (empty($this->selectedDistrict)) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Please select a district first.']);
            return;
        }

        try {
            $items = $this->buildQuery()->orderBy('id')->get();

            $districtName = $this->districts[(int)$this->selectedDistrict] ?? 'District_' . $this->selectedDistrict;
            $filename = 'apy_data_prep_' . str_replace(' ', '_', $districtName) . '_' . date('Ymd_His') . '.csv';

            $headers = [
                'Content-Type'        => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Pragma'              => 'no-cache',
                'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
                'Expires'             => '0',
            ];

            $callback = function () use ($items, $districtName) {
                $handle = fopen('php://output', 'w');
                // UTF-8 BOM for Excel compatibility
                fwrite($handle, "\xEF\xBB\xBF");
                fputcsv($handle, ['APY Data Prep Report — ' . $districtName . ' — Generated: ' . date('d-m-Y H:i:s')]);
                fputcsv($handle, ['Sl. No.', 'ID', 'Member Name']);
                foreach ($items as $idx => $row) {
                    fputcsv($handle, [
                        $idx + 1,
                        $row->id ?? 'N/A',
                        $row->member_name ?? 'N/A',
                    ]);
                }
                fclose($handle);
            };

            return response()->stream($callback, 200, $headers);
        } catch (\Throwable $e) {
            Log::error('ApyDataPrepViewer CSV export failed: ' . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'CSV export failed: ' . $e->getMessage()]);
        }
    }

    public function render()
    {
        $data = collect();
        $this->totalCount = 0;

        if (!empty($this->selectedDistrict)) {
            try {
                $query = $this->buildQuery();
                $this->totalCount = (clone $query)->count();

                $page  = (int) (method_exists($this, 'getPage') ? $this->getPage() : 1);
                $limit = (int) $this->perPage;
                $offset = (int) max(0, ($page - 1) * $limit);

                $rows = $query->orderBy('id')->offset($offset)->limit($limit)->get();
                $data = $rows;

                $data = new \Illuminate\Pagination\LengthAwarePaginator(
                    $rows->map(fn($r) => (array)$r)->toArray(),
                    $this->totalCount,
                    $limit,
                    $page,
                    ['path' => request()->url(), 'query' => request()->query()]
                );
            } catch (\Throwable $e) {
                Log::warning('ApyDataPrepViewer render error: ' . $e->getMessage());
            }
        }

        return view('livewire.cross-check.apy-data-prep-viewer', [
            'rows' => $data,
        ]);
    }
}
