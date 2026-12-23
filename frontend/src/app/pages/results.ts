import { DatePipe } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { ApiService, StoredResult } from '../core/api.service';

@Component({
  selector: 'app-results',
  imports: [DatePipe],
  template: `
    <div class="page-shell">
      <section class="panel">
        <h2>Prediction history</h2>
        @if (loading()) { <p><span class="spinner"></span>Loading…</p> }
        @if (error()) { <div class="toast error" role="alert">{{ error() }}</div> }
        @if (!loading() && !error() && items().length === 0) { <p>No predictions have been stored yet.</p> }
        @if (items().length > 0) {
          <p class="small-note">{{ total() }} stored prediction(s).</p>
          <table data-testid="results-table">
            <thead><tr><th>#</th><th>When (UTC)</th><th>Decision</th><th>Probability</th><th>Amount</th></tr></thead>
            <tbody>
              @for (r of items(); track r.id) {
                <tr><td>{{ r.id }}</td><td>{{ r.created_at | date: 'medium' : 'UTC' }}</td><td>{{ r.label }}</td>
                  <td>{{ r.probability === null ? 'n/a' : r.probability.toFixed(4) }}</td><td>{{ r.features['Amount'] }}</td></tr>
              }
            </tbody>
          </table>
        }
      </section>
    </div>
  `,
})
export class Results implements OnInit {
  private readonly api = inject(ApiService);
  readonly items = signal<StoredResult[]>([]);
  readonly total = signal(0);
  readonly loading = signal(true);
  readonly error = signal('');

  ngOnInit(): void {
    this.api.results().subscribe({
      next: (r) => { this.items.set(r.items); this.total.set(r.total); this.loading.set(false); },
      error: () => { this.error.set('Could not load results from the backend API.'); this.loading.set(false); },
    });
  }
}
