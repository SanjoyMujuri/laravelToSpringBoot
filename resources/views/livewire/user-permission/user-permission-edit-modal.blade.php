<div>
    @if($isOpen)
    <x-permission-edit-modal
        title="User Permission Manager"
        badge-label="Direct Permissions"
        entity-label="User Name"
        :entity-name="$userName"
        :permissions="$permissions"
        save-action="updateUserPermission"
        footer-note="Live User Matrix Editor: Direct permissions for selected scheme."
    />
    @endif
</div>
