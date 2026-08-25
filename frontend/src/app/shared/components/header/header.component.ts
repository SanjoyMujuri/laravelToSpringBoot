import { Component, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { AuthService } from '../../../core/services/auth.service';

@Component({
  selector: 'app-header',
  standalone: true,
  imports: [CommonModule],
  template: `
    <header class="header-bar">
      <div class="brand">
        <div class="logo-badge">AY</div>
        <div>
          <h1>Annapurna Yojana</h1>
          <small style="opacity: 0.8; font-size: 0.75rem;">Department of Food & Supplies</small>
        </div>
      </div>
      <div class="user-info" *ngIf="user()">
        <span class="user-badge">👤 {{ user()?.name }} ({{ user()?.roles?.[0] || 'User' }})</span>
        <button class="btn-logout" (click)="logout()">Logout</button>
      </div>
    </header>
  `
})
export class HeaderComponent {
  authService = inject(AuthService);
  user = this.authService.currentUser;

  logout() {
    this.authService.logout();
  }
}
