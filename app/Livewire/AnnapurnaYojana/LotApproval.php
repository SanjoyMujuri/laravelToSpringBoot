<?php

namespace App\Livewire\AnnapurnaYojana;

use App\Facades\ZoneDB;
use App\Models\District;
use App\Models\Panchayat;
use App\Models\Ward;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use App\Models\Municipality;
use App\Models\Block;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;

use Livewire\Attributes\On;

class LotApproval extends Component
{
    use WithPagination;

    public $district_id = null;
    public $district_lgd_code = null;

    public $selected_lot_no = null;
    public $selected_lot_master = null;

    // Filter fields from cascading dropdown
    public $local_body_code = null;
    public $selected_gp_ward = null;
    public $is_searched = false;

    public $search_local_body_code = null;
    public $search_selected_gp_ward = null;

    public $processing_lot_no = null;

    public $searchAadhaar = '';

    // Preview Modal fields
    public $previewModalOpen = false;
    public $previewFamilyId = null;
    public $previewFormData = [];
    public $previewMembers = [];
    public $previewAppSerialDisplay = '';
    public $previewHofName = '';
    public $previewDate = '';
    public $rejectRemarks = '';

    public $connRead = null;
    public $connWrite = null;
    public $conn = null;
    public $show_all_pending = false;

    public function mount()
    {
        // Resolve approver session
        $select_lgd = session('lgd_session');
        if (empty($select_lgd)) {
            session()->flash('error', 'Session expired or invalid.');
            return redirect()->route('login');
        }

        if (!empty($select_lgd['district_id'])) {
            $this->district_id = (int) Crypt::decryptString($select_lgd['district_id']);
            $this->district_lgd_code = $this->district_id;
        }

        // $this->conn = ZoneDB::getReadConnection($this->district_id);
        // $this->connWrite = ZoneDB::getWriteConnection($this->district_id);
        $this->connRead = 'psql_conRead';
        $this->connWrite = 'psql_conWrite';
    }

    public function selectLot($lotNo)
    {
        $this->selected_lot_no = $lotNo;
        // $this->conn = ZoneDB::getReadConnection($this->district_id);

        $this->selected_lot_master = DB::connection($this->connRead)->table('cross_check.ay_lot_master')
            ->where('lgd_district_code', $this->district_id)
            ->where('lot_no', $lotNo)
            ->first();
    }

    public function closeLotDetails()
    {
        $this->selected_lot_no = null;
        $this->selected_lot_master = null;
    }

    public function approveLot($lotNo = null)
    {
        $targetLot = $lotNo ?: $this->selected_lot_no;
        if (empty($targetLot)) {
            return;
        }

        // $this->connWrite = ZoneDB::getWriteConnection($this->district_id);

        DB::connection($this->connWrite)->beginTransaction();
        try {
            // Update lot master to status 2 (Approved by Approver)
            DB::connection($this->connWrite)->table('cross_check.ay_lot_master')
                ->where('lgd_district_code', $this->district_id)
                ->where('lot_no', $targetLot)
                ->update([
                    'lot_status' => 2,                   
                    'approved_by' => Auth::id(),
                    'approved_at' => now(),

                ]);
            DB::connection($this->connWrite)->table('cross_check.ay_lot_details')
                ->where('lgd_district_code', $this->district_id)
                ->where('lot_no', $targetLot)
                ->update([
                    'approved_by' => Auth::id(),
                    'approved_at' => now(),
                ]);

            // Retrieve member ids in the lot
            /* 
            $memberIds = DB::connection('pgsql')->table('temp_payment.ay_lot_details')
                ->where('lot_no', $targetLot)
                ->where('rejected_for_payment', false)
                ->pluck('id')->toArray();

            if (!empty($memberIds)) {
                // Update original family members
                DB::connection($this->connWrite)->table('dbt_apy.family_members')
                    ->whereIn('id', $memberIds)
                    ->where('lgd_district_code', $this->district_lgd_code) // Partition pruning
                    ->update([
                        'next_level_role_id' => 30, // Approved
                        'application_status' => 'APPROVED',
                        'approval_datetime' => now(),
                        'approved_by' => Auth::id()
                    ]);
            }
            */
            DB::connection($this->connWrite)->commit();
            $this->dispatch('toastr', ['type' => 'success', 'message' => 'Lot ' . $targetLot . ' approved successfully.']);
            if ($lotNo == null) {
                $this->closeLotDetails();
            }
            $this->processing_lot_no = null;
            return redirect()->route('ay-lot-approval');
        } catch (\Exception $e) {
            dd($e);
            DB::connection($this->connWrite)->rollBack();
            Log::error('Lot approval error: ' . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Error approving lot: ' . $e->getMessage()]);
        }
    }
    public function rejectLot($lotNo = null)
    {
        $targetLot = $lotNo ?: $this->selected_lot_no;
        if (empty($targetLot)) {
            return;
        }

        $this->validate([
            'rejectRemarks' => 'required|min:3'
        ], [
            'rejectRemarks.required' => 'Remarks are required for rejecting the lot.'
        ]);

        // $this->connWrite = ZoneDB::getWriteConnection($this->district_id);
        DB::connection($this->connWrite)->beginTransaction();
        try {
            // Update lot master to status 3 (Rejected by Approver)
            DB::connection($this->connWrite)->table('cross_check.ay_lot_master')
                ->where('lgd_district_code', $this->district_id)
                ->where('lot_no', $targetLot)
                ->update([
                    'lot_status' => -3,
                    'approved_by' => Auth::id(),
                    'approved_at' => now(),
                    'approver_remarks' => $this->rejectRemarks,
                ]);

            // $memberIds = DB::connection($this->connWrite)->table('temp_payment.ay_lot_details')
            //     ->where('lgd_district_code', $this->district_id)
            //     ->where('lot_no', $targetLot)
            //     ->pluck('member_id')
            //     ->toArray();

            // if (!empty($memberIds)) {
            //     DB::connection($this->connWrite)->table('dbt_apy.family_members')
            //         ->whereIn('id', $memberIds)
            //         ->where('lgd_district_code', $this->district_lgd_code)
            //         ->update([
            //             'is_migrate_ay' => 0,
            //         ]);
            // }


            // Retrieve member ids in the lot
            /*
            $memberIds = DB::connection('pgsql')->table('temp_payment.ay_lot_details')
                ->where('lot_no', $targetLot)
                ->pluck('id')->toArray();

            if (!empty($memberIds)) {
                // Revert original family members back to pending (role 10)
                DB::connection($this->connWrite)->table('dbt_apy.family_members')
                    ->whereIn('id', $memberIds)
                    ->where('lgd_district_code', $this->district_lgd_code) // Partition pruning
                    ->update([
                        'next_level_role_id' => 10, // Back to pending
                        'application_status' => 'REJECTED_APPROVER',
                        'approval_datetime' => now(),
                    ]);
            }

            // Delete lot details records for this lot so they can be re-lot-generated later
            DB::connection('pgsql')->table('temp_payment.ay_lot_details')
                ->where('lot_no', $targetLot)
                ->delete();
            */
            DB::connection($this->connWrite)->commit();
            $this->rejectRemarks = ''; // reset
            $this->dispatch('toastr', ['type' => 'success', 'message' => 'Lot ' . $targetLot . ' has been rejected.']);
            $this->dispatch('close-reject-lot-modal');
            
            if ($lotNo == null) {
                $this->closeLotDetails();
            }
            $this->processing_lot_no = null;
        } catch (\Exception $e) {
            dd($e);
            DB::connection($this->connWrite)->rollBack();
            Log::error('Lot rejection error: ' . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Error rejecting lot: ' . $e->getMessage()]);
        }
    }
    #[On('filtersApplied')]
    public function filtersApplied(array $filters): void
    {
        $this->district_id = !empty($filters['district_id']) ? $filters['district_id'] : $this->district_lgd_code;
        $this->local_body_code = !empty($filters['blockurban']) ? $filters['blockurban'] : null;
        $this->selected_gp_ward = !empty($filters['gp_ward']) ? $filters['gp_ward'] : null;

        // When child filters are reset, this will be called with nulls.
    }
    public function searchLots()
    {
        $this->validate([
            'district_id'      => 'required',
            'local_body_code'  => 'required',
            'selected_gp_ward' => 'required',
        ], [
            'district_id.required'      => 'Please select a District.',
            'local_body_code.required'  => 'Please select a Block/Municipality.',
            'selected_gp_ward.required' => 'Please select GP/Ward.',
        ]);

        $this->search_local_body_code = $this->local_body_code;
        $this->search_selected_gp_ward = $this->selected_gp_ward;
        $this->resetPage();
        $this->is_searched = true;
        $this->show_all_pending = false;
    }
    public function viewAllPendingLots()
    {
        $this->show_all_pending = true;
        $this->is_searched = false;
        $this->search_local_body_code = null;
        $this->search_selected_gp_ward = null;
        $this->resetPage();
    }
    public function clearFilters()
    {
        $this->dispatch('resetChildFilters');
        $this->search_local_body_code = null;
        $this->search_selected_gp_ward = null;
        $this->resetPage();
        $this->is_searched = false;
        $this->show_all_pending = false;
    }

    public function searchAadhaarList()
    {
        $this->resetErrorBag('searchAadhaar');
        if (strlen(trim($this->searchAadhaar)) !== 12) {
            $this->addError('searchAadhaar', 'Please enter a valid 12-digit Aadhaar number.');
            return;
        }
        $this->resetPage();
    }

    public function resetSearchAadhaar()
    {
        $this->resetErrorBag('searchAadhaar');
        $this->searchAadhaar = '';
        $this->resetPage();
    }

    public function toggleRejectMember($id, $reject)
    {
        $is_update_status = $reject == true ? -1 : 1;

        if ($reject) {
            $this->validate([
                'rejectRemarks' => 'required|min:3'
            ], [
                'rejectRemarks.required' => 'Remarks are required for rejection.'
            ]);
        }

        DB::connection($this->connWrite)->table('cross_check.ay_lot_details')
            ->where('lgd_district_code', $this->district_id)
            ->where('member_id', $id)
            ->where('lot_no', $this->selected_lot_no)
            ->update([
                'detail_status' => $is_update_status,
                'approver_remarks' => $reject ? $this->rejectRemarks : null,
            ]);

        // Keep ben_count accurate
        $acceptedCount = DB::connection($this->connRead)->table('cross_check.ay_lot_details')
            ->where('lgd_district_code', $this->district_id)
            ->where('lot_no', $this->selected_lot_no)
            ->where('detail_status', 1)
            ->count();

        DB::connection($this->connWrite)->table('cross_check.ay_lot_master')
            ->where('lgd_district_code', $this->district_id)
            ->where('lot_no', $this->selected_lot_no)
            ->update(['ben_count' => $acceptedCount,]);

        if (is_array($this->selected_lot_master)) {
            $this->selected_lot_master['ben_count'] = $acceptedCount;
        } elseif (is_object($this->selected_lot_master)) {
            $this->selected_lot_master->ben_count = $acceptedCount;
        }

        $this->rejectRemarks = ''; // reset
        $this->dispatch('toastr', ['type' => 'success', 'message' => $is_update_status == -1 ? 'Member marked for rejection.' : 'Member rejection undone.']);
        $this->dispatch('close-reject-modal');
    }

    // ── Application Preview and PDF download ────────────────────────────────

    public function preview($familyId, $districtCode)
    {
        try {
            $data = $this->getApplicationDataForPdf($familyId, $districtCode);
            if (!$data) {
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);
                return;
            }

            $this->previewFamilyId = $familyId;
            $this->previewFormData = $data['formData'];
            $this->previewMembers = $data['mappedMembers'];
            $this->previewAppSerialDisplay = $data['appSerialDisplay'];
            $this->previewHofName = $data['hofName'];
            $this->previewDate = $data['submittedDate'];
            $this->previewModalOpen = true;
        } catch (\Exception $e) {
            Log::error('Preview error: ' . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to load preview: ' . $e->getMessage()]);
        }
    }

    public function downloadApplication($familyId, $districtCode = null)
    {
        try {
            $districtCode = $districtCode ?: $this->district_lgd_code;
            $data = $this->getApplicationDataForPdf($familyId, $districtCode);
            if (!$data) {
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);
                return;
            }

            $payload = \App\Helpers\PdfReceiptHelper::generatePdfPayload($data['formData'], $data['mappedMembers']);
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.annapurna-application-receipt', [
                'hofHtml' => $payload['hofHtml'],
                'addressHtml' => $payload['addressHtml'],
                'otherDetailsHtml' => $payload['otherDetailsHtml'],
                'members' => $payload['members'],
                'submittedAppId' => $data['appSerialDisplay'],
                'submittedHofName' => $data['hofName'],
                'submittedDate' => $data['submittedDate'],
            ]);

            return response()->streamDownload(function () use ($pdf) {
                echo $pdf->output();
            }, 'Application_Receipt_' . $data['appSerialDisplay'] . '.pdf');
        } catch (\Exception $e) {
            Log::error('Download error: ' . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to download PDF: ' . $e->getMessage()]);
        }
    }

    private function getApplicationDataForPdf($familyId, $districtCode)
    {
        $this->conn = ZoneDB::getReadConnection($this->district_id);

        $family = DB::connection($this->conn)->table('dbt_apy.families')
            ->where('lgd_district_code', $districtCode)
            ->where('id', $familyId)
            ->first();

        if (!$family) {
            return null;
        }

        $members = DB::connection($this->conn)->table('dbt_apy.family_members')
            ->where('lgd_district_code', $districtCode)
            ->where('family_id', $familyId)
            ->where('is_deleted', false)
            ->get();

        $hof = collect($members)->firstWhere('is_hof', true);
        $otherMembers = collect($members)->where('is_hof', false)->values()->all();
        $formData = (array) $family;

        $addressData = \App\Helpers\PdfReceiptHelper::parseAddress($family->address ?? '');
        $formData = array_merge($formData, $addressData);
        $formData['district_id'] = $family->lgd_district_code ?? null;
        $formData['blockurban'] = (($family->area_type ?? '') === 'URBAN') ? ($family->ulb ?? null) : ($family->lgd_block_mc_code ?? null);
        $formData['gpward'] = $family->lgd_gp_ward_code ?? null;

        $ekycDataMap = [];
        foreach ($members as $m) {
            if (!empty($m->aadhaar_no)) {
                $ekycDataMap[$m->aadhaar_no] = [
                    'name_as_aadhar' => $m->name_as_per_aadhaar ?? null,
                    'gender_as_aadhar' => $m->gender_as_per_aadhaar ?? null,
                    'dob_as_aadhar' => $m->date_of_birth_as_per_aadhaar ?? null,
                    'data_status' => null,
                ];
            }
        }

        $allMemberIds = collect($members)->pluck('id')->toArray();
        $docsMap = [];
        if (!empty($allMemberIds)) {
            $docs = DB::connection($this->conn)->table('dbt_apy.family_member_documents')
                ->where('lgd_district_code', $districtCode)
                ->whereIn('family_member_id', $allMemberIds)
                ->where('is_deleted', false)
                ->select(['family_member_id', 'doc_type_id', 'response_id'])
                ->get();
            foreach ($docs as $doc) {
                $docsMap[$doc->family_member_id][$doc->doc_type_id] = $doc->response_id;
            }
        }

        if ($hof) {
            $hofData = $this->mapHofData($hof, $family, $this->conn);
            $formData = array_merge($formData, $hofData);
            $formData['name_as_aadhar'] = $ekycDataMap[$hof->aadhaar_no]['name_as_aadhar'] ?? null;
            $formData['gender_as_aadhar'] = $ekycDataMap[$hof->aadhaar_no]['gender_as_aadhar'] ?? null;
            $formData['dob_as_aadhar'] = $ekycDataMap[$hof->aadhaar_no]['dob_as_aadhar'] ?? null;
            $formData['ekyc_data_status'] = $ekycDataMap[$hof->aadhaar_no]['data_status'] ?? null;

            $formData['aadhaar_doc'] = $docsMap[$hof->id][1050] ?? ($docsMap[$hof->id][101] ?? null);
            $formData['epic_doc'] = $docsMap[$hof->id][102] ?? null;
            $formData['disability_doc'] = $docsMap[$hof->id][123] ?? null;
        }

        $mappedMembers = $this->mapMembersData($otherMembers, $districtCode, $ekycDataMap, $docsMap, $this->conn);

        $appSerialDisplay = $family->tmp_application_id ?? 'N/A';
        if (!empty($family->app_serial)) {
            $distCodePadded = str_pad($family->created_by_dist_code ?? 0, 3, '0', STR_PAD_LEFT);
            $appSerialDisplay = $distCodePadded . $family->app_serial;
        }

        $districtsList = collect($this->getMasterDataArray('districts.js', 'districts'));
        $blocksList = collect(array_merge($this->getMasterDataArray('blocks.js', 'blocks'), $this->getMasterDataArray('ulbs.js', 'ulbs')));
        $gpsList = collect(array_merge($this->getMasterDataArray('gps.js', 'gps'), $this->getMasterDataArray('ulb_wards.js', 'ulb_wards')));
        $assembliesList = collect($this->getMasterDataArray('assemblies.js', 'assemblies'));

        $formData['district_id'] = data_get($districtsList->firstWhere('id', $formData['district_id']), 'text', $formData['district_id']);
        $formData['blockurban'] = data_get($blocksList->firstWhere('id', $formData['blockurban']), 'text', $formData['blockurban']);
        $formData['gpward'] = data_get($gpsList->firstWhere('id', $formData['gpward']), 'text', $formData['gpward']);
        $formData['hof_assembly_constituency'] = data_get($assembliesList->firstWhere('id', $formData['hof_assembly_constituency']), 'text', $formData['hof_assembly_constituency']);

        return [
            'formData' => $formData,
            'mappedMembers' => $mappedMembers,
            'appSerialDisplay' => $appSerialDisplay,
            'hofName' => $hof->member_name ?? 'N/A',
            'submittedDate' => \Carbon\Carbon::parse($family->created_at)->format('d-M-Y h:i A'),
        ];
    }

    private function mapHofData($hof, $family, $conn)
    {
        $blankToNull = fn($val) => ($val === '' || $val === null) ? null : $val;

        $data = [
            'hof_name' => $blankToNull($hof->member_name ?? null),
            'hof_dob' => $blankToNull($hof->date_of_birth ?? null),
            'hof_gender' => $blankToNull($hof->gender ?? null),
            'hof_aadhaar' => $blankToNull($hof->aadhaar_no ?? null),
            'contact_no' => $blankToNull($hof->mobile_no ?? null),
            'category' => $blankToNull($hof->social_category ?? null),
            'religion' => $blankToNull($hof->religion ?? null),
            'hof_physical_disability' => ($hof->is_disabled ?? false) ? 'Yes' : 'No',
            'hof_physical_disability_percentage' => $blankToNull($hof->disability_percentage ?? null),
            'hof_physical_disability_cert_no' => $blankToNull($hof->disability_cert_no ?? null),
            'hof_applying_for_ay' => ($hof->applying_for_annapurna_bhandar ?? false) ? 'Yes' : 'No',
            'hof_epic_no' => $blankToNull($hof->epic_no ?? null),
            'hof_assembly_constituency' => $blankToNull($hof->assembly_constituency_no ?? null),
            'hof_part_no' => $blankToNull($hof->part_no ?? null),
            'hof_literate_status' => $blankToNull($hof->literacy_status === 'Literate' ? ($hof->highest_educational_qualifications ?? 'Literate') : $hof->literacy_status),
            'pays_tax' => is_null($hof->pays_income_or_professional_tax) ? null : ($hof->pays_income_or_professional_tax ? 'Yes' : 'No'),
            'total_annual_income' => $blankToNull($family->total_annual_family_income ?? null),
            'has_pan_card' => is_null($hof->has_pan_card) ? null : ($hof->has_pan_card ? 'Yes' : 'No'),
            'hof_pan_no' => $blankToNull($hof->pan_no ?? null),
            'has_pucca_rooms' => ($hof->has_three_pucca_rooms ?? false) ? 'Yes' : 'No',
            'owns_land' => ($hof->owns_land ?? false) ? 'Yes' : 'No',
            'land_size_decimals' => $blankToNull($hof->landholding_size_decimals ?? null),
            'owns_4_wheeler' => ($hof->has_four_wheeler ?? false) ? 'Yes' : 'No',
            'num_vehicles' => $blankToNull($hof->vehicle_count ?? null),
            'has_health_insurance' => ($hof->has_health_insurance ?? false) ? 'Yes' : 'No',
            'health_insurance_type' => $blankToNull($hof->health_insurance_type ?? null),
            'swasthya_sathi_urn' => $blankToNull($hof->insurance_no ?? null),
            'has_digital_ration_card' => ($hof->has_digital_ration_card || !empty($hof->digital_ration_card_no)) ? 'Yes' : 'No',
            'ration_card_type' => $blankToNull($hof->digital_ration_card_type ?? null),
            'hof_ration_card_id' => $blankToNull($hof->digital_ration_card_no ?? null),
            'has_constitutional_post' => ($hof->holds_constitutional_post ?? false) ? 'Yes' : 'No',
            'has_gst_reg' => ($hof->is_registered_gst ?? false) ? 'Yes' : 'No',
            'gstin' => $blankToNull($hof->gstin ?? null),
            'hof_caa_applied' => (!empty($hof->caa_application_status) && $hof->caa_application_status !== 'Not Applicable') ? 'Yes' : 'No',
            'hof_sir_tribunal_pending' => in_array($hof->sir2026tribunal_status ?? '', ['Yes', 'No', 'Not Applicable']) ? $hof->sir2026tribunal_status : null,
            'hof_employment_nature' => '—',
            'hof_dbt_benefits' => 'No',
        ];

        $hofEmp = DB::connection($conn)->table('dbt_apy.member_employment_natures')
            ->where('lgd_district_code', $family->lgd_district_code)
            ->where('family_member_id', $hof->id)
            ->where('is_deleted', false)
            ->first();
        if ($hofEmp) {
            $natures = [];
            $empNatureCols = [
                'government_sector' => 'Government Sector',
                'private_sector' => 'Salaried in Private',
                'formal_self_employed' => 'Formal Sector Self-Employed',
                'part_time' => 'Part-time job',
                'informal_self_employed' => 'Informal Sector Self-Employed',
                'migrant_labourer' => 'Migrant Labourer',
                'unemployed' => 'Unemployed',
                'others' => 'Others',
            ];
            foreach ($empNatureCols as $col => $label) {
                if (!empty($hofEmp->$col)) {
                    $natures[] = $label;
                }
            }
            if (!empty($natures)) {
                $data['hof_employment_nature'] = implode(', ', $natures);
            }
        }

        $hofSchemes = DB::connection($conn)->table('dbt_apy.member_govt_schemes')
            ->where('lgd_district_code', $family->lgd_district_code)
            ->where('family_member_id', $hof->id)
            ->where('is_deleted', 0)
            ->get();
        if ($hofSchemes->isNotEmpty()) {
            $schemesArr = [];
            foreach ($hofSchemes as $hs) {
                if (!empty($hs->scheme_name)) {
                    $optOutStr = ($hs->opt_out ?? false) ? 'Yes' : 'No';
                    $schemesArr[] = $hs->scheme_name . ' (Opt-out: ' . $optOutStr . ')';
                }
            }
            if (!empty($schemesArr)) {
                $data['hof_dbt_benefits'] = "Yes\n" . implode("\n", array_map(fn($idx, $s) => ($idx + 1) . '. ' . $s, array_keys($schemesArr), $schemesArr));
                $data['hof_has_dbt_benefits'] = 'Yes';
            }
        }

        $vehiclesArr = [];
        if (!empty($hof->vehicle_registration_no)) {
            $regNos = json_decode($hof->vehicle_registration_no, true);
            if (is_array($regNos)) {
                foreach ($regNos as $reg) {
                    $vehiclesArr[] = ['reg_no' => $reg];
                }
            }
        }
        $data['vehicles'] = $vehiclesArr;

        return $data;
    }

    private function mapMembersData($otherMembers, $districtCode = null, $ekycDataMap = [], $docsMap = [], $conn)
    {
        $memberIds = collect($otherMembers)->pluck('id')->toArray();
        $allMemberEmp = collect();
        $allMemberSchemes = collect();

        if (!empty($memberIds)) {
            $allMemberEmp = DB::connection($conn)->table('dbt_apy.member_employment_natures')
                ->where('lgd_district_code', $districtCode)
                ->whereIn('family_member_id', $memberIds)
                ->where('is_deleted', false)
                ->get()
                ->keyBy('family_member_id');

            $allMemberSchemes = DB::connection($conn)->table('dbt_apy.member_govt_schemes')
                ->where('lgd_district_code', $districtCode)
                ->whereIn('family_member_id', $memberIds)
                ->where('is_deleted', 0)
                ->get()
                ->groupBy('family_member_id');
        }

        $blankToNull = fn($val) => ($val === '' || $val === null) ? null : $val;

        $mappedMembers = [];
        foreach ($otherMembers as $m) {
            $mStructure = [
                'name' => $blankToNull($m->member_name ?? null),
                'name_as_aadhar' => $ekycDataMap[$m->aadhaar_no]['name_as_aadhar'] ?? null,
                'gender_as_aadhar' => $ekycDataMap[$m->aadhaar_no]['gender_as_aadhar'] ?? null,
                'dob_as_aadhar' => $ekycDataMap[$m->aadhaar_no]['dob_as_aadhar'] ?? null,
                'ekyc_data_status' => $ekycDataMap[$m->aadhaar_no]['data_status'] ?? null,
                'relation' => $blankToNull($m->relation_with_head_of_family ?? null),
                'dob' => $blankToNull($m->date_of_birth ?? null),
                'gender' => $blankToNull($m->gender ?? null),
                'aadhaar' => $blankToNull($m->aadhaar_no ?? null),
                'contact_no' => $blankToNull($m->mobile_no ?? null),
                'applying_for_ay' => ($m->applying_for_annapurna_bhandar ?? false) ? 'Yes' : 'No',
                'category' => $blankToNull($m->social_category ?? null),
                'religion' => $blankToNull($m->religion ?? null),
                'epic_no' => $blankToNull($m->epic_no ?? null),
                'physical_disability' => ($m->is_disabled ?? false) ? 'Yes' : 'No',
                'physical_disability_percentage' => $blankToNull($m->disability_percentage ?? null),
                'physical_disability_cert_no' => $blankToNull($m->disability_cert_no ?? null),
                'has_digital_ration_card' => ($m->has_digital_ration_card || !empty($m->digital_ration_card_no)) ? 'Yes' : 'No',
                'ration_card_no' => $blankToNull($m->digital_ration_card_no ?? null),
                'ration_card_type' => $blankToNull($m->digital_ration_card_type ?? null),
                'has_health_insurance' => ($m->has_health_insurance ?? false) ? 'Yes' : 'No',
                'health_insurance_type' => $blankToNull($m->health_insurance_type ?? null),
                'swasthya_sathi_urn' => $blankToNull($m->insurance_no ?? null),
                'member_type' => ($m->is_child ?? false) ? 'child' : 'adult',
                'has_pan_card' => is_null($m->has_pan_card) ? null : ($m->has_pan_card ? 'Yes' : 'No'),
                'pan_name' => $blankToNull($m->pan_name ?? null),
                'pan_no' => $blankToNull($m->pan_no ?? null),
                'literate_status' => $blankToNull($m->literacy_status === 'Literate' ? ($m->highest_educational_qualifications ?? 'Literate') : $m->literacy_status),
                'highest_qualification' => $blankToNull($m->highest_educational_qualifications ?? null),
                'caa_applied' => (!empty($m->caa_application_status) && $m->caa_application_status !== 'Not Applicable') ? 'Yes' : 'No',
                'sir_tribunal_pending' => in_array($m->sir2026tribunal_status ?? '', ['Yes', 'No', 'Not Applicable']) ? $m->sir2026tribunal_status : null,
                'school_grade' => $blankToNull($m->school_grade ?? null),
                'school_name' => $blankToNull($m->school_name ?? null),
                'school_type' => $blankToNull($m->school_type ?? null),
                'vaccination_status' => $blankToNull($m->vaccination_status ?? null),
                'employment_nature' => '—',
                'dbt_benefits' => 'No',
                'aadhaar_doc' => $docsMap[$m->id][1050] ?? ($docsMap[$m->id][101] ?? null),
                'epic_doc' => $docsMap[$m->id][102] ?? null,
                'disability_doc' => $docsMap[$m->id][123] ?? null,
            ];

            $mEmp = $allMemberEmp->get($m->id);
            if ($mEmp) {
                $natures = [];
                $empNatureCols = [
                    'government_sector' => 'Government Sector',
                    'private_sector' => 'Salaried in Private',
                    'formal_self_employed' => 'Formal Sector Self-Employed',
                    'part_time' => 'Part-time job',
                    'informal_self_employed' => 'Informal Sector Self-Employed',
                    'migrant_labourer' => 'Migrant Labourer',
                    'unemployed' => 'Unemployed',
                    'others' => 'Others',
                ];
                foreach ($empNatureCols as $col => $label) {
                    if (!empty($mEmp->$col)) {
                        $natures[] = $label;
                    }
                }
                if (!empty($natures)) {
                    $mStructure['employment_nature'] = implode(', ', $natures);
                }
            }

            $mSchemes = $allMemberSchemes->get($m->id);
            if ($mSchemes && $mSchemes->isNotEmpty()) {
                $schemesArr = [];
                foreach ($mSchemes as $hs) {
                    if (!empty($hs->scheme_name)) {
                        $optOutStr = ($hs->opt_out ?? false) ? 'Yes' : 'No';
                        $schemesArr[] = $hs->scheme_name . ' (Opt-out: ' . $optOutStr . ')';
                    }
                }
                if (!empty($schemesArr)) {
                    $mStructure['dbt_benefits'] = "Yes\n" . implode("\n", array_map(fn($idx, $s) => ($idx + 1) . '. ' . $s, array_keys($schemesArr), $schemesArr));
                }
            }

            $mappedMembers[] = $mStructure;
        }

        return $mappedMembers;
    }

    private function getMasterDataArray($filename, $varName)
    {
        return Cache::rememberForever('master_data_json_' . $filename, function () use ($filename) {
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
        });
    }
    public function exportExcel()
    {
        if (empty($this->selected_lot_no)) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'No active lot found.']);
            return;
        }

        $baseQuery = DB::connection($this->connRead)->table('cross_check.ay_lot_details')
            ->where('lgd_district_code', $this->district_id)
            ->where('lot_no', $this->selected_lot_no)
            ->orderByRaw('detail_status DESC, created_at ASC');

        if (strlen(trim($this->searchAadhaar)) === 12) {
            $baseQuery->where('aadhaar_no', trim($this->searchAadhaar));
        }

        $members = $baseQuery->get();

        if ($members->isEmpty()) {
            $this->dispatch('toastr', ['type' => 'info', 'message' => 'No data found to export.']);
            return;
        }

        $gpCodes = $members->pluck('lgd_gp_ward_code')->filter()->unique()->toArray();
        $gps   = [];
        $wards = [];
        if (!empty($gpCodes)) {
            $gps   = Panchayat::whereIn('lgd_code', $gpCodes)->pluck('name', 'lgd_code')->toArray();
            $wards = Ward::whereIn('lgd_code', $gpCodes)->pluck('name', 'lgd_code')->toArray();
        }

        $csvData = [];
        // Header
        $csvData[] = ['Sl', 'Applicant Name', 'DOB', 'Gender', 'Aadhaar No', 'EPIC No', 'Phone No', 'GP/Ward Name (Code)', 'Status'];

        foreach ($members as $idx => $m) {
            $code = $m->lgd_gp_ward_code;
            $gpName = $gps[$code] ?? ($wards[$code] ?? '');
            
            $aadhaarMasked = '********' . substr($m->aadhaar_no ?? '', -4);
            $status = $m->detail_status == 1 ? 'Active' : 'Rejected';
            $dob = $m->date_of_birth ? date('d-M-Y', strtotime($m->date_of_birth)) : 'N/A';

            $csvData[] = [
                $idx + 1,
                $m->member_name,
                $dob,
                $m->gender,
                $aadhaarMasked,
                $m->epic_no ?? 'N/A',
                $m->mobile_no ?? 'N/A',
                $gpName . ' (' . $code . ')',
                $status,
            ];
        }

        $fileName = 'Lot_Approval_Beneficiaries_' . $this->selected_lot_no . '_' . date('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($csvData) {
            $file = fopen('php://output', 'w');
            foreach ($csvData as $row) {
                fputcsv($file, $row);
            }
            fclose($file);
        }, $fileName);
    }


    public function render()
    {
        // $this->conn = ZoneDB::getReadConnection($this->district_id);


        $lots = [];
        $selected_lot_members = null;

        if (empty($this->selected_lot_no)) {
            if ($this->is_searched || $this->show_all_pending) {
                $query = DB::connection($this->connRead)->table('cross_check.ay_lot_master')
                    ->where('lot_status', 1); // Only finalized by verifier
                if ($this->district_lgd_code) {
                    $query->where('lgd_district_code', $this->district_lgd_code);
                }
                if ($this->is_searched) {
                    if ($this->search_local_body_code) {
                        $query->where('lgd_block_mc_code', $this->search_local_body_code);
                    }
                    if ($this->search_selected_gp_ward) {
                        $query->where('lgd_gp_ward_code', $this->search_selected_gp_ward);
                    }
                }
                $lots = $query->orderBy('created_at', 'desc')->paginate(15);
                // Resolve Block/MC names for lots
                $blockMcCodes = collect($lots->items())->pluck('lgd_block_mc_code')->filter()->unique()->toArray();
                if (!empty($blockMcCodes)) {
                    $blocks = Block::whereIn('lgd_code', $blockMcCodes)->pluck('name', 'lgd_code')->toArray();
                    $municipalities = Municipality::whereIn('lgd_code', $blockMcCodes)->pluck('name', 'lgd_code')->toArray();
                    foreach ($lots->items() as $lot) {
                        $code = $lot->lgd_block_mc_code;
                        $lot->lgd_block_mc_name = $blocks[$code] ?? ($municipalities[$code] ?? null);
                    }
                }

                // Resolve GP/Ward names for lots
                $gpCodes = collect($lots->items())->pluck('lgd_gp_ward_code')->filter()->unique()->toArray();
                // Resolve GP/Ward names for lots
                $gpCodes = collect($lots)->pluck('lgd_gp_ward_code')->filter()->unique()->toArray();
                if (!empty($gpCodes)) {
                    $gps = Panchayat::whereIn('lgd_code', $gpCodes)->pluck('name', 'lgd_code')->toArray();
                    $wards = Ward::whereIn('lgd_code', $gpCodes)->pluck('name', 'lgd_code')->toArray();
                    foreach ($lots->items() as $lot) {
                        $code = $lot->lgd_gp_ward_code;
                        $lot->lgd_gp_ward_name = $gps[$code] ?? ($wards[$code] ?? null);
                    }
                }
            }
        } else {

            $query = DB::connection($this->connRead)->table('cross_check.ay_lot_details')
                ->where('lgd_district_code', $this->district_id)
                ->where('lot_no', $this->selected_lot_no);

            if (strlen(trim($this->searchAadhaar)) === 12) {
                $query->where('aadhaar_no', trim($this->searchAadhaar));
            }

            $selected_lot_members = $query->orderBy('created_at', 'asc')
                ->paginate(15);

            $totalMembers = DB::connection($this->connRead)->table('cross_check.ay_lot_details')
                ->where('lgd_district_code', $this->district_id)
                ->where('lot_no', $this->selected_lot_no)
                ->count();
            // Resolve GP/Ward names
            $gpCodes = collect($selected_lot_members->items())->pluck('lgd_gp_ward_code')->filter()->unique()->toArray();
            if (!empty($gpCodes)) {
                $gps = Panchayat::whereIn('lgd_code', $gpCodes)->pluck('name', 'lgd_code')->toArray();
                $wards = Ward::whereIn('lgd_code', $gpCodes)->pluck('name', 'lgd_code')->toArray();

                foreach ($selected_lot_members->items() as $m) {
                    $code = $m->lgd_gp_ward_code;
                    $m->lgd_gp_ward_name = $gps[$code] ?? ($wards[$code] ?? null);
                }
            }
        }

        // dd($this->conn, $this->connWrite, $lots, $selected_lot_members);
        return view('livewire.annapurna-yojana.lot-approval', [
            'lots' => $lots,
            'selected_lot_members' => $selected_lot_members,
            'totalMembers' => $totalMembers ?? 0,
        ]);
    }
}
