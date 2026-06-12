<div>
    <div class="card card-custom">
        <div class="card-header flex-wrap border-0 pt-6 pb-0">
            <div class="card-title">
                <h3 class="card-label">Edit Application List</h3>
            </div>
        </div>

        <div class="card-body">
            <!-- Filter & Search -->
            <div class="row mb-8">
                <div class="col-lg-3 mb-lg-0 mb-6">
                    <label>Filter by Mode:</label>
                    <select wire:model.live="createModeFilter" class="form-control datatable-input">
                        <option value="">All</option>
                        <option value="O">Online</option>
                        <option value="C">Camp</option>
                    </select>
                </div>
                <div class="col-lg-3 mb-lg-0 mb-6">
                    <label>Search:</label>
                    <input type="text" wire:model.live.debounce.500ms="search" class="form-control datatable-input" placeholder="Application ID, Aadhaar or Mobile" />
                </div>
            </div>

            <!-- Table -->
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-checkable">
                    <thead>
                        <tr>
                            <th>Application ID</th>
                            <th>Applicant Name</th>
                            <th>Mobile No</th>
                            <th>Aadhaar No</th>
                            <th>Mode</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($applications as $app)
                            <tr>
                                <td>{{ $app->application_id }}</td>
                                
                                @if($editingMemberId == $app->member_id)
                                    <td>
                                        <input type="text" class="form-control" wire:model="editData.member_name">
                                        @error('editData.member_name') <span class="text-danger small">{{ $message }}</span> @enderror
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" wire:model="editData.mobile_no">
                                        @error('editData.mobile_no') <span class="text-danger small">{{ $message }}</span> @enderror
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" wire:model="editData.aadhaar_no">
                                        @error('editData.aadhaar_no') <span class="text-danger small">{{ $message }}</span> @enderror
                                    </td>
                                    <td>{{ $app->create_mode }}</td>
                                    <td>{{ $app->application_status }}</td>
                                    <td>
                                        <button wire:click="update" class="btn btn-sm btn-success mr-2" title="Save">
                                            <i class="fa fa-check"></i> Save
                                        </button>
                                        <button wire:click="cancelEdit" class="btn btn-sm btn-secondary" title="Cancel">
                                            <i class="fa fa-times"></i> Cancel
                                        </button>
                                    </td>
                                @else
                                    <td>{{ $app->member_name }}</td>
                                    <td>{{ $app->mobile_no }}</td>
                                    <td>{{ $app->aadhaar_no }}</td>
                                    <td>{{ $app->create_mode }}</td>
                                    <td>{{ $app->application_status }}</td>
                                    <td>
                                        <button wire:click="edit({{ $app->member_id }})" class="btn btn-sm btn-primary" title="Edit">
                                            <i class="fa fa-edit"></i> Edit
                                        </button>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center">No applications found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            <div class="mt-4">
                {{ $applications->links() }}
            </div>
        </div>
    </div>
</div>
