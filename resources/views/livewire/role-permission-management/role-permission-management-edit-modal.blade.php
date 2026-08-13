<div>
    @if($isOpen)
    <x-permission-edit-modal
        title="Role Access Control Manager"
        badge-label="Role Matrix"
        entity-label="Role Name"
        :entity-name="$roleName"
        :permissions="$permissions"
        save-action="updateRolePermission"
        footer-note="Live Matrix Editor: Permissions assigned here apply to all users mapped to this role."
    />
    @endif
</div>