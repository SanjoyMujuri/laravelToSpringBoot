import { Routes } from '@angular/router';
import { authGuard } from './core/guards/auth.guard';
import { LoginComponent } from './features/auth/login/login.component';
import { DashboardComponent } from './features/dashboard/dashboard.component';
import { BeneficiaryFormComponent } from './features/beneficiary/beneficiary-form/beneficiary-form.component';
import { WorkflowInboxComponent } from './features/workflow/workflow-inbox/workflow-inbox.component';

export const routes: Routes = [
  { path: '', redirectTo: 'dashboard', pathMatch: 'full' },
  { path: 'login', component: LoginComponent },
  { path: 'dashboard', component: DashboardComponent, canActivate: [authGuard] },
  { path: 'inbox', component: WorkflowInboxComponent, canActivate: [authGuard] },
  { path: 'beneficiary/new', component: BeneficiaryFormComponent, canActivate: [authGuard] },
  { path: '**', redirectTo: 'dashboard' }
];
