<?php

namespace App\Livewire\VisualDashboard;

use App\Services\VisualDashboardService;
use Livewire\Component;

class DistrictPortlet extends Component
{
    // -----------------------------------------------------------------------
    // Public Livewire state — synced automatically to Blade & Alpine
    // -----------------------------------------------------------------------

    /** @var array<string, array{district_name:string,total:int,verified:int,approved:int,rejected:int}> */
    public array $districtData = [];

    /** @var array{total:int,verified:int,approved:int,rejected:int} */
    public array $grandTotals = ['total' => 0, 'verified' => 0, 'approved' => 0, 'rejected' => 0];

    /** Currently selected district LGD code (null = none) */
    public ?string $selectedDistrictCode = null;

    /** Metrics for the currently selected district */
    public array $selectedMetrics = [];

    // -----------------------------------------------------------------------
    // Lifecycle
    // -----------------------------------------------------------------------

    public function mount(VisualDashboardService $service): void
    {
        $this->loadData($service);
    }

    // -----------------------------------------------------------------------
    // Livewire Actions
    // -----------------------------------------------------------------------

    /**
     * Select a district by its LGD code.
     * Toggling the same district clears selection.
     */
    public function selectDistrict(string $code): void
    {
        $codeStr = (string) $code;
        $codeInt = (int) $code;

        if ((string) $this->selectedDistrictCode === $codeStr) {
            $this->clearSelection();
            return;
        }

        $this->selectedDistrictCode = $codeStr;
        $this->selectedMetrics     = $this->districtData[$codeStr]
                                  ?? $this->districtData[$codeInt]
                                  ?? [
                                      'district_name' => 'DISTRICT ' . $codeStr,
                                      'total'         => 0,
                                      'verified'      => 0,
                                      'approved'      => 0,
                                      'rejected'      => 0,
                                  ];
    }

    /** Clear the currently selected district. */
    public function clearSelection(): void
    {
        $this->selectedDistrictCode = null;
        $this->selectedMetrics      = [];
    }

    /** Force-refresh district data (bypasses cache). */
    public function refresh(VisualDashboardService $service): void
    {
        $this->loadData($service, true);

        if ($this->selectedDistrictCode) {
            $codeStr = (string) $this->selectedDistrictCode;
            $codeInt = (int) $this->selectedDistrictCode;
            $this->selectedMetrics = $this->districtData[$codeStr] ?? $this->districtData[$codeInt] ?? $this->selectedMetrics;
        }
    }

    // -----------------------------------------------------------------------
    // Render
    // -----------------------------------------------------------------------

    public function render()
    {
        return view('livewire.visual-dashboard.district-portlet');
    }

    // -----------------------------------------------------------------------
    // Private helpers
    // -----------------------------------------------------------------------

    private function loadData(VisualDashboardService $service, bool $forceRefresh = false): void
    {
        $this->districtData = $service->getDistrictMetrics($forceRefresh);
        $this->grandTotals  = $service->calculateGrandTotals($this->districtData);
    }
}
