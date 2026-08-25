import { Component, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { ApiService } from '../../../core/services/api.service';
import { Router } from '@angular/router';

@Component({
  selector: 'app-beneficiary-form',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule],
  template: `
    <div class="card">
      <h2 class="card-title">📝 New Beneficiary Registration (Annapurna Yojana)</h2>
      
      <div *ngIf="message" [style.background]="isSuccess ? '#dcfce7' : '#fee2e2'" [style.color]="isSuccess ? '#166534' : '#991b1b'" style="padding: 0.75rem; border-radius: 6px; margin-bottom: 1rem;">
        {{ message }}
      </div>

      <form [formGroup]="benForm" (ngSubmit)="save(false)">
        <!-- Personal Details Section -->
        <h4 style="color: #1e3c72; margin-bottom: 1rem;">1. Personal Details</h4>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
          <div class="form-group">
            <label>First Name *</label>
            <input type="text" formControlName="benFname" class="form-control" />
          </div>
          <div class="form-group">
            <label>Middle Name</label>
            <input type="text" formControlName="benMname" class="form-control" />
          </div>
          <div class="form-group">
            <label>Last Name</label>
            <input type="text" formControlName="benLname" class="form-control" />
          </div>
          <div class="form-group">
            <label>Gender *</label>
            <select formControlName="gender" class="form-control">
              <option value="">Select Gender</option>
              <option value="Male">Male</option>
              <option value="Female">Female</option>
              <option value="Other">Other</option>
            </select>
          </div>
          <div class="form-group">
            <label>Father's Name *</label>
            <input type="text" formControlName="fatherName" class="form-control" />
          </div>
          <div class="form-group">
            <label>Ration Card No *</label>
            <input type="text" formControlName="rationCardNo" class="form-control" />
          </div>
        </div>

        <!-- Address & Contact Section -->
        <h4 style="color: #1e3c72; margin: 1.5rem 0 1rem 0;">2. Address & Contact Information</h4>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
          <div class="form-group">
            <label>Mobile Number *</label>
            <input type="text" formControlName="mobileNo" class="form-control" />
          </div>
          <div class="form-group">
            <label>District Code *</label>
            <input type="number" formControlName="districtCode" class="form-control" />
          </div>
          <div class="form-group">
            <label>Block / ULB Code *</label>
            <input type="number" formControlName="blockUlbCode" class="form-control" />
          </div>
        </div>

        <!-- Bank Details Section -->
        <h4 style="color: #1e3c72; margin: 1.5rem 0 1rem 0;">3. Bank Account Details</h4>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
          <div class="form-group">
            <label>Bank Name *</label>
            <input type="text" formControlName="bankName" class="form-control" />
          </div>
          <div class="form-group">
            <label>Branch Name *</label>
            <input type="text" formControlName="branchName" class="form-control" />
          </div>
          <div class="form-group">
            <label>IFSC Code *</label>
            <input type="text" formControlName="bankIfsc" class="form-control" />
          </div>
          <div class="form-group">
            <label>Account Number *</label>
            <input type="text" formControlName="bankAccountNo" class="form-control" />
          </div>
        </div>

        <div style="display: flex; gap: 1rem; margin-top: 2rem;">
          <button type="button" class="btn btn-secondary" (click)="save(true)" [disabled]="isSubmitting">Save as Draft (Status 0)</button>
          <button type="submit" class="btn btn-primary" [disabled]="benForm.invalid || isSubmitting">Final Submit (Status 10)</button>
        </div>
      </form>
    </div>
  `
})
export class BeneficiaryFormComponent {
  private fb = inject(FormBuilder);
  private apiService = inject(ApiService);
  private router = inject(Router);

  isSubmitting = false;
  message = '';
  isSuccess = false;

  benForm = this.fb.group({
    benFname: ['', Validators.required],
    benMname: [''],
    benLname: [''],
    gender: ['', Validators.required],
    fatherName: ['', Validators.required],
    rationCardNo: ['', Validators.required],
    mobileNo: ['', [Validators.required, Validators.pattern('^[0-9]{10}$')]],
    districtCode: [301, Validators.required],
    blockUlbCode: [1001, Validators.required],
    bankName: ['', Validators.required],
    branchName: ['', Validators.required],
    bankIfsc: ['', Validators.required],
    bankAccountNo: ['', Validators.required]
  });

  save(isDraft: boolean) {
    if (!isDraft && this.benForm.invalid) return;

    this.isSubmitting = true;
    const payload = {
      ...this.benForm.value,
      isDraft
    };

    this.apiService.post('beneficiary/save', payload).subscribe({
      next: (res) => {
        this.isSubmitting = false;
        this.isSuccess = true;
        this.message = isDraft ? 'Application saved as Draft (Status 0).' : 'Application submitted successfully (Status 10).';
        setTimeout(() => this.router.navigate(['/inbox']), 1500);
      },
      error: (err) => {
        this.isSubmitting = false;
        this.isSuccess = false;
        this.message = 'Error submitting application: ' + err.message;
      }
    });
  }
}
