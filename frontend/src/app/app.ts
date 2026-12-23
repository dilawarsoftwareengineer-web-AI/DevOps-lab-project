import { Component, OnInit, inject, signal } from '@angular/core';
import { RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { ApiService } from './core/api.service';

@Component({
  selector: 'app-root',
  imports: [RouterOutlet, RouterLink, RouterLinkActive],
  template: `
    <nav class="topbar" aria-label="Main navigation">
      <span class="brand">Fraud Detection Research</span>
      <a routerLink="/dashboard" routerLinkActive="active">Dashboard</a>
      <a routerLink="/predict" routerLinkActive="active">Predict</a>
      <a routerLink="/results" routerLinkActive="active">Results</a>
      <span class="api-badge" [class]="'api-badge ' + apiState()" data-testid="api-status">
        API: {{ apiLabel() }}
      </span>
    </nav>
    <router-outlet />
  `,
})
export class App implements OnInit {
  private readonly api = inject(ApiService);
  readonly apiState = signal<'wait' | 'ok' | 'down'>('wait');
  readonly apiLabel = signal('checking…');

  ngOnInit(): void {
    this.api.health().subscribe({
      next: (h) => {
        this.apiState.set('ok');
        this.apiLabel.set(`connected (ML ${h.ml_service})`);
      },
      error: () => {
        this.apiState.set('down');
        this.apiLabel.set('unavailable');
      },
    });
  }
}
