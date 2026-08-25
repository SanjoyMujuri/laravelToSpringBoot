import { Component, OnInit, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ApiService } from '../../../core/services/api.service';
import { StatusBadgePipe } from '../../../shared/pipes/status-badge.pipe';
import { Beneficiary } from '../../../core/models/beneficiary.model';
import { FormsModule } from '@angular/forms';

@Component({
  selector: 'app-workflow-inbox',
  standalone: true,
  imports: [CommonModule, StatusBadgePipe, FormsModule],
  template: `
    <div class="card">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
        <h2 class="card-title" style="margin-bottom: 0;">📥 Workflow Inbox & Applications Processing</h2>
        
        <div style="display: flex; gap: 0.5rem; align-items: center;">
          <label style="font-size: 0.875rem; font-weight: 500;">Filter Status:</label>
          <select [(ngModel)]="selectedStatus" (change)="loadInbox()" class="form-control" style="width: auto;">
            <option [value]="10">Submitted (Status 10 - Verifier Inbox)</option>
            <option [value]="18">Verified (Status 18 - Approver Inbox)</option>
            <option [value]="30">Approved (Status 30)</option>
            <option [value]="0">Drafts (Status 0)</option>
            <option [value]="-100">Rejected (Status -100)</option>
          </select>
        </div>
      </div>

      <div *ngIf="isLoading" style="text-align: center; padding: 2rem; color: #64748b;">
        Loading applications...
      </div>

      <div class="table-responsive" *ngIf="!isLoading">
        <table class="data-table">
          <thead>
            <tr>
              <th>App ID</th>
              <th>Applicant Name</th>
              <th>Father Name</th>
              <th>Ration Card No</th>
              <th>Mobile</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr *ngFor="let item of items">
              <td><strong>#{{ item.applicationId }}</strong></td>
              <td>{{ item.benFname }} {{ item.benLname }}</td>
              <td>{{ item.fatherName }}</td>
              <td>{{ item.rationCardNo }}</td>
              <td>{{ item.contact?.mobileNo || 'N/A' }}</td>
              <td>
                <span class="badge" [ngClass]="(item.nextLevelRoleId | statusBadge).class">
                  {{ (item.nextLevelRoleId | statusBadge).label }}
                </span>
              </td>
              <td>
                <div style="display: flex; gap: 0.4rem;">
                  <button *ngIf="item.nextLevelRoleId === 10" class="btn btn-success" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;" (click)="openActionModal(item, 18, 'VERIFY')">Verify (18)</button>
                  <button *ngIf="item.nextLevelRoleId === 18" class="btn btn-primary" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;" (click)="openActionModal(item, 30, 'APPROVE')">Approve (30)</button>
                  <button *ngIf="item.nextLevelRoleId === 10 || item.nextLevelRoleId === 18" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;" (click)="openActionModal(item, -100, 'REJECT')">Reject (-100)</button>
                </div>
              </td>
            </tr>
            <tr *ngIf="items.length === 0">
              <td colspan="7" style="text-align: center; padding: 2rem; color: #94a3b8;">
                No applications found for Status {{ selectedStatus }}.
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Action Modal -->
      <div *ngIf="selectedItem" style="position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 1000;">
        <div class="card" style="width: 450px; background: white; padding: 1.5rem; border-radius: 8px;">
          <h3 style="margin-bottom: 1rem; color: #1e3c72;">Workflow Action: {{ actionType }}</h3>
          <p>Application ID: <strong>#{{ selectedItem.applicationId }}</strong> ({{ selectedItem.benFname }})</p>
          <p>Target Status: <strong>{{ targetStatus }}</strong></p>

          <div class="form-group" style="margin-top: 1rem;">
            <label>Remarks *</label>
            <textarea [(ngModel)]="remarks" class="form-control" rows="3" placeholder="Enter processing remarks..."></textarea>
          </div>

          <div style="display: flex; justify-content: flex-end; gap: 0.5rem; margin-top: 1.5rem;">
            <button class="btn btn-secondary" (click)="selectedItem = null">Cancel</button>
            <button class="btn btn-primary" [disabled]="!remarks || isProcessing" (click)="executeWorkflow()">Submit Action</button>
          </div>
        </div>
      </div>
    </div>
  `
})
export class WorkflowInboxComponent implements OnInit {
  private apiService = inject(ApiService);

  selectedStatus = 10;
  isLoading = false;
  items: Beneficiary[] = [];

  // Modal controls
  selectedItem: Beneficiary | null = null;
  targetStatus = 18;
  actionType = '';
  remarks = '';
  isProcessing = false;

  ngOnInit() {
    this.loadInbox();
  }

  loadInbox() {
    this.isLoading = true;
    this.apiService.get<any>('workflow/inbox', { status: this.selectedStatus }).subscribe({
      next: (res) => {
        this.isLoading = false;
        if (res.data?.content) {
          this.items = res.data.content;
        } else {
          this.items = [];
        }
      },
      error: () => {
        this.isLoading = false;
        this.items = [];
      }
    });
  }

  openActionModal(item: Beneficiary, targetStatus: number, actionType: string) {
    this.selectedItem = item;
    this.targetStatus = targetStatus;
    this.actionType = actionType;
    this.remarks = '';
  }

  executeWorkflow() {
    if (!this.selectedItem || !this.remarks) return;

    this.isProcessing = true;
    const payload = {
      applicationId: this.selectedItem.applicationId,
      targetStatus: this.targetStatus,
      actionType: this.actionType,
      remarks: this.remarks
    };

    this.apiService.post('workflow/action', payload).subscribe({
      next: () => {
        this.isProcessing = false;
        this.selectedItem = null;
        this.loadInbox();
      },
      error: () => {
        this.isProcessing = false;
      }
    });
  }
}
