import { HttpErrorResponse } from '@angular/common/http';
import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { HttpClient } from '@angular/common/http';
import { ApiService, PredictionResponse } from '../core/api.service';
import { FEATURE_SCHEMA } from '../feature-schema';

interface SampleRow { source_row_index: number; actual_class: number; features: Record<string, number> }

@Component({
  selector: 'app-predict',
  imports: [FormsModule],
  template: `
    <div class="page-shell">
      <section class="panel form-card">
        <div class="section-heading"><h2>Transaction prediction</h2></div>
        <p class="small-note">Load a real row sampled from the dataset, or enter the 30 features manually.</p>
        <div class="btn-row">
          @for (s of samples(); track s.source_row_index) {
            <button type="button" class="btn-secondary" (click)="load(s)">
              Row {{ s.source_row_index }} (actual: {{ s.actual_class === 1 ? 'fraud' : 'legit' }})
            </button>
          }
        </div>
        <form (ngSubmit)="submit()" #f="ngForm">
          <div class="field-grid">
            @for (field of fields; track field.name) {
              <div class="field">
                <label [for]="field.name">{{ field.label }}</label>
                <input [id]="field.name" [name]="field.name" type="number" [min]="field.min" [max]="field.max"
                       [step]="field.step" required [(ngModel)]="form[field.name]" />
              </div>
            }
          </div>
          <div class="actions">
            <button type="submit" data-testid="predict-btn" [disabled]="loading() || !f.valid">
              {{ loading() ? 'Running prediction…' : 'Predict' }}
            </button>
          </div>
        </form>
        @if (loading()) { <p><span class="spinner"></span>Contacting backend…</p> }
        @if (error()) { <div class="toast error" role="alert">{{ error() }}</div> }
        @if (result(); as r) {
          <div class="toast success" role="status">Prediction saved as result #{{ r.id }}.</div>
          <div class="result-box" data-testid="prediction-result">
            <h3>Prediction result</h3>
            <div class="result-row"><span>Decision</span><strong data-testid="label">{{ r.label }}</strong></div>
            <div class="result-row"><span>Fraud probability</span>
              <strong>{{ r.probability === null ? 'n/a' : r.probability.toFixed(4) }}</strong></div>
            <div class="result-row"><span>Model</span><strong>{{ r.model_name }} v{{ r.model_version }}</strong></div>
          </div>
        }
      </section>
    </div>
  `,
})
export class Predict {
  private readonly api = inject(ApiService);
  private readonly http = inject(HttpClient);
  readonly fields = FEATURE_SCHEMA;
  form: Record<string, number> = Object.fromEntries(FEATURE_SCHEMA.map((f) => [f.name, f.defaultValue]));
  readonly samples = signal<SampleRow[]>([]);
  readonly loading = signal(false);
  readonly error = signal('');
  readonly result = signal<PredictionResponse | null>(null);

  constructor() {
    this.http.get<{ rows: SampleRow[] }>('samples/sample_transactions.json').subscribe({
      next: (d) => this.samples.set(d.rows),
      error: () => undefined,
    });
  }

  load(row: SampleRow): void {
    this.form = { ...row.features };
    this.result.set(null);
    this.error.set('');
  }

  submit(): void {
    this.loading.set(true);
    this.error.set('');
    this.result.set(null);
    this.api.predict({ ...this.form }).subscribe({
      next: (r) => { this.result.set(r); this.loading.set(false); },
      error: (e: HttpErrorResponse) => {
        const details = (e.error?.details as string[] | undefined)?.join(' ');
        this.error.set(details || e.error?.error || 'The prediction API is unavailable. Please retry.');
        this.loading.set(false);
      },
    });
  }
}
