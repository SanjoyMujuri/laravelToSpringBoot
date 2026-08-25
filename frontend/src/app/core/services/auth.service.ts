import { Injectable, signal } from '@angular/core';
import { ApiService } from './api.service';
import { JwtAuthResponse } from '../models/auth.model';
import { Observable, tap } from 'rxjs';
import { Router } from '@angular/router';

@Injectable({
  providedIn: 'root'
})
export class AuthService {
  private readonly TOKEN_KEY = 'annapurna_jwt_token';
  private readonly USER_KEY = 'annapurna_user_info';

  currentUser = signal<JwtAuthResponse | null>(this.getStoredUser());

  constructor(private apiService: ApiService, private router: Router) {}

  login(credentials: { username: string; password: String }): Observable<any> {
    return this.apiService.post<JwtAuthResponse>('auth/login', credentials).pipe(
      tap(response => {
        if (response.success && response.data) {
          this.setSession(response.data);
        }
      })
    );
  }

  private setSession(authData: JwtAuthResponse): void {
    localStorage.setItem(this.TOKEN_KEY, authData.accessToken);
    localStorage.setItem(this.USER_KEY, JSON.stringify(authData));
    this.currentUser.set(authData);
  }

  logout(): void {
    localStorage.removeItem(this.TOKEN_KEY);
    localStorage.removeItem(this.USER_KEY);
    this.currentUser.set(null);
    this.router.navigate(['/login']);
  }

  getToken(): string | null {
    return localStorage.getItem(this.TOKEN_KEY);
  }

  isAuthenticated(): boolean {
    return !!this.getToken();
  }

  private getStoredUser(): JwtAuthResponse | null {
    const data = localStorage.getItem(this.USER_KEY);
    return data ? JSON.parse(data) : null;
  }
}
