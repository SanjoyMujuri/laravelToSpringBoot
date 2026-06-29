<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\Crypt;

class FilterLgdMasterOld extends Component
{
    public $districts = [], $blocks = [], $urbanbodys = [], $gps = [], $wards = [], $subdivisions = [];
    public $selectedDistrict, $selectedRuralurban, $selectedBlockurban, $selectedGpWard, $selectedSubdivision;
    public array $filter_condition = [];
    public $button_show;
    public $entry_by_filter = false;
    public $entry_by = 'All';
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

    public function mount($button_show = null, $entry_by_filter = false)
    {
        $select_lgd = session('lgd_session');
        $this->button_show = $button_show;
        $this->entry_by_filter = $entry_by_filter;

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
            } catch (\Exception $e) {}
        }

        if (!empty($select_lgd['block_id'])) {
            try {
                $this->filter_condition['block_id'] = Crypt::decryptString($select_lgd['block_id']);
            } catch (\Exception $e) {}
        }

        if (!empty($select_lgd['subdivision_id'])) {
            try {
                $this->filter_condition['subdivision_id'] = Crypt::decryptString($select_lgd['subdivision_id']);
            } catch (\Exception $e) {}
        }

        if ($login_type === '151' || !in_array($login_type, ['152', '153', '154'])) {
            $this->visible['district_dropdown'] = 1;
            $this->visible['rural_urban_dropdown'] = 1;
            $this->visible['subdivision_dropdown'] = 0;
            $this->visible['block_dropdown'] = 1;
            $this->visible['gp_ward_dropdown'] = 1;
            $this->districts = $this->getJsData('districts.js');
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
            $this->selectedBlockurban = $this->filter_condition['block_id'];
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
    }
    public function loadDistrictSubdivisions()
    {
        if ($this->selectedDistrict && $this->selectedRuralurban == 1) {
            $this->subdivisions = $this->getJsData('subdistricts.js')
                ->where('district_code', $this->selectedDistrict)
                ->values();
        }
    }
    public function loadBlocks()
    {
        if ($this->selectedDistrict && $this->selectedRuralurban == 2) {
            $this->blocks = $this->getJsData('blocks.js')
                ->where('district_code', $this->selectedDistrict)
                ->values();
        }
    }
    public function loadMunicipalities()
    {
        if ($this->selectedSubdivision && $this->selectedRuralurban == 1) {
            $this->urbanbodys = $this->getJsData('ulbs.js')
                ->where('sub_district_code', $this->selectedSubdivision)
                ->values();
        }
    }
    public function loadGpOrWard()
    {
        if ($this->selectedBlockurban && $this->selectedRuralurban) {
            if ($this->selectedRuralurban == 1) {
                $this->wards = $this->getJsData('ulb_wards.js')
                    ->where('urban_body_code', $this->selectedBlockurban)
                    ->values();
            } elseif ($this->selectedRuralurban == 2) {
                $this->gps = $this->getJsData('gps.js')
                    ->where('block_code', $this->selectedBlockurban)
                    ->values();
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

    public function applyFilters()
    {
        $this->dispatch('filtersApplied', [
            'district_id'    => $this->selectedDistrict,
            'rural_urban'    => $this->selectedRuralurban,
            'subdivision_id' => $this->selectedSubdivision,
            'blockurban'     => $this->selectedBlockurban,
            'gp_ward'        => $this->selectedGpWard,
            'entry_by'       => $this->entry_by,
        ]);
        
        $this->dispatch('hideLoader');
    }

    public function resetFilters()
    {
        // dd('ok');
        $this->selectedDistrict = null;
        $this->selectedRuralurban = null;
        $this->selectedSubdivision = null;
        $this->selectedBlockurban = null;
        $this->selectedGpWard = null;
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
            } catch (\Exception $e) {}
        }

        if ($login_type === '151' || !in_array($login_type, ['152', '153', '154'])) {
            $this->visible['district_dropdown'] = 1;
            $this->visible['rural_urban_dropdown'] = 1;
            $this->visible['subdivision_dropdown'] = 0;
            $this->visible['block_dropdown'] = 1;
            $this->visible['gp_ward_dropdown'] = 1;
            $this->districts = $this->getJsData('districts.js');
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
            'district_id'    => $this->selectedDistrict    ?? null,
            'rural_urban'    => $this->selectedRuralurban  ?? null,
            'subdivision_id' => $this->selectedSubdivision ?? null,
            'blockurban'     => $this->selectedBlockurban  ?? null,
            'gp_ward'        => null,
            'entry_by'       => 'All',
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

    private function getJsData($filename)
    {
        return cache()->rememberForever('masterdata_' . $filename, function () use ($filename) {
            $path = public_path('js/master-data/' . $filename);
            if (!file_exists($path)) {
                return collect();
            }
            $content = file_get_contents($path);
            
            $start = strpos($content, '[');
            $end = strrpos($content, ']');
            if ($start !== false && $end !== false) {
                $jsonStr = substr($content, $start, $end - $start + 1);
                
                // Quote the unquoted keys (like district_code, id, text, etc.)
                $jsonStr = preg_replace('/([{,]\s*)([a-zA-Z0-9_]+)(\s*:)/', '$1"$2"$3', $jsonStr);
                
                // Remove trailing commas to make it valid JSON
                $jsonStr = preg_replace('/,\s*([}\]])/', '$1', $jsonStr);
                
                $data = collect(json_decode($jsonStr, false));
                
                // Map the necessary fields once before caching so it's extremely fast and simple
                return $data->map(function ($item) {
                    $item->name = $item->text ?? null;
                    $item->lgd_code = $item->id ?? null;
                    return $item;
                })->values();
            }
            
            return collect();
        });
    }
}
