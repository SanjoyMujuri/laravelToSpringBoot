<?php

namespace App\Livewire\ProcessApplication;

use App\Facades\ZoneDB;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\On;
use Livewire\Component;

class AYMemberEditModal extends Component
{
    public bool $isOpen = false;

    public ?string $memberId = null;
    public ?string $familyId = null;
    public ?int $lgdDistrictCode = null;
    public ?string $memberName = null;

    // 3 Editable Fields
    public string $gender = 'F';
    public string $date_of_birth = '';
    public string $applying_for_annapurna_bhandar = '0';

    public ?string $errorMsg = null;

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

            $this->memberName = $member->member_name ?? 'Member';
            $this->gender = $member->gender ?? 'F';
            $this->date_of_birth = ! empty($member->date_of_birth) ? date('Y-m-d', strtotime($member->date_of_birth)) : '';
            $this->applying_for_annapurna_bhandar = ! empty($member->applying_for_annapurna_bhandar) ? '1' : '0';

            $this->isOpen = true;
        } catch (\Throwable $e) {
            Log::error('AYMemberEditModal::openModal error – ' . $e->getMessage());
            $this->errorMsg = 'Could not load member: ' . $e->getMessage();
        }
    }

    public function closeModal(): void
    {
        $this->isOpen = false;
        $this->memberId = null;
        $this->familyId = null;
        $this->lgdDistrictCode = null;
        $this->memberName = null;
        $this->gender = 'F';
        $this->date_of_birth = '';
        $this->applying_for_annapurna_bhandar = '0';
        $this->errorMsg = null;
    }

    public function stageEdit(): void
    {
        $this->validate([
            'gender' => 'required|in:M,F,Others',
            'date_of_birth' => 'required|date',
            'applying_for_annapurna_bhandar' => 'required|in:0,1',
        ], [
            'gender.required' => 'Please select gender.',
            'date_of_birth.required' => 'Please select date of birth.',
            'applying_for_annapurna_bhandar.required' => 'Please select Annapurna status.',
        ]);

        if (! $this->memberId || ! $this->lgdDistrictCode) {
            return;
        }

        // Dispatch staged edit payload back to parent component
        $this->dispatch('memberEditStaged', [
            'id' => $this->memberId,
            'family_id' => $this->familyId,
            'lgd_district_code' => $this->lgdDistrictCode,
            'member_name' => $this->memberName,
            'gender' => $this->gender,
            'date_of_birth' => $this->date_of_birth,
            'applying_for_annapurna_bhandar' => ($this->applying_for_annapurna_bhandar === '1'),
        ]);

        $this->closeModal();
    }

    public function updateNow(): void
    {
        $this->validate([
            'gender' => 'required|in:M,F,Others',
            'date_of_birth' => 'required|date',
            'applying_for_annapurna_bhandar' => 'required|in:0,1',
        ], [
            'gender.required' => 'Please select gender.',
            'date_of_birth.required' => 'Please select date of birth.',
            'applying_for_annapurna_bhandar.required' => 'Please select Annapurna status.',
        ]);

        if (! $this->memberId || ! $this->lgdDistrictCode) {
            return;
        }

        try {
            $connWrite = ZoneDB::getWriteConnection($this->lgdDistrictCode);
            DB::connection($connWrite)
                ->table('dbt_apy.family_members')
                ->where('lgd_district_code', $this->lgdDistrictCode)
                ->whereRaw('id = ?::uuid', [$this->memberId])
                ->update([
                    'gender' => $this->gender,
                    'date_of_birth' => $this->date_of_birth,
                    'applying_for_annapurna_bhandar' => ($this->applying_for_annapurna_bhandar === '1'),
                    'updated_at' => now(),
                ]);

            $memberName = $this->memberName;
            $this->dispatch('memberUpdatedDirectly', [
                'member_name' => $memberName,
                'member_id' => $this->memberId,
            ]);

            $this->closeModal();
        } catch (\Throwable $e) {
            Log::error('AYMemberEditModal::updateNow error – ' . $e->getMessage());
            $this->errorMsg = 'Failed to update member: ' . $e->getMessage();
        }
    }

    public function render()
    {
        return view('livewire.process-application.ay-member-edit-modal');
    }
}
