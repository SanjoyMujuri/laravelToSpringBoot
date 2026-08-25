import { Component, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { AuthService } from '../../../core/services/auth.service';

@Component({
  selector: 'app-login',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule],
  template: `
    <div style="display: flex; justify-content: center; align-items: center; min-height: 80vh;">
      <div class="card" style="width: 400px; padding: 2.5rem;">
        <div style="text-align: center; margin-bottom: 2rem;">
          <h2 style="color: #1e3c72; font-weight: 700;">Annapurna Yojana</h2>
          <p style="color: #64748b; font-size: 0.875rem;">Enterprise Application Portal</p>
        </div>

        <div *ngIf="errorMessage" style="background: #fee2e2; color: #991b1b; padding: 0.75rem; border-radius: 6px; margin-bottom: 1rem; font-size: 0.875rem;">
          {{ errorMessage }}
        </div>

        <form [formGroup]="loginForm" (ngSubmit)="onSubmit()">
          <div class="form-group">
            <label for="username">User Credentials / Mobile</label>
            <input id="username" type="text" formControlName="username" class="form-control" placeholder="Enter username or mobile" />
          </div>

          <div class="form-group">
            <label for="password">Password</label>
            <input id="password" type="password" formControlName="password" class="form-control" placeholder="Enter password" />
          </div>

          <button type="submit" [disabled]="loginForm.invalid || isLoading" class="btn btn-primary" style="width: 100%; margin-top: 1rem;">
            {{ isLoading ? 'Authenticating...' : 'Login' }}
          </button>
        </form>
      </div>
    </div>
  `
})
export class LoginComponent {
  private fb = inject(FormBuilder);
  private authService = inject(AuthService);
  private router = inject(Router);

  isLoading = false;
  errorMessage = '';

  loginForm = this.fb.group({
    username: ['', [Validators.required]],
    password: ['', [Validators.required]]
  });

  onSubmit() {
    if (this.loginForm.invalid) return;

    this.isLoading = true;
    this.errorMessage = '';

    const credentials = {
      username: this.loginForm.value.username!,
      password: this.loginForm.value.password!
    };

    this.authService.login(credentials).subscribe({
      next: (res) => {
        this.isLoading = false;
        this.router.navigate(['/dashboard']);
      },
      error: (err) => {
        this.isLoading = false;
        this.errorMessage = 'Invalid credentials or connection error.';
      }
    });
  }
}
