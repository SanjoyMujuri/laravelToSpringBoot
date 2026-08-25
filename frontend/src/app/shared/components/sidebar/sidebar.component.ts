import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule } from '@angular/router';

@Component({
  selector: 'app-sidebar',
  standalone: true,
  imports: [CommonModule, RouterModule],
  template: `
    <aside class="sidebar">
      <ul class="nav-list">
        <li class="nav-item">
          <a routerLink="/dashboard" routerLinkActive="active">📊 Dashboard</a>
        </li>
        <li class="nav-item">
          <a routerLink="/inbox" routerLinkActive="active">📥 Action Inbox</a>
        </li>
        <li class="nav-item">
          <a routerLink="/beneficiary/new" routerLinkActive="active">📝 New Application</a>
        </li>
      </ul>
    </aside>
  `
})
export class SidebarComponent {}
