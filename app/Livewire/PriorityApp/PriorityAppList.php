<?php

namespace App\Livewire\PriorityApp;

use App\Services\PriorityApp\PriorityAppService;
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
    public array $selectedFamilyIds = [];
    public bool $selectAll = false;

    // Action Modal state
    public bool $showActionModal = false;
    public string $actionType = 'Verified'; // 'Verified' or 'Rejected'
    public string $remarks = '';

    // Preview Modal state
    public bool $showPreviewModal = false;
    public array $previewData = [];
    public bool $loadingPreview = false;

    protected PriorityAppService $priorityAppService;

    public function boot(PriorityAppService $priorityAppService)
    {
        $this->priorityAppService = $priorityAppService;
    }

    public function mount()
    {
        $this->activeTab = 'under_submitted';
    }

    #[On('filtersApplied')]
    public function filtersApplied(array $filters): void
    {
        $this->filters = $filters;
        $this->resetPage();
        $this->resetSelection();
    }

    public function updatedActiveTab()
    {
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

    public function updatedSelectAll($value)
    {
        if ($value) {
            $currentPageItems = $this->priorityAppService
                ->getApplicationsQuery($this->activeTab, array_merge($this->filters, ['search' => $this->search]))
                ->paginate($this->perPage);

            $this->selectedFamilyIds = collect($currentPageItems->items())
                ->pluck('family_id')
                ->map(fn($id) => (string) $id)
                ->toArray();
        } else {
            $this->selectedFamilyIds = [];
        }
    }

    public function resetSelection()
    {
        $this->selectedFamilyIds = [];
        $this->selectAll = false;
        $this->actionType = 'Verified';
        $this->remarks = '';
    }

    /**
     * Open Action Modal for selected items.
     */
    public function openActionModal(?string $singleFamilyId = null)
    {
        if ($singleFamilyId) {
            $this->selectedFamilyIds = [$singleFamilyId];
        }

        if (empty($this->selectedFamilyIds)) {
            $this->dispatch('toastr', [
                'type' => 'warning',
                'message' => 'Please select at least one application.',
            ]);
            return;
        }

        $this->actionType = 'Verified';
        $this->remarks = '';
        $this->showActionModal = true;
    }

    /**
     * Submit action in Action Modal.
     */
    public function submitAction()
    {
        $this->validate([
            'actionType' => 'required|in:Verified,Rejected',
            'remarks' => 'required|string|min:3|max:1000',
        ], [
            'actionType.required' => 'Please select an action option (Verified or Rejected).',
            'remarks.required' => 'Please enter remarks for this action.',
            'remarks.min' => 'Remarks must be at least 3 characters.',
        ]);

        $res = $this->priorityAppService->processTabAction(
            $this->activeTab,
            $this->selectedFamilyIds,
            $this->actionType,
            $this->remarks
        );

        if ($res['success']) {
            $this->dispatch('toastr', [
                'type' => 'success',
                'message' => $res['message'],
            ]);
            $this->showActionModal = false;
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
     * Open Preview Modal for a specific application.
     */
    public function viewDetails(string $familyId, ?int $lgdDistrictCode = null)
    {
        $this->loadingPreview = true;
        $this->showPreviewModal = true;
        $this->previewData = [];

        $data = $this->priorityAppService->getApplicationPreviewData($familyId, $lgdDistrictCode);
        $this->previewData = $data;
        $this->loadingPreview = false;
    }

    public function render()
    {
        $queryFilters = array_merge($this->filters, ['search' => $this->search]);
        $applications = $this->priorityAppService
            ->getApplicationsQuery($this->activeTab, $queryFilters)
            ->paginate($this->perPage);

        $tabCounts = $this->priorityAppService->getTabCounts($this->filters);
        $tabMap = PriorityAppService::getTabRoleMap();

        return view('livewire.priority-app.priority-app-list', [
            'applications' => $applications,
            'tabCounts' => $tabCounts,
            'tabMap' => $tabMap,
        ]);
    }
}
