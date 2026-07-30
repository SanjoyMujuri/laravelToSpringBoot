<?php

namespace App\Livewire\ProcessApplication;

use App\Facades\ZoneDB;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\On;
use Livewire\Component;

class AYMemberEditModal extends Component
{
    public bool $isOpen = false;
    public bool $showConfirmationModal = false;

    public ?string $memberId = null;
    public ?string $familyId = null;
    public ?int $lgdDistrictCode = null;
    public ?string $memberName = null;
    public ?string $memberAadhaar = null;
    public ?int $nextLevelRoleId = null;

    // 3 Editable Fields
    public string $gender = 'F';
    public string $date_of_birth = '';
    public string $applying_for_annapurna_bhandar = '0';
    public string $remarks = '';

    // eKYC Data
    public ?string $ekycName = null;
    public ?string $ekycGender = null;
    public ?string $ekycDob = null;
    public bool $ekycFound = false;

    // Mismatch tracking
    public array $mismatches = [];
    public bool $hasConfirmedMismatch = false;

    public ?string $errorMsg = null;

    public function getIsAnnapurnaEligibleProperty(): bool
    {
        $g = strtoupper(trim($this->gender));
        if ($g !== 'F' && $g !== 'FEMALE') {
            return false;
        }

        if (empty($this->date_of_birth)) {
            return false;
        }

        try {
            $dob = Carbon::parse($this->date_of_birth);
            $age = $dob->age;

            return ($age >= 25 && $age <= 60);
        } catch (\Throwable $e) {
            return false;
        }
    }

    #[On('openMemberEditModal')]
    public function openModal($memberId = null, $familyId = null, $lgdDistrictCode = null): void
    {
        if (is_array($memberId)) {
            $params = $memberId;
            $memberId = $params['memberId'] ?? $params['member_id'] ?? null;
            $familyId = $params['familyId'] ?? $params['family_id'] ?? null;
            $lgdDistrictCode = $params['lgdDistrictCode'] ?? $params['lgd_district_code'] ?? null;
        }

        if (! $memberId) {
            return;
        }

        $this->resetValidation();
        $this->errorMsg = null;
        $this->showConfirmationModal = false;
        $this->hasConfirmedMismatch = false;
        $this->mismatches = [];
        $this->remarks = '';

        $this->memberId = (string) $memberId;
        $this->familyId = (string) $familyId;
        $this->lgdDistrictCode = (int) ($lgdDistrictCode ?: 303);

        try {
            $connRead = ZoneDB::getReadConnection($this->lgdDistrictCode);
            $member = DB::connection($connRead)
                ->table('dbt_apy.family_members')
                ->where('lgd_district_code', $this->lgdDistrictCode)
                ->whereRaw('id = ?::uuid', [$this->memberId])
                ->first();

            if (! $member) {
                $this->errorMsg = 'Member record not found.';
                return;
            }

            $mRoleId = isset($member->next_level_role_id) ? (int) $member->next_level_role_id : 0;
            if (! in_array($mRoleId, [13, 15, 18])) {
                $this->errorMsg = 'This member cannot be edited under current role status.';
                return;
            }

            $this->nextLevelRoleId = $mRoleId;
            $this->memberName = $member->member_name ?? 'Member';
            $rawGender = strtoupper(trim((string) ($member->gender ?? 'F')));
            $this->gender = match ($rawGender) {
                'F', 'FEMALE' => 'F',
                'M', 'MALE'   => 'M',
                default       => 'Others',
            };
            $this->date_of_birth = ! empty($member->date_of_birth) ? date('Y-m-d', strtotime($member->date_of_birth)) : '';
            $this->applying_for_annapurna_bhandar = ! empty($member->applying_for_annapurna_bhandar) ? '1' : '0';
            $this->memberAadhaar = $member->aadhaar_no ?? null;

            // Load fallback eKYC values from member
            $this->ekycName = $member->name_as_per_aadhaar ?? null;
            $this->ekycGender = $member->gender_as_per_aadhaar ?? null;
            $this->ekycDob = ! empty($member->date_of_birth_as_per_aadhaar) ? date('Y-m-d', strtotime($member->date_of_birth_as_per_aadhaar)) : null;
            $this->ekycFound = false;

            // Fetch from cross_check.rc_ekyc_data_for_apy
            if ($this->memberAadhaar) {
                try {
                    $ekycRow = DB::connection($connRead)
                        ->table('cross_check.rc_ekyc_data_for_apy')
                        ->where('aadhaar_no', $this->memberAadhaar)
                        ->first();

                    if (! $ekycRow) {
                        // Fallback query to default connection
                        $ekycRow = DB::table('cross_check.rc_ekyc_data_for_apy')
                            ->where('aadhaar_no', $this->memberAadhaar)
                            ->first();
                    }

                    if ($ekycRow) {
                        $this->ekycFound = true;
                        $this->ekycName = $ekycRow->name_as_per_aadhaar ?? $this->ekycName;
                        $this->ekycGender = $ekycRow->gender_as_per_aadhaar ?? $this->ekycGender;

                        $rawDob = $ekycRow->date_of_birth_as_per_aadhaar ?? $ekycRow->dob_as_per_aadhaar ?? $ekycRow->dob ?? null;
                        if ($rawDob) {
                            $this->ekycDob = date('Y-m-d', strtotime($rawDob));
                        }
                    }
                } catch (\Throwable $e) {
                    Log::warning('AYMemberEditModal::eKYC fetch note – ' . $e->getMessage());
                }
            }

            // Apply eligibility rules on open
            if (! $this->isAnnapurnaEligible) {
                $this->applying_for_annapurna_bhandar = '0';
            }

            $this->isOpen = true;
            $this->dispatch('member-edit-modal-opened');
        } catch (\Throwable $e) {
            Log::error('AYMemberEditModal::openModal error – ' . $e->getMessage());
            $this->errorMsg = 'Could not load member: ' . $e->getMessage();
            $this->dispatch('member-edit-modal-opened');
        }
    }

    public function closeModal(): void
    {
        $this->isOpen = false;
        $this->showConfirmationModal = false;
        $this->hasConfirmedMismatch = false;
        $this->mismatches = [];
        $this->memberId = null;
        $this->familyId = null;
        $this->lgdDistrictCode = null;
        $this->memberName = null;
        $this->memberAadhaar = null;
        $this->gender = 'F';
        $this->date_of_birth = '';
        $this->applying_for_annapurna_bhandar = '0';
        $this->remarks = '';
        $this->errorMsg = null;
    }

    public function checkEkycMismatch(): bool
    {
        $this->mismatches = [];

        if (! $this->ekycName && ! $this->ekycGender && ! $this->ekycDob) {
            return false;
        }

        // 1. Compare Name
        if ($this->ekycName) {
            $enteredName = strtolower(trim(preg_replace('/\s+/', ' ', $this->memberName ?? '')));
            $aadhaarName = strtolower(trim(preg_replace('/\s+/', ' ', $this->ekycName)));
            if ($enteredName !== $aadhaarName) {
                $this->mismatches['name'] = [
                    'label' => 'Name',
                    'entered' => $this->memberName,
                    'aadhaar' => $this->ekycName,
                ];
            }
        }

        // 2. Compare Gender
        if ($this->ekycGender) {
            $normEnteredGender = match (strtoupper(trim($this->gender))) {
                'F', 'FEMALE' => 'Female',
                'M', 'MALE' => 'Male',
                default => 'Others'
            };
            $normAadhaarGender = match (strtoupper(trim($this->ekycGender))) {
                'F', 'FEMALE' => 'Female',
                'M', 'MALE' => 'Male',
                default => 'Others'
            };
            if ($normEnteredGender !== $normAadhaarGender) {
                $this->mismatches['gender'] = [
                    'label' => 'Gender',
                    'entered' => $normEnteredGender,
                    'aadhaar' => $normAadhaarGender,
                ];
            }
        }

        // 3. Compare DOB
        if ($this->ekycDob && ! empty($this->date_of_birth)) {
            $enteredDob = date('Y-m-d', strtotime($this->date_of_birth));
            $aadhaarDob = date('Y-m-d', strtotime($this->ekycDob));
            if ($enteredDob !== $aadhaarDob) {
                $this->mismatches['dob'] = [
                    'label' => 'Date of Birth',
                    'entered' => date('d M Y', strtotime($enteredDob)),
                    'aadhaar' => date('d M Y', strtotime($aadhaarDob)),
                ];
            }
        }

        return count($this->mismatches) > 0;
    }

    public function cancelConfirmation(): void
    {
        $this->showConfirmationModal = false;
    }

    public function confirmAndProceed(): void
    {
        $this->hasConfirmedMismatch = true;
        $this->showConfirmationModal = false;
        $this->stageEdit();
    }

    public function stageEdit(): void
    {
        $this->validate([
            'gender' => 'required|in:M,F,Others',
            'date_of_birth' => 'required|date',
            'applying_for_annapurna_bhandar' => 'required|in:0,1',
            'remarks' => 'required|string|min:3|max:255',
        ], [
            'gender.required' => 'Please select gender.',
            'date_of_birth.required' => 'Please select date of birth.',
            'applying_for_annapurna_bhandar.required' => 'Please select Annapurna status.',
            'remarks.required' => 'Please enter remarks.',
            'remarks.min' => 'Remarks must be at least 3 characters.',
        ]);

        if ($this->applying_for_annapurna_bhandar === '1' && ! $this->isAnnapurnaEligible) {
            $this->addError('applying_for_annapurna_bhandar', 'Only female members aged between 25 and 60 years are eligible for Annapurna Bhandar.');
            return;
        }

        if (! $this->memberId || ! $this->lgdDistrictCode) {
            return;
        }

        // Enforce eligibility rule on save
        if (! $this->isAnnapurnaEligible) {
            $this->applying_for_annapurna_bhandar = '0';
        }

        // eKYC mismatch check
        if (! $this->hasConfirmedMismatch && $this->checkEkycMismatch()) {
            $this->showConfirmationModal = true;
            return;
        }

        // Dispatch staged edit payload directly to AYApplicationSearch
        $this->dispatch(
            'memberEditStaged',
            id: $this->memberId,
            family_id: $this->familyId,
            lgd_district_code: $this->lgdDistrictCode,
            member_name: $this->memberName,
            gender: $this->gender,
            date_of_birth: $this->date_of_birth,
            applying_for_annapurna_bhandar: ($this->applying_for_annapurna_bhandar === '1'),
            remarks: $this->remarks,
            next_level_role_id: $this->nextLevelRoleId,
        )->to('process-application.a-y-application-search');

        $this->closeModal();
    }

    public function render()
    {
        return view('livewire.process-application.ay-member-edit-modal');
    }
}
