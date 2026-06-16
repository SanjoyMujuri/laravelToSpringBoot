<?php

namespace App\Livewire\AnnapurnaYojana;

use Livewire\Component;
use Illuminate\Support\Facades\DB;

class VerifierDetails extends Component
{
    public $familyId;
    public $family;
    public $members = [];
    public $verificationStatus;
    public $isApprover = false;

    public function mount($familyId, $isApprover = false): void
    {
        $this->familyId = (int)$familyId;
        $this->isApprover = (bool)$isApprover;
        $this->loadData();
    }


    public function loadData(): void
    {
        // ── 1. Fetch family details via raw SQL ─────────────────────────────
        $familySql = "
            SELECT * 
            FROM   dbt_apy.families 
            WHERE  id = ? 
            LIMIT  1
        ";
        $this->family = DB::connection('pgsql_annapurna')->selectOne($familySql, [$this->familyId]);

        if ($this->family) {
            $f = $this->family;
            $f->district = !empty($f->created_by_dist_code) ? \App\Models\District::find($f->created_by_dist_code)?->name : null;
            if ($f->area_type === 'Rural') {
                $f->block = !empty($f->created_by_local_body_code) ? \App\Models\Block::find($f->created_by_local_body_code)?->name : null;
                $f->gp = !empty($f->lgd_gp_ward_code) ? \App\Models\Panchayat::find($f->lgd_gp_ward_code)?->name : null;
                $f->ward = null;
                $f->ulb = null;
            } else {
                $f->block = null;
                $f->gp = null;
                $f->ulb = !empty($f->ulb) ? \App\Models\Municipality::find($f->ulb)?->name : null;
                $f->ward = !empty($f->lgd_gp_ward_code) ? \App\Models\Ward::find($f->lgd_gp_ward_code)?->name : null;
            }
            $f->status = $f->application_status ?? null;
        }

        if (!$this->family) {
            session()->flash('error', 'Family application not found.');
            $this->redirect(route('annapurna-yojana-verification'));
            return;
        }

        // Dynamically compute verification status based on next_level_role_id
        $roleId = isset($this->family->next_level_role_id) ? (int)$this->family->next_level_role_id : 10;
        if ($roleId === 10) {
            $this->verificationStatus = 'Submitted';
        } elseif ($roleId === 20) {
            $this->verificationStatus = 'Verified';
        } elseif ($roleId === 30) {
            $this->verificationStatus = 'Approved';
        } elseif ($roleId === -20 || (isset($this->family->status) && strtolower($this->family->status) === 'reverted')) {
            $this->verificationStatus = 'Reverted';
        } elseif ($roleId < 0 || (isset($this->family->status) && strtolower($this->family->status) === 'rejected')) {
            $this->verificationStatus = 'Rejected';
        } else {
            $this->verificationStatus = $this->family->status ?? 'Submitted';
        }

        // ── 2. Fetch all members via raw SQL ────────────────────────────────
        $membersSql = "
            SELECT * 
            FROM   dbt_apy.family_members 
            WHERE  family_id = ? 
            ORDER  BY is_hof DESC, id ASC
        ";
        $this->members = DB::connection('pgsql_annapurna')->select($membersSql, [$this->familyId]);

        foreach ($this->members as $m) {
            $m->is_hof = $m->is_hof ?? false;
        }
    }


    public function render()
    {
        return view('livewire.annapurna-yojana.applicant-family-details');
    }
}
