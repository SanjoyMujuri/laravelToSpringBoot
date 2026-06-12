<?php

namespace App\Livewire\ProcessApplication;

use App\Facades\ZoneDB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithPagination;

class EditApplicationsList extends Component
{
    use WithPagination;

    public $search = '';
    public $createModeFilter = ''; // 'O' or 'C'
    public $perPage = 10;

    public $editingMemberId = null;
    public $editData = [];

    protected $conn;

    public function boot()
    {
        $this->conn = ZoneDB::getReadConnection();
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingCreateModeFilter()
    {
        $this->resetPage();
    }

    public function edit($memberId)
    {
        $this->editingMemberId = $memberId;
        $member = DB::connection($this->conn)->table('dbt_apy.family_members')->where('id', $memberId)->first();
        
        if ($member) {
            $this->editData = [
                'member_name' => $member->member_name,
                'mobile_no' => $member->mobile_no,
                'aadhaar_no' => $member->aadhaar_no,
            ];
        }
    }

    public function cancelEdit()
    {
        $this->editingMemberId = null;
        $this->editData = [];
    }

    public function update()
    {
        $this->validate([
            'editData.member_name' => 'required|string|max:255',
            'editData.mobile_no' => 'required|digits:10',
            'editData.aadhaar_no' => 'required|digits:12',
        ]);

        try {
            $original = DB::connection($this->conn)->table('dbt_apy.family_members')->where('id', $this->editingMemberId)->first();
            
            $updates = [];
            foreach ($this->editData as $key => $val) {
                if ($original->$key !== $val) {
                    $updates[$key] = $val;
                }
            }
            
            if (!empty($updates)) {
                // Determine write connection if needed, falling back to read connection which is usually same
                $writeConn = method_exists(ZoneDB::class, 'getWriteConnection') ? ZoneDB::getWriteConnection() : $this->conn;
                
                DB::connection($writeConn)->table('dbt_apy.family_members')
                    ->where('id', $this->editingMemberId)
                    ->update($updates);
                    
                $this->dispatch('toastr', ['type' => 'success', 'message' => 'Application updated successfully.']);
            } else {
                $this->dispatch('toastr', ['type' => 'info', 'message' => 'No changes were made.']);
            }
            
            $this->editingMemberId = null;
            $this->editData = [];
            
        } catch (\Exception $e) {
            Log::error('Error updating application: ' . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Error updating application.']);
        }
    }

    public function render()
    {
        $whereCon = '1=1 ';
        
        // Apply LGD Location session filter
        $selectLgd = session('lgd_session');
        if (! empty($selectLgd['district_id'])) {
            $districtId = (int) Crypt::decryptString($selectLgd['district_id']);
            $whereCon .= ' and f.created_by_dist_code = '.$districtId;
        }

        if (! empty($selectLgd['block_id'])) {
            $blockId = (int) Crypt::decryptString($selectLgd['block_id']);
            $whereCon .= ' and f.created_by_local_body_code = '.$blockId;
        }

        if (! empty($selectLgd['subdivision_id'])) {
            $subdivId = (int) Crypt::decryptString($selectLgd['subdivision_id']);
            $whereCon .= ' and f.created_by_local_body_code = '.$subdivId;
        }

        // Apply search term
        if (! empty(trim($this->search))) {
            $searchValue = trim($this->search);
            $length = strlen($searchValue);

            if (is_numeric($searchValue)) {
                $numWhere = [];
                if ($length === 10) {
                    $numWhere[] = "fm.mobile_no = '".addslashes($searchValue)."'";
                }
                if ($length === 12) {
                    $numWhere[] = "fm.aadhaar_no = '".addslashes($searchValue)."'";
                }
                $numWhere[] = "CONCAT(LPAD(f.created_by_dist_code::text, 3, '0'), f.app_serial::text) = '".addslashes($searchValue)."'";
                $numWhere[] = "f.app_serial::text = '".addslashes($searchValue)."'";
                
                $whereCon .= " and (" . implode(' OR ', $numWhere) . ")";
            } else {
                $searchTerm = strtolower($searchValue);
                $whereCon .= " and LOWER(fm.member_name) LIKE '%".addslashes($searchTerm)."%'";
            }
        }

        // Apply creation mode filter (O/o or C/c)
        if (!empty($this->createModeFilter)) {
            if (strtoupper($this->createModeFilter) === 'O') {
                $whereCon .= " and (f.create_mode = 'O' or f.create_mode = 'o')";
            } elseif (strtoupper($this->createModeFilter) === 'C') {
                $whereCon .= " and (f.create_mode = 'C' or f.create_mode = 'c')";
            }
        }

        $baseSql = "SELECT f.id as family_id, 
            CASE WHEN f.app_serial IS NOT NULL THEN CONCAT(LPAD(f.created_by_dist_code::text, 3, '0'), f.app_serial::text) ELSE f.tmp_application_id::text END as application_id, 
            f.created_at, f.create_mode, fm.id as member_id, fm.member_name, fm.mobile_no, fm.aadhaar_no, f.application_status 
            from dbt_apy.families as f 
            inner join dbt_apy.family_members as fm on fm.family_id = f.id 
            where fm.is_hof = true and fm.is_deleted = false 
            and f.next_level_role_id = 10 
            and (f.application_status = 'submit' or f.application_status = 'Submitted') 
            and ".$whereCon;

        // Count for pagination
        $countSql = "SELECT COUNT(1) as total 
            from dbt_apy.families as f 
            inner join dbt_apy.family_members as fm on fm.family_id = f.id 
            where fm.is_hof = true and fm.is_deleted = false 
            and f.next_level_role_id = 10 
            and (f.application_status = 'submit' or f.application_status = 'Submitted') 
            and ".$whereCon;
            
        $totalResult = DB::connection($this->conn)->select($countSql);
        $total = $totalResult[0]->total ?? 0;

        // Paginated results
        $page = method_exists($this, 'getPage') ? $this->getPage() : ($this->page ?? 1);
        $perPage = $this->perPage;
        $offset = ($page - 1) * $perPage;

        $sql = $baseSql." ORDER BY f.created_at ASC LIMIT $perPage OFFSET $offset";
        $items = DB::connection($this->conn)->select($sql);

        $applications = new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return view('livewire.process-application.edit-applications-list', [
            'applications' => $applications,
        ]);
    }
}
