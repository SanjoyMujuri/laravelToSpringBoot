import { Component, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterOutlet } from '@angular/router';
import { HeaderComponent } from './shared/components/header/header.component';
import { SidebarComponent } from './shared/components/sidebar/sidebar.component';
import { AuthService } from './core/services/auth.service';

@Component({
  selector: 'app-root',
  standalone: true,
  imports: [CommonModule, RouterOutlet, HeaderComponent, SidebarComponent],
  template: `
    <div style="display: flex; flex-direction: column; min-height: 100vh;">
      <app-header *ngIf="authService.isAuthenticated()"></app-header>

      <div class="app-container" style="flex: 1;">
        <app-sidebar *ngIf="authService.isAuthenticated()"></app-sidebar>
        
        <main class="main-content">
          <router-outlet></router-outlet>
        </main>
      </div>
    </div>
  `
})
export class AppComponent {
  authService = inject(AuthService);
}
