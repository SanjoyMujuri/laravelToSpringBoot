<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;

class NextLevelRoleManager extends Component
{
    use WithPagination;

    public $role_id = '';
    public $status_description = '';
    public $stage_note = '';
    public $editing_id = null;
    public $search = '';

    public $stages = [
        'Entry Stage',
        'Enquiry Stage',
        'Enquiry Officer',
        'Verifier Stage',
        'Approver Stage',
        'Approver End (Exclusive Cases)',
        'Whole Family Reject (Verifier End)',
        'Member Reject (Verifier End)',
        'Member Reject (Approver End)',
        'Approved / Recommended Member Reject (Approver End)',
        'Other / General',
    ];

    protected $rules = [
        'role_id' => 'required|numeric',
        'status_description' => 'required|string|max:255',
        'stage_note' => 'required|string|max:255',
    ];

    public function mount()
    {
        // Ensure roles store file exists or initialize
        $this->ensureStoreExists();
    }

    private function getStorePath()
    {
        return base_path('ay_status_roles.txt');
    }

    private function getConfigPath()
    {
        return config_path('ay_status_roles.php');
    }

    private function ensureStoreExists()
    {
        $txtPath = $this->getStorePath();
        if (!file_exists($txtPath)) {
            $initialRoles = $this->getDefaultRoles();
            $this->syncFiles($initialRoles);
        }
    }

    public function getDefaultRoles()
    {
        return [
            ['id' => '0', 'description' => 'Draft Entry', 'stage' => 'Entry Stage'],
            ['id' => '10', 'description' => 'Final Submission', 'stage' => 'Entry Stage'],
            ['id' => '5', 'description' => 'Revert Application / Family (Citizen Entry) - Enquiry', 'stage' => 'Enquiry Stage'],
            ['id' => '7', 'description' => 'Revert Application / Family (Office Entry) - Enquiry', 'stage' => 'Enquiry Stage'],
            ['id' => '13', 'description' => 'Recommend For Rejection - Enquiry Officer', 'stage' => 'Enquiry Officer'],
            ['id' => '15', 'description' => 'Recommend For Accept - Enquiry Officer', 'stage' => 'Enquiry Officer'],
            ['id' => '6', 'description' => 'Revert Application / Family (Citizen Entry) - Verifier', 'stage' => 'Verifier Stage'],
            ['id' => '8', 'description' => 'Revert Application / Family (Office Entry) - Verifier', 'stage' => 'Verifier Stage'],
            ['id' => '11', 'description' => 'Recommend for enquiry - Verifier', 'stage' => 'Verifier Stage'],
            ['id' => '17', 'description' => 'Verifier Hold - Verifier', 'stage' => 'Verifier Stage'],
            ['id' => '18', 'description' => 'Accept Application / Family Details - Verifier', 'stage' => 'Verifier Stage'],
            ['id' => '20', 'description' => 'Verify Member (Annapurna) Accepted Application - Verifier', 'stage' => 'Verifier Stage'],
            ['id' => '27', 'description' => 'Recommend Approved Member (Annapurna) For Rejection - Verifier', 'stage' => 'Verifier Stage'],
            ['id' => '4', 'description' => 'Revert Application / Family (Citizen Entry) - Approver', 'stage' => 'Approver Stage'],
            ['id' => '9', 'description' => 'Revert Application / Family (Office Entry) - Approver', 'stage' => 'Approver Stage'],
            ['id' => '25', 'description' => 'Hold Member / Family Details - Approver', 'stage' => 'Approver End (Exclusive Cases)'],
            ['id' => '26', 'description' => 'Approver Hold - Approver', 'stage' => 'Approver Stage'],
            ['id' => '30', 'description' => 'Approve Member (Annapurna) - Approver', 'stage' => 'Approver Stage'],
            ['id' => '-100', 'description' => 'Reject Application / Family', 'stage' => 'Whole Family Reject (Verifier End)'],
            ['id' => '-101', 'description' => 'Reject Accepted Member (Annapurna)', 'stage' => 'Member Reject (Verifier End)'],
            ['id' => '-102', 'description' => 'Reject Member (Annapurna)', 'stage' => 'Member Reject (Approver End)'],
            ['id' => '-103', 'description' => 'Reject Approved / Recommended Member (Annapurna)', 'stage' => 'Approved / Recommended Member Reject (Approver End)'],
            ['id' => '-104', 'description' => 'Reject Hold Member/ Family Details', 'stage' => 'Approver End (Exclusive Cases)'],
        ];
    }

    public function getRoles()
    {
        $txtPath = $this->getStorePath();
        if (!file_exists($txtPath)) {
            $txtPath = storage_path('app/ay_status_roles.txt');
            if (!file_exists($txtPath)) {
                return $this->getDefaultRoles();
            }
        }

        $content = file_get_contents($txtPath);
        $roles = [];

        // Parse lines matching formatted table rows: ID | Status / Description | Stage / Note
        $lines = explode("\n", $content);
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line) || str_starts_with($line, '==') || str_starts_with($line, '---') || str_starts_with($line, '---') || str_starts_with($line, 'ID') || str_starts_with($line, 'SIMPLE KEY')) {
                continue;
            }
            if (str_contains($line, '|')) {
                $parts = explode('|', $line);
                if (count($parts) >= 2) {
                    $idStr = trim($parts[0]);
                    $descStr = trim($parts[1]);
                    $stageStr = isset($parts[2]) ? trim($parts[2]) : 'General';

                    if (is_numeric($idStr)) {
                        $roles[] = [
                            'id' => (string) (int) $idStr,
                            'description' => $descStr,
                            'stage' => $stageStr
                        ];
                    }
                }
            }
        }

        if (empty($roles)) {
            return $this->getDefaultRoles();
        }

        return $roles;
    }

    public function saveRole()
    {
        $this->validate();

        $roles = $this->getRoles();
        $targetId = (string) (int) $this->role_id;

        // Check duplicate if adding new
        if ($this->editing_id === null) {
            foreach ($roles as $r) {
                if ($r['id'] === $targetId) {
                    $this->addError('role_id', "Role ID {$targetId} already exists.");
                    return;
                }
            }
            $roles[] = [
                'id' => $targetId,
                'description' => trim($this->status_description),
                'stage' => trim($this->stage_note),
            ];
            $msg = "Next Level Role ID {$targetId} added successfully!";
        } else {
            $updated = false;
            foreach ($roles as &$r) {
                if ($r['id'] === (string) $this->editing_id) {
                    $r['id'] = $targetId;
                    $r['description'] = trim($this->status_description);
                    $r['stage'] = trim($this->stage_note);
                    $updated = true;
                    break;
                }
            }
            if (!$updated) {
                $roles[] = [
                    'id' => $targetId,
                    'description' => trim($this->status_description),
                    'stage' => trim($this->stage_note),
                ];
            }
            $msg = "Next Level Role ID {$targetId} updated successfully!";
        }

        $this->syncFiles($roles);
        $this->resetForm();
        $this->dispatch('toastr', ['type' => 'success', 'message' => $msg]);
    }

    public function editRole($id)
    {
        $roles = $this->getRoles();
        foreach ($roles as $r) {
            if ($r['id'] === (string) $id) {
                $this->role_id = $r['id'];
                $this->status_description = $r['description'];
                $this->stage_note = $r['stage'];
                $this->editing_id = $r['id'];
                break;
            }
        }
    }

    public function deleteRole($id)
    {
        $roles = $this->getRoles();
        $filtered = array_values(array_filter($roles, fn($r) => $r['id'] !== (string) $id));

        $this->syncFiles($filtered);
        $this->dispatch('toastr', ['type' => 'success', 'message' => "Role ID {$id} deleted successfully."]);
    }

    public function resetForm()
    {
        $this->role_id = '';
        $this->status_description = '';
        $this->stage_note = '';
        $this->editing_id = null;
        $this->resetValidation();
    }

    public function exportExcel()
    {
        $roles = $this->getRoles();
        $fileName = 'Next_Level_Role_IDs_' . date('Y-m-d_H-i') . '.csv';

        return response()->streamDownload(function () use ($roles) {
            $file = fopen('php://output', 'w');
            // Write UTF-8 BOM for seamless Excel compatibility
            fputs($file, "\xEF\xBB\xBF");

            // CSV Header Row matching table format
            fputcsv($file, ['ID', 'Status / Description', 'Stage / Note'], ',', '"', '\\');

            // Rows
            foreach ($roles as $r) {
                fputcsv($file, [
                    $r['id'],
                    $r['description'],
                    $r['stage']
                ], ',', '"', '\\');
            }
            fclose($file);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    private function syncFiles(array $roles)
    {
        // 1. Sort roles sequentially: Positive IDs ascending (0, 4, 5... 30), Negative IDs ordered (-100, -101, -102...)
        usort($roles, function ($a, $b) {
            $idA = (int) $a['id'];
            $idB = (int) $b['id'];
            if ($idA >= 0 && $idB >= 0) {
                return $idA <=> $idB;
            }
            if ($idA < 0 && $idB < 0) {
                return $idB <=> $idA;
            }
            return $idA >= 0 ? -1 : 1;
        });

        // 2. Generate ay_status_roles.txt in formatted ASCII table layout
        $txtContent = "================================================================================\n";
        $txtContent .= "                    ANNAPURNA YOJANA - NEXT LEVEL ROLE IDS\n";
        $txtContent .= "================================================================================\n\n";
        $txtContent .= sprintf("%-7s | %-67s | %-40s\n", "ID", "Status / Description", "Stage / Note");
        $txtContent .= "--------+---------------------------------------------------------------------+------------------------------------------\n";

        foreach ($roles as $r) {
            $txtContent .= sprintf(
                "%-7s | %-67s | %-40s\n",
                $r['id'],
                $r['description'],
                $r['stage']
            );
        }

        $txtContent .= "\n================================================================================\n";
        $txtContent .= "SIMPLE KEY: VALUE LIST\n";
        $txtContent .= "================================================================================\n";

        foreach ($roles as $r) {
            $txtContent .= "{$r['id']}: {$r['description']}\n";
        }

        // Save to base_path (ay_status_roles.txt)
        try {
            @file_put_contents($this->getStorePath(), $txtContent);
        } catch (\Throwable $e) {
            // ignore permission warning
        }

        // Save to storage_path for server deployment backup
        try {
            $storagePath = storage_path('app/ay_status_roles.txt');
            @file_put_contents($storagePath, $txtContent);
        } catch (\Throwable $e) {
            // ignore permission warning
        }

        // 3. Auto-sync config/ay_status_roles.php so application config is always up to date
        try {
            $phpContent = "<?php\n\nreturn [\n    'next_level_role_id' => [\n";
            foreach ($roles as $r) {
                $escapedDesc = addslashes($r['description']);
                $phpContent .= "        '{$r['id']}' => '{$escapedDesc}',\n";
            }
            $phpContent .= "    ],\n];\n";

            @file_put_contents($this->getConfigPath(), $phpContent);
        } catch (\Throwable $e) {
            // ignore permission warning
        }
    }

    #[Layout('components.layouts.app')]
    public function render()
    {
        $roles = $this->getRoles();

        if (!empty(trim($this->search))) {
            $term = strtolower(trim($this->search));
            $roles = array_filter($roles, function ($r) use ($term) {
                return str_contains(strtolower($r['id']), $term) ||
                    str_contains(strtolower($r['description']), $term) ||
                    str_contains(strtolower($r['stage']), $term);
            });
        }

        return view('livewire.next-level-role-manager', [
            'roles' => $roles,
        ]);
    }
}
