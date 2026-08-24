<?php

namespace App\Livewire\AdminMgmt;

use App\Helpers\MenuHelper;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Scheme;
use App\Models\User;
use App\Models\UserRoleSchemeOfficeMapping;
use Livewire\Component;

class RoleWiseMenu extends Component
{
    public string $connRead = 'psql_conRead';

    public string $mode = 'role'; // 'role' or 'user'
    public ?int $selectedRoleId = null;
    public ?int $selectedUserId = null;
    public ?int $selectedSchemeId = null;

    public string $roleSearch = '';
    public string $userSearch = '';
    public string $menuSearch = '';
    public bool $showOnlyActive = true;
    public string $viewMode = 'tree'; // 'tree', 'card', 'table'

    public array $expandedGroups = [];

    protected array $permissionMethodMapping = [
        'canDutyManagement' => ['view users', 'view offices', 'manage role mappings'],
        'canRoleMapping' => ['manage role mappings', 'create role mappings'],
        'canViewOffices' => ['view offices', 'create offices'],
        'canViewUser' => ['view users'],
        'canUserPermission' => ['view user permission', 'view permission'],
        'canRoleRankManagement' => ['role-rank-management'],
        'canViewPermission' => ['view permission'],
        'canViewUserPermisson' => ['view user permission'],
        'canRolePermissionManagement' => ['role-permission-management'],
        'canAnyLbMenu' => ['lb-application-list', 'submit-lb-form', 'submitted-applications', 'draft-applications', 'enquiry-applications-list', 'view-held-up-applications', 'submitted-applications-list', 'draft-applications-list', 'reverted-applications-list'],
        'canEntry' => ['submit-lb-form'],
        'canDraftApplications' => ['draft-applications-list', 'draft-applications'],
        'canSubmittedApplications' => ['submitted-applications-list', 'submitted-applications'],
        'canEnquiryApplications' => ['enquiry-applications-list'],
        'canRevertedApplications' => ['reverted-applications-list'],
        'canViewHeldUpApplicationsList' => ['view-held-up-applications'],
        'canFamilyMemberSchemes' => ['family-member-schemes'],
        'canProcessApplication' => ['process-verify-application', 'process-approve-application'],
        'canProcessVerifyApplication' => ['process-verify-application'],
        'canProcessApproveApplication' => ['process-approve-application'],
        'canAnnapurnaYojanaTemporaryHoldUp' => ['annapurna-yojana-temporary-hold-up'],
        'canCreateVerifyLot' => ['create-verify-lot'],
        'canApproveVerifyLot' => ['approve-verify-lot'],
        'canJksPaeMarking' => ['jks-pae-marking'],
        'canViewMisReports' => ['view-mis-report'],
        'canAnnapurnaYojanaMis' => ['annapurna-yojana-mis'],
        'canAyConsolidatedEnquiryMis' => ['ay-consolidated-enquiry-mis'],
        'canAyMisDistrict' => ['ay-mis-district'],
        'canAyMisBlockSubdivision' => ['ay-mis-block-subdivision'],
        'canAyMisGpWard' => ['ay-mis-gp-ward'],
        'canViewCreatedUsersMis' => ['view-created-users-mis'],
        'canSummarisedReportMis' => ['summarised-report-mis'],
        'canLotMisReport' => ['lot-mis-report'],
        'canOfficeRoleLimitSet' => ['office-role-limits-set'],
        'canCheckAadhaarDuplicate' => ['aadhaar-checker-duplicate'],
        'canApplicationStatusSearch' => ['application-status-search'],
        'canAyBenListing' => ['ay-ben-listing'],
        'canAyBenListingReport' => ['ay-ben-listing-report'],
        'canViewAnnapurnaAppliedMisReports' => ['view-annapurna-applied-mis-reports'],
        'canViewAymisDistrictCount' => ['ay-mis-district-count'],
        'canViewAymisBlockSubdivisionCount' => ['ay-mis-block-subdivision-count'],
        'canViewAymisGpWardCount' => ['ay-mis-gp-ward-count'],
        'canViewAppStatusMis' => ['app-status-mis'],
        'canViewAYAppStatusMis' => ['ay-app-status-mis'],
        'canAYMisReportBlockMunicipality' => ['ay-mis-block-municipality'],
        'canAnyVerifierApproverMenu' => ['verifier-applications-list', 'approver-applications-list'],
        'canVerifierApplicationsList' => ['verifier-applications-list'],
        'canApproverApplicationsList' => ['approver-applications-list'],
        'canSeeOtherLocationEntryMis' => ['other-location-entry-mis'],
        'canViewGpWardWiseBeneficiaryReport' => ['view-gp-ward-wise-beneficiary-report'],
        'canViewAugustPaidBeneficiaryList' => ['view-august-paid-beneficiary-list'],
        'canViewGpWardWiseRejectReport' => ['view-gp-ward-wise-reject-report'],
        'canLotTrack' => ['lot-track'],
        'canLotWiseApproveTrack' => ['lot-wise-approve-track'],
        'canApplicantStatusCheck' => ['applicant-status-check'],
        'canApplicantStatusCheckNew' => ['applicant-status-check-new'],
        'canSqlRunner' => ['sql-runner'],
        'canAssemblyWiseEnquiryReport' => ['assembly-wise-enquiry-report', 'assembly-wise-enquiry-report-new'],
        'canPaidOn3juneStatusMis' => ['paid-on-3june-status-mis'],
        'canGpWardWiseEnquiryQueueReport' => ['gp-ward-wise-enquiry-queue-report', 'download-gp-ward-wise-enquiry-queue-report'],
        'canAnyAyRejectRevertMenu' => ['ay-recommend-reject-approved-beneficiary', 'ay-reject-revert-approved-beneficiary', 'ay-reject-recomended-beneficiary', 'ay-revert-reject-to-approve'],
        'canAyRecommendationForRejectApprovedBeneficiary' => ['ay-recommend-reject-approved-beneficiary'],
        'canAyRejectRevertApprovedBeneficiary' => ['ay-reject-revert-approved-beneficiary'],
        'canAyRejectRecommendedBeneficiary' => ['ay-reject-recomended-beneficiary'],
        'canAyRevertRejectToApprove' => ['ay-revert-reject-to-approve'],
        'canAyRevertRejectBeneficiary' => ['ay-revert-reject-beneficiary'],
        'canAyRevertExceptionBeneficiary' => ['ay-revert-exception-beneficiary'],
        'canAnyAyStatusConsolidatedMisMenu' => ['ay-status-consolidated-mis-enquiry', 'ay-status-consolidated-mis-verifier', 'ay-status-consolidated-mis-approver', 'ay-jks-pfe-consolidated-mis', 'ay-consolidated-mis-july', 'ay-consolidated-mis-august-payment'],
        'canAyStatusConsolidatedMisEnquiry' => ['ay-status-consolidated-mis-enquiry'],
        'canAyStatusConsolidatedMisVerifier' => ['ay-status-consolidated-mis-verifier'],
        'canAyStatusConsolidatedMisApprover' => ['ay-status-consolidated-mis-approver'],
        'canAyJksPfeConsolidatedMis' => ['ay-jks-pfe-consolidated-mis'],
        'canAyConsolidatedMisJuly' => ['ay-consolidated-mis-july'],
        'canAyConsolidatedMisAugustPayment' => ['ay-consolidated-mis-august-payment'],
        'canAnyConsolidationSumarizedMISMenu' => ['view-consolidation-summarized-mis-menu', 'consolidation-summarized-status-mis-report', 'probable-holdup-applications-report'],
        'canConsolidationSumarizedStatusMisReport' => ['consolidation-summarized-status-mis-report'],
        'canProbableHoldUpApplications' => ['probable-holdup-applications-report'],
        'canEditNonAppliedAnnapurnaApplication' => ['edit-non-applied-annapurna-application'],
        'canAyApplicantListReport' => ['ay-applicant-list-report'],
        'canAcMapMaster' => ['ac-map-master'],
        'canAnyPriorityProcessApplicationMenu' => ['ay-priority-approver-index', 'ay-priority-bulk-approve', 'priority-app'],
        'canAyPriorityApproverIndex' => ['ay-priority-approver-index'],
        'canAyPriorityBulkApprove' => ['ay-priority-bulk-approve'],
        'canPriorityVerifier' => ['priority-app'],
        'canGrievanceClaimManagement' => ['grievance-claim-track', 'grievance-claim-processing', 'grievance-claim-approval', 'grievance-claim-mis'],
        'canGrievanceClaimTrack' => ['grievance-claim-track'],
        'canGrievanceClaimProcessing' => ['grievance-claim-processing'],
        'canGrievanceClaimApproval' => ['grievance-claim-approval'],
        'canGrievanceClaimMis' => ['grievance-claim-mis'],
    ];

    /**
     * Get the database connection to use for read operations
     */
    protected function getReadConnection(): string
    {
        try {
            if (config()->has("database.connections.{$this->connRead}")) {
                return $this->connRead;
            }
        } catch (\Throwable $e) {
            // Fallback to default
        }

        return config('database.default', 'pgsql');
    }

    public function mount(?int $roleId = null, ?int $userId = null): void
    {
        try {
            if ($roleId) {
                $this->mode = 'role';
                $this->selectedRoleId = $roleId;
            } elseif ($userId) {
                $this->mode = 'user';
                $this->selectedUserId = $userId;
            } else {
                $firstRole = Role::on($this->getReadConnection())->orderBy('name')->first();
                if ($firstRole) {
                    $this->selectedRoleId = $firstRole->id;
                }
            }
        } catch (\Throwable $e) {
            // Graceful fallback
        }

        $this->expandAll();
    }

    public function setMode(string $mode): void
    {
        $this->mode = $mode;
        $this->menuSearch = '';
        $this->selectedSchemeId = null;

        try {
            if ($mode === 'role' && !$this->selectedRoleId) {
                $firstRole = Role::on($this->getReadConnection())->orderBy('name')->first();
                if ($firstRole) {
                    $this->selectedRoleId = $firstRole->id;
                }
            } elseif ($mode === 'user' && !$this->selectedUserId) {
                $firstUser = User::on($this->getReadConnection())->where('is_active', 1)->first();
                if ($firstUser) {
                    $this->selectedUserId = $firstUser->id;
                }
            }
        } catch (\Throwable $e) {
            // Graceful fallback
        }
    }

    public function selectRole(int $roleId): void
    {
        $this->selectedRoleId = $roleId;
    }

    public function selectUser(int $userId): void
    {
        $this->selectedUserId = $userId;
        $this->selectedSchemeId = null;
    }

    public function selectScheme(?int $schemeId): void
    {
        $this->selectedSchemeId = $schemeId;
    }

    public function toggleGroup(string $groupKey): void
    {
        if (in_array($groupKey, $this->expandedGroups)) {
            $this->expandedGroups = array_values(array_diff($this->expandedGroups, [$groupKey]));
        } else {
            $this->expandedGroups[] = $groupKey;
        }
    }

    public function expandAll(): void
    {
        $menuItems = MenuHelper::getMenuItems();
        $keys = [];
        foreach ($menuItems as $item) {
            if (isset($item['children'])) {
                $keys[] = $item['key'] ?? $item['label'];
            }
        }
        $this->expandedGroups = $keys;
    }

    public function collapseAll(): void
    {
        $this->expandedGroups = [];
    }

    /**
     * Get assigned active permission names for current role or user via Models on psql_conRead
     */
    protected function getGrantedPermissions(): array
    {
        try {
            $connection = $this->getReadConnection();

            if ($this->mode === 'role') {
                if (!$this->selectedRoleId) {
                    return [];
                }

                $role = Role::on($connection)
                    ->with('mappedPermissions')
                    ->find($this->selectedRoleId);

                if (!$role) {
                    return [];
                }

                return $role->mappedPermissions
                    ->pluck('name')
                    ->map(fn($p) => strtolower(trim($p)))
                    ->unique()
                    ->values()
                    ->toArray();
            }

            if ($this->mode === 'user') {
                if (!$this->selectedUserId) {
                    return [];
                }

                // Query user direct permissions via User model on psql_conRead
                $user = User::on($connection)
                    ->with([
                        'mappedPermissions' => function ($q) {
                            if ($this->selectedSchemeId) {
                                $q->wherePivot('scheme_id', (int) $this->selectedSchemeId);
                            }
                        }
                    ])
                    ->find($this->selectedUserId);

                if (!$user) {
                    return [];
                }

                return $user->mappedPermissions
                    ->pluck('name')
                    ->map(fn($p) => strtolower(trim($p)))
                    ->unique()
                    ->values()
                    ->toArray();
            }
        } catch (\Throwable $e) {
            return [];
        }

        return [];
    }

    /**
     * Check if a specific permission method or permission string is granted
     */
    protected function checkPermission(?string $permissionMethod, array $grantedPermissions): bool
    {
        if (empty($permissionMethod)) {
            // Unrestricted menu item (e.g. Dashboard)
            return true;
        }

        // Check against known mappings
        if (isset($this->permissionMethodMapping[$permissionMethod])) {
            $required = array_map(fn($p) => strtolower(trim($p)), $this->permissionMethodMapping[$permissionMethod]);
            return count(array_intersect($required, $grantedPermissions)) > 0;
        }

        // Direct string match fallback
        $normalized = strtolower(trim($permissionMethod));
        return in_array($normalized, $grantedPermissions, true);
    }

    /**
     * Build processed menu tree with active/inactive status and search filter
     */
    public function getProcessedMenuTreeProperty(): array
    {
        $rawMenuItems = MenuHelper::getMenuItems();
        $grantedPermissions = $this->getGrantedPermissions();
        $processedTree = [];

        $search = strtolower(trim($this->menuSearch));

        foreach ($rawMenuItems as $item) {
            $isGroup = isset($item['children']);
            $groupKey = $item['key'] ?? $item['label'];
            $parentPermissionMethod = $item['permission'] ?? null;
            $parentPermissionPassed = $this->checkPermission($parentPermissionMethod, $grantedPermissions);

            if ($isGroup) {
                $processedChildren = [];
                $hasActiveChild = false;

                foreach ($item['children'] as $child) {
                    $childPermissionMethod = $child['permission'] ?? null;
                    $isChildActive = $this->checkPermission($childPermissionMethod, $grantedPermissions);

                    if ($isChildActive) {
                        $hasActiveChild = true;
                    }

                    $childMatchesSearch = empty($search)
                        || str_contains(strtolower($child['label'] ?? ''), $search)
                        || str_contains(strtolower($child['route'] ?? ''), $search)
                        || str_contains(strtolower($child['permission'] ?? ''), $search);

                    if (!$childMatchesSearch) {
                        continue;
                    }

                    if ($this->showOnlyActive && !$isChildActive) {
                        continue;
                    }

                    $processedChildren[] = [
                        'label' => $child['label'],
                        'route' => $child['route'] ?? null,
                        'params' => $child['params'] ?? null,
                        'permission' => $childPermissionMethod,
                        'required_perms' => $this->permissionMethodMapping[$childPermissionMethod] ?? ($childPermissionMethod ? [$childPermissionMethod] : []),
                        'level_code' => $child['level_code'] ?? null,
                        'icon' => $child['icon'] ?? null,
                        'is_active' => $isChildActive,
                    ];
                }

                $isParentActive = $parentPermissionPassed && $hasActiveChild;

                $parentMatchesSearch = empty($search)
                    || str_contains(strtolower($item['label'] ?? ''), $search)
                    || !empty($processedChildren);

                if ($this->showOnlyActive && !$isParentActive && empty($processedChildren)) {
                    continue;
                }

                if (!$parentMatchesSearch && empty($processedChildren)) {
                    continue;
                }

                $processedTree[] = [
                    'label' => $item['label'],
                    'key' => $groupKey,
                    'is_group' => true,
                    'permission' => $parentPermissionMethod,
                    'required_perms' => $this->permissionMethodMapping[$parentPermissionMethod] ?? ($parentPermissionMethod ? [$parentPermissionMethod] : []),
                    'icon' => $item['icon'] ?? null,
                    'is_active' => $isParentActive,
                    'children' => $processedChildren,
                    'active_children_count' => count(array_filter($processedChildren, fn($c) => $c['is_active'])),
                    'total_children_count' => count($processedChildren),
                ];
            } else {
                $isItemActive = $parentPermissionPassed;

                $itemMatchesSearch = empty($search)
                    || str_contains(strtolower($item['label'] ?? ''), $search)
                    || str_contains(strtolower($item['route'] ?? ''), $search)
                    || str_contains(strtolower($item['permission'] ?? ''), $search);

                if ($this->showOnlyActive && !$isItemActive) {
                    continue;
                }

                if (!$itemMatchesSearch) {
                    continue;
                }

                $processedTree[] = [
                    'label' => $item['label'],
                    'key' => $item['label'],
                    'route' => $item['route'] ?? null,
                    'is_group' => false,
                    'permission' => $parentPermissionMethod,
                    'required_perms' => $this->permissionMethodMapping[$parentPermissionMethod] ?? ($parentPermissionMethod ? [$parentPermissionMethod] : []),
                    'level_code' => $item['level_code'] ?? null,
                    'icon' => $item['icon'] ?? null,
                    'is_active' => $isItemActive,
                    'children' => [],
                ];
            }
        }

        return $processedTree;
    }

    /**
     * Compute summary statistics for the selected role/user
     */
    public function getSummaryStatsProperty(): array
    {
        $rawMenuItems = MenuHelper::getMenuItems();
        $grantedPermissions = $this->getGrantedPermissions();

        $totalSystemMenus = 0;
        $totalActiveMenus = 0;
        $totalInactiveMenus = 0;

        foreach ($rawMenuItems as $item) {
            if (isset($item['children'])) {
                foreach ($item['children'] as $child) {
                    $totalSystemMenus++;
                    $isActive = $this->checkPermission($child['permission'] ?? null, $grantedPermissions);
                    if ($isActive) {
                        $totalActiveMenus++;
                    } else {
                        $totalInactiveMenus++;
                    }
                }
            } else {
                $totalSystemMenus++;
                $isActive = $this->checkPermission($item['permission'] ?? null, $grantedPermissions);
                if ($isActive) {
                    $totalActiveMenus++;
                } else {
                    $totalInactiveMenus++;
                }
            }
        }

        return [
            'total_system_menus' => $totalSystemMenus,
            'total_active_menus' => $totalActiveMenus,
            'total_inactive_menus' => $totalInactiveMenus,
            'assigned_permissions_count' => count($grantedPermissions),
            'active_percentage' => $totalSystemMenus > 0 ? round(($totalActiveMenus / $totalSystemMenus) * 100) : 0,
        ];
    }

    public function render()
    {
        $connection = $this->getReadConnection();

        try {
            // Roles list using Role model on psql_conRead
            $rolesQuery = Role::on($connection)
                ->withCount('mappedPermissions');

            if (!empty($this->roleSearch)) {
                $rolesQuery->where('name', 'like', '%' . $this->roleSearch . '%');
            }
            $roles = $rolesQuery->orderBy('name')->get();

            // Selected Role details via Role model on psql_conRead
            $selectedRole = $this->selectedRoleId
                ? Role::on($connection)->with('mappedPermissions')->find($this->selectedRoleId)
                : null;
        } catch (\Throwable $e) {
            $roles = collect();
            $selectedRole = null;
        }

        try {
            // Users list using User model on psql_conRead
            $usersQuery = User::on($connection)
                ->with(['mappedRoles', 'mappedPermissions']);

            if (!empty($this->userSearch)) {
                $usersQuery->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->userSearch . '%')
                        ->orWhere('email', 'like', '%' . $this->userSearch . '%')
                        ->orWhere('mobile_no', 'like', '%' . $this->userSearch . '%')
                        ->orWhere('designation', 'like', '%' . $this->userSearch . '%');
                });
            }
            $users = $usersQuery->where('is_active', 1)->orderBy('name')->take(25)->get();

            // Selected User details via User model on psql_conRead
            $selectedUser = null;
            $userMappings = collect();
            $userSchemes = collect();

            if ($this->selectedUserId) {
                $selectedUser = User::on($connection)
                    ->with(['mappedRoles', 'mappedPermissions'])
                    ->find($this->selectedUserId);

                $userMappings = UserRoleSchemeOfficeMapping::on($connection)
                    ->where('user_id', $this->selectedUserId)
                    ->where('is_active', 1)
                    ->with(['Role', 'Scheme', 'Office'])
                    ->get();

                $schemeIds = $userMappings->pluck('scheme_id')->filter()->unique()->toArray();
                if (!empty($schemeIds)) {
                    $userSchemes = Scheme::on($connection)->whereIn('id', $schemeIds)->get();
                }
            }
        } catch (\Throwable $e) {
            $users = collect();
            $selectedUser = null;
            $userMappings = collect();
            $userSchemes = collect();
        }

        return view('livewire.admin-mgmt.role-wise-menu', [
            'roles' => $roles,
            'selectedRole' => $selectedRole,
            'users' => $users,
            'selectedUser' => $selectedUser,
            'userMappings' => $userMappings,
            'userSchemes' => $userSchemes,
            'menuTree' => $this->processedMenuTree,
            'stats' => $this->summaryStats,
            'grantedPermissions' => $this->getGrantedPermissions(),
        ]);
    }
}
