import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';

@Component({
  selector: 'app-dashboard',
  standalone: true,
  imports: [CommonModule],
  template: `
    <div class="card">
      <h2 class="card-title">📊 Operational Dashboard (Annapurna Yojana System)</h2>
      
      <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem; margin-top: 1.5rem;">
        <div style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%); color: white; padding: 1.5rem; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
          <div style="font-size: 0.875rem; opacity: 0.8;">Total Submitted Applications</div>
          <div style="font-size: 2.2rem; font-weight: 700; margin-top: 0.5rem;">1,248</div>
        </div>

        <div style="background: linear-gradient(135deg, #f39c12 0%, #f1c40f 100%); color: white; padding: 1.5rem; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
          <div style="font-size: 0.875rem; opacity: 0.8;">Pending Verifier Review (Status 10)</div>
          <div style="font-size: 2.2rem; font-weight: 700; margin-top: 0.5rem;">342</div>
        </div>

        <div style="background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); color: white; padding: 1.5rem; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
          <div style="font-size: 0.875rem; opacity: 0.8;">Approved Beneficiaries (Status 30)</div>
          <div style="font-size: 2.2rem; font-weight: 700; margin-top: 0.5rem;">815</div>
        </div>

        <div style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); color: white; padding: 1.5rem; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
          <div style="font-size: 0.875rem; opacity: 0.8;">Rejected Applications</div>
          <div style="font-size: 2.2rem; font-weight: 700; margin-top: 0.5rem;">91</div>
        </div>
      </div>
    </div>
  `
})
export class DashboardComponent {}
