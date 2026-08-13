<?php

namespace App\Livewire\AcMapMaster;

use App\Facades\ZoneDB;
use App\Models\AcMapMaster;
use App\Models\Block;
use App\Models\District;
use App\Models\Municipality;
use App\Models\Panchayat;
use App\Models\Subdivision;
use App\Models\Ward;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Livewire\Component;
use Livewire\WithPagination;

class AcMapMasterIndex extends Component
{
    use WithPagination;

    /**
     * Get read database connection name for ORM queries.
     */
    private function getReadConnection(): string
    {
        return 'psql_conRead';
    }

    /**
     * Get write database connection name for ORM updates/inserts.
     */
    private function getWriteConnection(): string
    {
        return 'psql_conWrite';
    }

    // Filters received from FilterLgdMaster
    public $district_id = null;
    public $rural_urban = null;
    public $subdivision_id = null;
    public $blockurban = null; // block_id (rural) or municipality_id (urban)
    public $gp_ward = null;    // panchayat lgd_code/id (rural) or ward_id (urban)

    // Form selection for Assembly Constituency mapping
    public $selected_ac_id = null;

    // Table search & filters
    public $search = '';
    public $filter_ac_id = null;
    public $perPage = 15;

    // Edit modal state
    public $editing_id = null;
    public $edit_ac_id = null;
    public $showEditModal = false;

    // Listeners
    protected $listeners = [
        'filtersApplied' => 'onFiltersApplied',
        'resetChildFilters' => 'resetFilters',
    ];

    public function mount()
    {
        $select_lgd = session('lgd_session');

        if (!empty($select_lgd['district_id'])) {
            try {
                $this->district_id = (int) Crypt::decryptString($select_lgd['district_id']);
            } catch (\Exception $e) {
            }
        }

        if (!empty($select_lgd['block_id'])) {
            try {
                $this->blockurban = (int) Crypt::decryptString($select_lgd['block_id']);
                $this->rural_urban = 2;
                $this->selectedBlocks = [(string) $this->blockurban];
            } catch (\Exception $e) {
            }
        }

        if (!empty($select_lgd['subdivision_id'])) {
            try {
                $this->subdivision_id = (int) Crypt::decryptString($select_lgd['subdivision_id']);
                $this->rural_urban = 1;
                $this->selectedSubdivisions = [(string) $this->subdivision_id];
            } catch (\Exception $e) {
            }
        }
    }

    /**
     * Parse master-data file (assemblies.js) to retrieve assembly list.
     */
    public function getAssembliesProperty()
    {
        return $this->getMasterDataArray('assemblies.js', 'assemblies');
    }

    /**
     * Get assemblies keyed by ID for quick lookup.
     */
    public function getAssembliesMapProperty()
    {
        $map = [];
        foreach ($this->assemblies as $ac) {
            $map[$ac['id']] = $ac['text'] ?? ('AC #' . $ac['id']);
        }
        return $map;
    }

    /**
     * Helper to parse JavaScript array files from public/js/master-data/
     */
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

    public function getSelectedDistrictNameProperty()
    {
        if (!$this->district_id)
            return null;
        $connRead = $this->getReadConnection();
        $d = District::on($connRead)->find($this->district_id);
        return $d ? $d->name : null;
    }

    public function getSelectedSubdivisionNameProperty()
    {
        if ($this->rural_urban != 1)
            return null;
        $connRead = $this->getReadConnection();
        if (!empty($this->selectedSubdivisions)) {
            $names = Subdivision::on($connRead)->whereIn('id', $this->selectedSubdivisions)->pluck('name')->toArray();
            if (count($names) > 0) {
                return implode(', ', $names);
            }
        }
        if (!$this->subdivision_id)
            return null;
        $s = Subdivision::on($connRead)->find($this->subdivision_id);
        return $s ? $s->name : null;
    }

    public function getSelectedBlockNameProperty()
    {
        if ($this->rural_urban != 2)
            return null;
        $connRead = $this->getReadConnection();
        if (!empty($this->selectedBlocks)) {
            $names = Block::on($connRead)->whereIn('id', $this->selectedBlocks)->pluck('name')->toArray();
            if (count($names) > 0) {
                return implode(', ', $names);
            }
        }
        if (!$this->blockurban)
            return null;
        $b = Block::on($connRead)->find($this->blockurban);
        return $b ? $b->name : null;
    }

    public function getSelectedMunicipalityNameProperty()
    {
        if ($this->rural_urban != 1)
            return null;
        $connRead = $this->getReadConnection();
        if (!empty($this->selectedMunicipalities)) {
            $names = Municipality::on($connRead)->whereIn('id', $this->selectedMunicipalities)->pluck('name')->toArray();
            if (count($names) > 0) {
                return implode(', ', $names);
            }
        }
        if (!$this->blockurban)
            return null;
        $m = Municipality::on($connRead)->find($this->blockurban);
        return $m ? $m->name : null;
    }

    public function getSelectedGpNameProperty()
    {
        if ($this->rural_urban != 2)
            return null;
        $connRead = $this->getReadConnection();
        if (!empty($this->selectedGps)) {
            $names = Panchayat::on($connRead)->whereIn('lgd_code', $this->selectedGps)->orWhereIn('id', $this->selectedGps)->pluck('name')->toArray();
            if (count($names) > 3) {
                return count($names) . ' Gram Panchayats Selected (' . implode(', ', array_slice($names, 0, 3)) . '...)';
            } elseif (count($names) > 0) {
                return implode(', ', $names);
            }
        }
        if (!$this->gp_ward)
            return null;
        $gp = Panchayat::on($connRead)->where('lgd_code', $this->gp_ward)->orWhere('id', $this->gp_ward)->first();
        return $gp ? $gp->name : null;
    }

    public function getSelectedWardNameProperty()
    {
        if ($this->rural_urban != 1)
            return null;
        $connRead = $this->getReadConnection();
        if (!empty($this->selectedWards)) {
            $names = Ward::on($connRead)->whereIn('id', $this->selectedWards)->pluck('name')->toArray();
            if (count($names) > 0) {
                return implode(', ', $names);
            }
        }
        if (!$this->gp_ward)
            return null;
        $w = Ward::on($connRead)->find($this->gp_ward);
        return $w ? $w->name : null;
    }

    // Multi-selection arrays from FilterLgdMasterAC
    public array $selectedSubdivisions = [];
    public array $selectedBlocks = [];
    public array $selectedMunicipalities = [];
    public array $selectedGps = [];
    public array $selectedWards = [];

    /**
     * Handler for filtersApplied event from FilterLgdMasterAC
     */
    public function onFiltersApplied($filters)
    {
        $this->district_id = $filters['district_id'] ?? null;
        $this->rural_urban = $filters['rural_urban'] ?? null;
        $this->subdivision_id = $filters['subdivision_id'] ?? null;
        $this->blockurban = $filters['blockurban'] ?? null;
        $this->gp_ward = $filters['gp_ward'] ?? null;

        $this->selectedSubdivisions = $filters['selectedSubdivisions'] ?? [];
        $this->selectedBlocks = $filters['selectedBlocks'] ?? [];
        $this->selectedMunicipalities = $filters['selectedMunicipalities'] ?? [];
        $this->selectedGps = $filters['selectedGps'] ?? [];
        $this->selectedWards = $filters['selectedWards'] ?? [];

        if (!empty($filters['is_reset'])) {
            $this->selected_ac_id = null;
            $this->filter_ac_id = null;
            $this->search = '';
        }

        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->district_id = null;
        $this->rural_urban = null;
        $this->subdivision_id = null;
        $this->blockurban = null;
        $this->gp_ward = null;
        $this->selectedSubdivisions = [];
        $this->selectedBlocks = [];
        $this->selectedMunicipalities = [];
        $this->selectedGps = [];
        $this->selectedWards = [];
        $this->selected_ac_id = null;
        $this->filter_ac_id = null;
        $this->search = '';
        $this->resetPage();
    }

    /**
     * Save / Map selected LGD boundary (single or bulk multi-select) to chosen AC ID
     */
    public function saveMapping()
    {
        $this->resetErrorBag();

        if (empty($this->district_id)) {
            $this->addError('district_id', 'District is required. Please select a District in the filter bar.');
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Please select a District.']);
            return;
        }

        if (empty($this->rural_urban)) {
            $this->addError('rural_urban', 'Rural / Urban selection is required.');
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Please select Rural / Urban.']);
            return;
        }

        if (empty($this->selected_ac_id)) {
            $this->addError('selected_ac_id', 'Please select an Assembly Constituency.');
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Please select an Assembly Constituency.']);
            return;
        }

        $districtId = (int) $this->district_id;
        $ruralUrban = (int) $this->rural_urban;
        $acId = (int) $this->selected_ac_id;

        $savedCount = 0;

        try {
            $connRead = $this->getReadConnection();

            if ($ruralUrban == 2) {
                // Rural mapping: block_id and panchayat_id are both required
                $blocks = !empty($this->selectedBlocks) ? $this->selectedBlocks : ($this->blockurban ? [$this->blockurban] : []);
                if (empty($blocks)) {
                    $this->addError('blockurban', 'At least one Block is required for Rural mapping.');
                    $this->dispatch('toastr', ['type' => 'error', 'message' => 'Please select at least one Block.']);
                    return;
                }

                $allSelectedGps = !empty($this->selectedGps) ? $this->selectedGps : ($this->gp_ward ? [$this->gp_ward] : []);
                if (empty($allSelectedGps)) {
                    $this->addError('gp_ward', 'At least one Gram Panchayat is required for Rural mapping.');
                    $this->dispatch('toastr', ['type' => 'error', 'message' => 'Please select at least one Gram Panchayat.']);
                    return;
                }

                // Group selected GPs by their block_id so each block only gets
                // mapped to its own panchayats — not every GP from all blocks.
                $gpsByBlock = Panchayat::on($connRead)->where(function ($q) use ($allSelectedGps) {
                        $q->whereIn('lgd_code', $allSelectedGps)
                          ->orWhereIn('id', $allSelectedGps);
                    })
                    ->get()
                    ->groupBy('block_id')
                    ->map(fn($group) => $group->pluck('id')->toArray())
                    ->toArray();

                foreach ($blocks as $bId) {
                    $blockId = (int) $bId;

                    // Only use panchayats that actually belong to this block
                    $blockGps = $gpsByBlock[$blockId] ?? [];
                    if (empty($blockGps)) {
                        continue; // skip — no GPs selected for this block
                    }

                    foreach ($blockGps as $panchayatId) {
                        AcMapMaster::createOrUpdateWithLog([
                            'district_id'  => $districtId,
                            'rural_urban'  => 2,
                            'block_id'     => $blockId,
                            'panchayat_id' => (int) $panchayatId,
                        ], $acId);
                        $savedCount++;
                    }
                }
            } elseif ($ruralUrban == 1) {
                // Urban mapping: sub_division_id, municipality_id, and ward_id are all required
                $subdivisions = !empty($this->selectedSubdivisions) ? $this->selectedSubdivisions : ($this->subdivision_id ? [$this->subdivision_id] : []);
                if (empty($subdivisions)) {
                    $this->addError('subdivision_id', 'Subdivision is required for Urban mapping.');
                    $this->dispatch('toastr', ['type' => 'error', 'message' => 'Please select Subdivision.']);
                    return;
                }

                $municipalities = !empty($this->selectedMunicipalities) ? $this->selectedMunicipalities : ($this->blockurban ? [$this->blockurban] : []);
                if (empty($municipalities)) {
                    $this->addError('blockurban', 'At least one Municipality is required for Urban mapping.');
                    $this->dispatch('toastr', ['type' => 'error', 'message' => 'Please select Municipality.']);
                    return;
                }

                $allSelectedWards = !empty($this->selectedWards) ? $this->selectedWards : ($this->gp_ward ? [$this->gp_ward] : []);
                if (empty($allSelectedWards)) {
                    $this->addError('gp_ward', 'At least one Ward is required for Urban mapping.');
                    $this->dispatch('toastr', ['type' => 'error', 'message' => 'Please select at least one Ward.']);
                    return;
                }

                // Group selected wards by their municipality_id so each municipality
                // only gets mapped to its own wards — not every ward from all municipalities.
                $wardsByMunicipality = Ward::on($connRead)->whereIn('id', $allSelectedWards)
                    ->get()
                    ->groupBy('municipality_id')
                    ->map(fn($group) => $group->pluck('id')->toArray())
                    ->toArray();

                foreach ($subdivisions as $subId) {
                    $subDivisionId = (int) $subId;
                    foreach ($municipalities as $muniId) {
                        $municipalityId = (int) $muniId;

                        // Only use wards that actually belong to this municipality
                        $muniWards = $wardsByMunicipality[$municipalityId] ?? [];
                        if (empty($muniWards)) {
                            continue; // skip — no wards selected for this municipality
                        }

                        foreach ($muniWards as $wardId) {
                            AcMapMaster::createOrUpdateWithLog([
                                'district_id'     => $districtId,
                                'rural_urban'     => 1,
                                'sub_division_id' => $subDivisionId,
                                'municipality_id' => $municipalityId,
                                'ward_id'         => (int) $wardId,
                            ], $acId);
                            $savedCount++;
                        }
                    }
                }
            }

            $msg = $savedCount > 1
                ? "{$savedCount} Assembly Constituency mappings saved successfully in bulk!"
                : "Assembly Constituency mapping saved successfully!";

            $this->dispatch('toastr', ['type' => 'success', 'message' => $msg]);
            $this->selected_ac_id = null;
            $this->resetPage();
        } catch (QueryException $e) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'A mapping already exists for one of the selected LGD boundary combinations.']);
        } catch (\Exception $e) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Error saving mapping: ' . $e->getMessage()]);
        }
    }

    /**
     * Open Edit Modal
     */
    public function openEditModal($id)
    {
        $connRead = $this->getReadConnection();
        $mapping = AcMapMaster::on($connRead)->find($id);
        if ($mapping) {
            $this->editing_id = $mapping->id;
            $this->edit_ac_id = $mapping->ac_id;
            $this->showEditModal = true;
        }
    }

    /**
     * Save Edit Modal Changes
     */
    public function updateMapping()
    {
        if (!$this->editing_id || !$this->edit_ac_id) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Please select an Assembly Constituency.']);
            return;
        }

        $connRead = $this->getReadConnection();
        $mapping = AcMapMaster::on($connRead)->find($this->editing_id);
        if ($mapping) {
            $mapping->setConnection($this->getWriteConnection());
            $userId = Auth::id() ?? session('user_id');
            $newAcId = (int) $this->edit_ac_id;

            $logs = $mapping->operation_log ?? [];
            $logs[] = [
                'timestamp' => now()->toDateTimeString(),
                'user_id' => $userId,
                'action' => 'UPDATE',
                'previous_ac_id' => $mapping->ac_id,
                'ac_id' => $newAcId,
            ];

            $mapping->ac_id = $newAcId;
            $mapping->updated_by = $userId;
            $mapping->operation_log = $logs;
            $mapping->save();

            $this->dispatch('toastr', ['type' => 'success', 'message' => 'Assembly mapping updated successfully!']);
            $this->showEditModal = false;
            $this->editing_id = null;
            $this->edit_ac_id = null;
        }
    }


    public function render()
    {
        $connRead = $this->getReadConnection();
        $query = AcMapMaster::on($connRead)->with(['district', 'block', 'panchayat', 'subdivision', 'municipality', 'ward']);

        // Apply LGD filters
        if (!empty($this->district_id)) {
            $query->where('district_id', $this->district_id);
        }
        if (!empty($this->rural_urban)) {
            $query->where('rural_urban', $this->rural_urban);

            if ($this->rural_urban == 2) {
                // Rural filters
                if (!empty($this->selectedBlocks)) {
                    $query->whereIn('block_id', $this->selectedBlocks);
                } elseif (!empty($this->blockurban)) {
                    $query->where('block_id', $this->blockurban);
                }

                if (!empty($this->selectedGps)) {
                    $panchayatIds = Panchayat::on($connRead)->whereIn('lgd_code', $this->selectedGps)
                        ->orWhereIn('id', $this->selectedGps)
                        ->pluck('id')
                        ->toArray();
                    if (!empty($panchayatIds)) {
                        $query->whereIn('panchayat_id', $panchayatIds);
                    }
                } elseif (!empty($this->gp_ward)) {
                    $panchayat = Panchayat::on($connRead)->where('lgd_code', $this->gp_ward)->orWhere('id', $this->gp_ward)->first();
                    if ($panchayat) {
                        $query->where('panchayat_id', $panchayat->id);
                    } else {
                        $query->where('panchayat_id', $this->gp_ward);
                    }
                }
            } elseif ($this->rural_urban == 1) {
                // Urban filters
                if (!empty($this->selectedSubdivisions)) {
                    $query->whereIn('sub_division_id', $this->selectedSubdivisions);
                } elseif (!empty($this->subdivision_id)) {
                    $query->where('sub_division_id', $this->subdivision_id);
                }

                if (!empty($this->selectedMunicipalities)) {
                    $query->whereIn('municipality_id', $this->selectedMunicipalities);
                } elseif (!empty($this->blockurban)) {
                    $query->where('municipality_id', $this->blockurban);
                }

                if (!empty($this->selectedWards)) {
                    $query->whereIn('ward_id', $this->selectedWards);
                } elseif (!empty($this->gp_ward)) {
                    $query->where('ward_id', $this->gp_ward);
                }
            }
        }

        // Apply Assembly filter
        if (!empty($this->filter_ac_id)) {
            $query->where('ac_id', $this->filter_ac_id);
        }

        // Apply text search across relations
        if (!empty(trim($this->search))) {
            $searchTerm = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->whereHas('district', function ($dq) use ($searchTerm) {
                    $dq->where('name', 'ilike', $searchTerm);
                })
                    ->orWhereHas('block', function ($bq) use ($searchTerm) {
                        $bq->where('name', 'ilike', $searchTerm);
                    })
                    ->orWhereHas('panchayat', function ($pq) use ($searchTerm) {
                        $pq->where('name', 'ilike', $searchTerm);
                    })
                    ->orWhereHas('subdivision', function ($sq) use ($searchTerm) {
                        $sq->where('name', 'ilike', $searchTerm);
                    })
                    ->orWhereHas('municipality', function ($mq) use ($searchTerm) {
                        $mq->where('name', 'ilike', $searchTerm);
                    })
                    ->orWhereHas('ward', function ($wq) use ($searchTerm) {
                        $wq->where('name', 'ilike', $searchTerm);
                    });
            });
        }

        $mappings = $query->orderBy('id', 'desc')->paginate($this->perPage);
        $assemblies = $this->assemblies;
        $assembliesMap = $this->assembliesMap;

        return view('livewire.ac-map-master.ac-map-master-index', [
            'mappings' => $mappings,
            'assemblies' => $assemblies,
            'assembliesMap' => $assembliesMap,
        ]);
    }
}
