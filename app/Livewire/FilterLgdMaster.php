<?php

namespace App\Livewire;

use App\Models\Block;
use App\Models\Subdivision;
use Livewire\Component;
use App\Models\District;
use App\Models\Municipality;
use Illuminate\Support\Facades\Crypt;

class FilterLgdMaster extends Component
{
    public $districts = [], $blocks = [], $urbanbodys = [], $gps = [], $wards = [], $subdivisions = [];
    public $selectedDistrict, $selectedRuralurban, $selectedBlockurban, $selectedGpWard, $selectedSubdivision;
    public array $filter_condition = [];
    public $button_show;
    public $entry_by_filter = false;
    public $entry_by = 'All';
    public $show_date_range = 0;
    public $date_type = null;
    public $filter_date = null;
    public $show_approval_at = 0;
    public $approval_date_type = null;
    public $approval_filter_date = null;
    public $min_date = '2026-06-05';
    public $max_date = null;
    /** Optional session key passed by parent pages to persist/restore the chosen LGD filter. */
    public $session_key = null;
    public $visible = [
        'district_dropdown' => 0,
        'rural_urban_dropdown' => 0,
        'subdivision_dropdown' => 0,
        'block_dropdown' => 0,
        'gp_ward_dropdown' => 0,
    ];
    protected $listeners = [
        'resetChildFilters' => 'resetFilters',
    ];

    public function mount($button_show = null, $entry_by_filter = false, $session_key = null, $show_date_range = 0, $min_date = '2026-06-05', $max_date = null, $show_approval_at = 0, $show_approval_date_range = 0)
    {
        $select_lgd = session('lgd_session');
        $this->button_show    = $button_show;
        $this->entry_by_filter = $entry_by_filter;
        $this->session_key    = $session_key;
        $has_session_district = !empty($select_lgd['district_id']);
        if ($has_session_district) {
            $this->show_date_range = 0;
            $this->show_approval_at = 0;
        } else {
            $this->show_date_range = $show_date_range;
            $this->show_approval_at = $show_approval_at || $show_approval_date_range;
        }
        $this->min_date       = $min_date ?? '2026-06-05';
        $this->max_date       = $max_date ?? date('Y-m-d');

        $login_type = null;
        if (!empty($select_lgd['office_type_id'])) {
            try {
                $login_type = Crypt::decryptString($select_lgd['office_type_id']);
            } catch (\Exception $e) {
                // Ignore
            }
        }

        if (!empty($select_lgd['district_id'])) {
            try {
                $this->filter_condition['district_id'] = Crypt::decryptString($select_lgd['district_id']);
            } catch (\Exception $e) {
            }
        }

        if (!empty($select_lgd['block_id'])) {
            try {
                $this->filter_condition['block_id'] = Crypt::decryptString($select_lgd['block_id']);
            } catch (\Exception $e) {
            }
        }

        if (!empty($select_lgd['subdivision_id'])) {
            try {
                $this->filter_condition['subdivision_id'] = Crypt::decryptString($select_lgd['subdivision_id']);
            } catch (\Exception $e) {
            }
        }

        if ($login_type === '151' || !in_array($login_type, ['152', '153', '154'])) {
            $this->visible['district_dropdown'] = 1;
            $this->visible['rural_urban_dropdown'] = 1;
            $this->visible['subdivision_dropdown'] = 0;
            $this->visible['block_dropdown'] = 1;
            $this->visible['gp_ward_dropdown'] = 1;
            $this->districts = District::all();
        }
        if ($login_type === '152') {
            $this->visible['rural_urban_dropdown'] = 1;
            $this->visible['subdivision_dropdown'] = 0;
            $this->visible['block_dropdown'] = 1;
            $this->visible['gp_ward_dropdown'] = 1;
            $this->selectedDistrict = $this->filter_condition['district_id'];
        }
        if ($login_type === '153') {
            $this->visible['gp_ward_dropdown'] = 1;
            $this->selectedRuralurban = 2;
            if (!empty($this->filter_condition['district_id'])) {
                $this->selectedDistrict = $this->filter_condition['district_id'];
            }
            $this->selectedBlockurban = $this->filter_condition['block_id'] ?? null;
            $this->loadGpOrWard();
        }
        if ($login_type === '154') {
            $this->visible['subdivision_dropdown'] = 0;
            $this->visible['block_dropdown'] = 1;
            $this->visible['gp_ward_dropdown'] = 1;
            $this->selectedDistrict = $this->filter_condition['district_id'];
            $this->selectedRuralurban = 1;
            $this->selectedSubdivision = $this->filter_condition['subdivision_id'];
            $this->loadDistrictSubdivisions();
            $this->loadMunicipalities();
        }

        // ── Restore previously chosen LGD filter from the dedicated session key ──
        // This makes the dropdowns reflect what the user had selected before
        // navigating away to process an application.
        if ($this->session_key) {
            $saved = session($this->session_key);
            if (!empty($saved)) {
                $this->selectedDistrict    = $saved['district_id']    ?? null;
                $this->selectedRuralurban  = $saved['rural_urban']    ?? null;
                $this->selectedSubdivision = $saved['subdivision_id'] ?? null;
                $this->selectedBlockurban  = $saved['blockurban']     ?? null;
                $this->selectedGpWard      = $saved['gp_ward']        ?? null;

                // Re-load dependent dropdown data so the options render correctly.
                // Only show subdivision_dropdown if the login context permits
                // Rural/Urban switching — block-level users (login_type 153) are
                // locked to Rural and must never see the subdivision dropdown.
                if ($this->selectedRuralurban == 1 && $this->visible['rural_urban_dropdown'] == 1) {
                    $this->visible['subdivision_dropdown'] = 1;
                    $this->loadDistrictSubdivisions();
                    if ($this->selectedSubdivision) {
                        $this->loadMunicipalities();
                    }
                } elseif ($this->selectedRuralurban == 2) {
                    $this->loadBlocks();
                }
                if ($this->selectedBlockurban) {
                    $this->loadGpOrWard();
                }
            }
        }
    }
    public function loadDistrictSubdivisions()
    {
        if ($this->selectedDistrict && $this->selectedRuralurban == 1) {
            $district = District::find($this->selectedDistrict);
            if ($district) {
                $this->subdivisions = $district->subdivisions;
            }
        }
    }
    public function loadBlocks()
    {
        if ($this->selectedDistrict && $this->selectedRuralurban == 2) {
            $district = District::find($this->selectedDistrict);
            if ($district) {
                $this->blocks = $district->blocks;
            }
        }
    }
    public function loadMunicipalities()
    {
        if ($this->selectedSubdivision && $this->selectedRuralurban == 1) {
            $subdivision = Subdivision::find($this->selectedSubdivision);
            if ($subdivision) {
                $this->urbanbodys = $subdivision->municipalities;
            }
        }
    }
    public function loadGpOrWard()
    {
        if ($this->selectedBlockurban && $this->selectedRuralurban) {
            if ($this->selectedRuralurban == 1) {
                $municipality = Municipality::find($this->selectedBlockurban);
                if ($municipality) {
                    $this->wards = $municipality->wards;
                }
            } elseif ($this->selectedRuralurban == 2) {
                $block = Block::find($this->selectedBlockurban);
                if ($block) {
                    $this->gps = $block->panchayats;
                }
            }
        }
    }
    public function updatedSelectedDistrict()
    {
        $this->selectedRuralurban = null;
        $this->selectedSubdivision = null;
        $this->selectedBlockurban = null;
        $this->selectedGpWard = null;
        $this->blocks = [];
        $this->urbanbodys = [];
        $this->subdivisions = [];

        // $this->dispatch('filtersApplied', [
        //     'district_id' => $this->selectedDistrict,
        //     'rural_urban' => null,
        //     'subdivision_id' => null,
        //     'blockurban' => null,
        //     'gp_ward' => null,
        // ]);
    }

    public function updatedSelectedRuralurban()
    {
        $this->selectedSubdivision = null;
        $this->selectedBlockurban = null;
        $this->selectedGpWard = null;
        $this->blocks = [];
        $this->urbanbodys = [];
        $this->subdivisions = [];
        if ($this->selectedRuralurban == 1) {
            $this->visible['subdivision_dropdown'] = 1;
            $this->loadDistrictSubdivisions();
        } elseif ($this->selectedRuralurban == 2) {
            $this->visible['subdivision_dropdown'] = 0;
            $this->loadBlocks();
        } else {
            $this->visible['subdivision_dropdown'] = 0;
        }

        // $this->dispatch('filtersApplied', [
        //     'district_id' => $this->selectedDistrict,
        //     'rural_urban' => $this->selectedRuralurban,
        //     'subdivision_id' => null,
        //     'blockurban' => null,
        //     'gp_ward' => null,
        // ]);
    }

    public function updatedSelectedSubdivision()
    {
        $this->selectedBlockurban = null;
        $this->selectedGpWard = null;
        $this->urbanbodys = [];
        $this->gps = [];
        $this->wards = [];
        $this->loadMunicipalities();

        // $this->dispatch('filtersApplied', [
        //     'district_id' => $this->selectedDistrict,
        //     'rural_urban' => $this->selectedRuralurban,
        //     'subdivision_id' => $this->selectedSubdivision,
        //     'blockurban' => null,
        //     'gp_ward' => null,
        // ]);
    }

    public function updatedSelectedBlockurban()
    {
        $this->selectedGpWard = null;
        $this->gps = [];
        $this->wards = [];
        $this->loadGpOrWard();

        // $this->dispatch('filtersApplied', [
        //     'district_id' => $this->selectedDistrict,
        //     'rural_urban' => $this->selectedRuralurban,
        //     'subdivision_id' => $this->selectedSubdivision,
        //     'blockurban' => $this->selectedBlockurban,
        //     'gp_ward' => null,
        // ]);
    }

    public function updatedFilterDate($value)
    {
        if (!empty($value)) {
            $parts = explode('-', $value);
            if (isset($parts[0]) && strlen($parts[0]) > 4) {
                $parts[0] = substr($parts[0], 0, 4);
                $this->filter_date = implode('-', $parts);
            }
        }
    }

    public function updatedApprovalFilterDate($value)
    {
        if (!empty($value)) {
            $parts = explode('-', $value);
            if (isset($parts[0]) && strlen($parts[0]) > 4) {
                $parts[0] = substr($parts[0], 0, 4);
                $this->approval_filter_date = implode('-', $parts);
            }
        }
    }

    public function applyFilters()
    {
        $this->resetErrorBag();

        if (!empty($this->filter_date) && empty($this->date_type)) {
            $msg = 'Please select Date Condition (After Date or Before Date).';
            $this->addError('date_type', $msg);
            $this->dispatch('toastr', ['type' => 'error', 'message' => $msg]);
            $this->dispatch('hideLoader');
            return;
        }

        if (!empty($this->date_type) && empty($this->filter_date)) {
            $msg = 'Please select a valid Date.';
            $this->addError('filter_date', $msg);
            $this->dispatch('toastr', ['type' => 'error', 'message' => $msg]);
            $this->dispatch('hideLoader');
            return;
        }

        if (!empty($this->filter_date)) {
            $minDate = $this->min_date ?? '2026-06-05';
            $maxDate = $this->max_date ?? date('Y-m-d');

            $timestamp = strtotime($this->filter_date);
            if ($timestamp === false || strlen((string)$this->filter_date) > 10) {
                $msg = 'Invalid date format. Please select a valid date.';
                $this->addError('filter_date', $msg);
                $this->dispatch('toastr', ['type' => 'error', 'message' => $msg]);
                $this->dispatch('hideLoader');
                return;
            }

            if ($this->filter_date < $minDate) {
                $msg = 'Date cannot be before ' . date('d-m-Y', strtotime($minDate)) . '.';
                $this->addError('filter_date', $msg);
                $this->dispatch('toastr', ['type' => 'error', 'message' => $msg]);
                $this->dispatch('hideLoader');
                return;
            }

            if ($this->filter_date > $maxDate) {
                $msg = 'Date cannot be a future date. Maximum allowed date is ' . date('d-m-Y', strtotime($maxDate)) . '.';
                $this->addError('filter_date', $msg);
                $this->dispatch('toastr', ['type' => 'error', 'message' => $msg]);
                $this->dispatch('hideLoader');
                return;
            }
        }

        if (!empty($this->approval_filter_date) && empty($this->approval_date_type)) {
            $msg = 'Please select Approval Date Condition (After Date or Before Date).';
            $this->addError('approval_date_type', $msg);
            $this->dispatch('toastr', ['type' => 'error', 'message' => $msg]);
            $this->dispatch('hideLoader');
            return;
        }

        if (!empty($this->approval_date_type) && empty($this->approval_filter_date)) {
            $msg = 'Please select a valid Approval Date.';
            $this->addError('approval_filter_date', $msg);
            $this->dispatch('toastr', ['type' => 'error', 'message' => $msg]);
            $this->dispatch('hideLoader');
            return;
        }

        if (!empty($this->approval_filter_date)) {
            $minDate = $this->min_date ?? '2026-06-05';
            $maxDate = $this->max_date ?? date('Y-m-d');

            $timestamp = strtotime($this->approval_filter_date);
            if ($timestamp === false || strlen((string)$this->approval_filter_date) > 10) {
                $msg = 'Invalid approval date format. Please select a valid date.';
                $this->addError('approval_filter_date', $msg);
                $this->dispatch('toastr', ['type' => 'error', 'message' => $msg]);
                $this->dispatch('hideLoader');
                return;
            }

            if ($this->approval_filter_date < $minDate) {
                $msg = 'Approval Date cannot be before ' . date('d-m-Y', strtotime($minDate)) . '.';
                $this->addError('approval_filter_date', $msg);
                $this->dispatch('toastr', ['type' => 'error', 'message' => $msg]);
                $this->dispatch('hideLoader');
                return;
            }

            if ($this->approval_filter_date > $maxDate) {
                $msg = 'Approval Date cannot be a future date. Maximum allowed date is ' . date('d-m-Y', strtotime($maxDate)) . '.';
                $this->addError('approval_filter_date', $msg);
                $this->dispatch('toastr', ['type' => 'error', 'message' => $msg]);
                $this->dispatch('hideLoader');
                return;
            }
        }

        $this->dispatch('filtersApplied', [
            'district_id'          => $this->selectedDistrict,
            'rural_urban'          => $this->selectedRuralurban,
            'subdivision_id'       => $this->selectedSubdivision,
            'blockurban'           => $this->selectedBlockurban,
            'gp_ward'              => $this->selectedGpWard,
            'entry_by'             => $this->entry_by,
            'date_type'            => $this->date_type,
            'filter_date'          => $this->filter_date,
            'approval_date_type'   => $this->approval_date_type,
            'approval_filter_date' => $this->approval_filter_date,
        ]);

        $this->dispatch('hideLoader');
    }

    public function resetFilters()
    {
        $this->resetErrorBag();
        $this->selectedDistrict = null;
        $this->selectedRuralurban = null;
        $this->selectedSubdivision = null;
        $this->selectedBlockurban = null;
        $this->selectedGpWard = null;
        $this->date_type = null;
        $this->filter_date = null;
        $this->approval_date_type = null;
        $this->approval_filter_date = null;
        $this->blocks = [];
        $this->urbanbodys = [];
        $this->subdivisions = [];
        $this->gps = [];
        $this->wards = [];
        $this->districts = [];

        $this->visible = [
            'district_dropdown' => 0,
            'rural_urban_dropdown' => 0,
            'subdivision_dropdown' => 0,
            'block_dropdown' => 0,
            'gp_ward_dropdown' => 0,
        ];

        $select_lgd = session('lgd_session');

        $login_type = null;
        if (!empty($select_lgd['office_type_id'])) {
            try {
                $login_type = Crypt::decryptString($select_lgd['office_type_id']);
            } catch (\Exception $e) {
            }
        }

        if ($login_type === '151' || !in_array($login_type, ['152', '153', '154'])) {
            $this->visible['district_dropdown'] = 1;
            $this->visible['rural_urban_dropdown'] = 1;
            $this->visible['subdivision_dropdown'] = 0;
            $this->visible['block_dropdown'] = 1;
            $this->visible['gp_ward_dropdown'] = 1;
            $this->districts = District::all();
        }
        if ($login_type === '152') {
            $this->visible['rural_urban_dropdown'] = 1;
            $this->visible['subdivision_dropdown'] = 0;
            $this->visible['block_dropdown'] = 1;
            $this->visible['gp_ward_dropdown'] = 1;
            if (!empty($this->filter_condition['district_id'])) {
                $this->selectedDistrict = $this->filter_condition['district_id'];
            }
        }
        if ($login_type === '153') {
            $this->visible['gp_ward_dropdown'] = 1;
            $this->selectedRuralurban = 2;
            if (!empty($this->filter_condition['district_id'])) {
                $this->selectedDistrict = $this->filter_condition['district_id'];
            }
            if (!empty($this->filter_condition['block_id'])) {
                $this->selectedBlockurban = $this->filter_condition['block_id'];
            }
            $this->loadGpOrWard();
        }
        if ($login_type === '154') {
            $this->visible['subdivision_dropdown'] = 0;
            $this->visible['block_dropdown'] = 1;
            $this->visible['gp_ward_dropdown'] = 1;
            if (!empty($this->filter_condition['district_id'])) {
                $this->selectedDistrict = $this->filter_condition['district_id'];
            }
            $this->selectedRuralurban = 1;
            if (!empty($this->filter_condition['subdivision_id'])) {
                $this->selectedSubdivision = $this->filter_condition['subdivision_id'];
            }
            $this->loadDistrictSubdivisions();
            $this->loadMunicipalities();
        }

        $this->entry_by = 'All';

        // Dispatch with session-restored values so child tables keep the session-based
        // location filter (district / block / subdivision) after a reset.
        $this->dispatch('filtersApplied', [
            'district_id'          => $this->selectedDistrict    ?? null,
            'rural_urban'          => $this->selectedRuralurban  ?? null,
            'subdivision_id'       => $this->selectedSubdivision ?? null,
            'blockurban'           => $this->selectedBlockurban  ?? null,
            'gp_ward'              => null,
            'entry_by'             => 'All',
            'date_type'            => null,
            'filter_date'          => null,
            'approval_date_type'   => null,
            'approval_filter_date' => null,
            'is_reset'             => true,
        ]);
    }

    public function updatedSelectedGpWard()
    {
        // Auto-search logic removed as per user request to rely on manual search button
        /*
        $user = auth()->user();

        $stage = $this->stage ?? null;

        if (!$stage) {
            if ($user->hasAnyRole(['Verifier', 'Delegated Verifier'])) {
                $stage = 'verifier';
            } elseif ($user->hasAnyRole(['Approver', 'Delegated Approver'])) {
                $stage = 'approver';
            }
        }

        if ($stage == 'verifier' || $stage == 'approver') {
            $this->dispatch('filtersApplied', [
                'district_id'    => $this->selectedDistrict,
                'rural_urban'    => $this->selectedRuralurban,
                'subdivision_id' => $this->selectedSubdivision,
                'blockurban'     => $this->selectedBlockurban,
                'gp_ward'        => $this->selectedGpWard,
            ]);
        }
        */
    }




    public function render()
    {
        return view('livewire.filter-lgd-master');
    }
}
