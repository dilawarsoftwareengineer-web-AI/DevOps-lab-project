import { DecimalPipe } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { ApiService, DatasetInfo, ResearchResponse } from '../core/api.service';

@Component({
  selector: 'app-dashboard',
  imports: [DecimalPipe],
  template: `
    <div class="page-shell">
      <header class="hero">
        <span class="eyebrow">ML research dashboard</span>
        <h1>Credit Card Fraud Detection</h1>
        <p>Reproducible benchmark on the real ULB dataset, served through Angular, a PHP REST API and a Python ML microservice.</p>
      </header>

      @if (loading()) { <p><span class="spinner"></span>Loading research data…</p> }
      @if (error()) { <div class="toast error" role="alert">{{ error() }}</div> }

      <main class="content-grid">
        @if (research(); as r) {
          <section class="panel overview">
            <h2>Research overview</h2>
            <p><strong>Baseline paper:</strong> {{ r.baseline_paper }}</p>
            <p><strong>Objective:</strong> {{ r.objective }}</p>
            <p><strong>Contribution:</strong> {{ r.contribution }}</p>
          </section>
        }
        @if (dataset(); as d) {
          <section class="panel stats">
            <h2>Dataset</h2>
            <div class="stat-grid">
              <div><strong>Rows</strong><span>{{ d.rows | number }}</span></div>
              <div><strong>Fraud</strong><span>{{ d.fraud_count }}</span></div>
              <div><strong>Legitimate</strong><span>{{ d.legitimate_count | number }}</span></div>
              <div><strong>Fraud rate</strong><span>{{ d.fraud_rate_percent }}%</span></div>
            </div>
            <p class="small-note">{{ d.split }}. {{ d.note }}</p>
          </section>
        }
        @if (research()?.metrics; as m) {
          <section class="panel metrics">
            <h2>Model comparison (held-out test set)</h2>
            <table>
              <thead><tr><th>Model</th><th>Accuracy</th><th>Precision</th><th>Recall</th><th>F1</th><th>ROC-AUC</th><th>PR-AUC</th></tr></thead>
              <tbody>
                @for (row of m.models; track row.model_name) {
                  <tr>
                    <td>{{ row.model_name }}</td>
                    <td>{{ row.accuracy | number: '1.4-4' }}</td><td>{{ row.precision | number: '1.4-4' }}</td>
                    <td>{{ row.recall | number: '1.4-4' }}</td><td>{{ row.f1 | number: '1.4-4' }}</td>
                    <td>{{ row.roc_auc | number: '1.4-4' }}</td><td>{{ row.pr_auc | number: '1.4-4' }}</td>
                  </tr>
                }
              </tbody>
            </table>
            <p class="small-note">Accuracy is misleading at 0.17% fraud; compare precision, recall, F1 and PR-AUC.</p>
          </section>
        }
      </main>
    </div>
  `,
})
export class Dashboard implements OnInit {
  private readonly api = inject(ApiService);
  readonly research = signal<ResearchResponse | null>(null);
  readonly dataset = signal<DatasetInfo | null>(null);
  readonly loading = signal(true);
  readonly error = signal('');

  ngOnInit(): void {
    this.api.research().subscribe({
      next: (r) => { this.research.set(r); this.loading.set(false); },
      error: () => { this.error.set('Could not load research data from the backend API.'); this.loading.set(false); },
    });
    this.api.dataset().subscribe({ next: (d) => this.dataset.set(d), error: () => undefined });
  }
}
