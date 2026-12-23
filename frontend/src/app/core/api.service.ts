import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../environments/environment';

export interface HealthResponse { status: string; service: string; ml_service: string; time: string }
export interface ModelMetric {
  model_name: string; accuracy: number; precision: number; recall: number; f1: number; roc_auc: number; pr_auc: number;
}
export interface ResearchResponse {
  status: string; title: string; baseline_paper: string; objective: string; contribution: string;
  metrics: { rows: number; random_seed: number; models: ModelMetric[] } | null;
}
export interface DatasetInfo {
  status: string; name: string; rows: number; target: string; fraud_count: number;
  legitimate_count: number; fraud_rate_percent: number; split: string; note: string;
}
export interface ModelsResponse {
  status: string;
  selected: { model_name: string; model_version: string; feature_names: string[]; metrics: Record<string, unknown> };
  comparison: ModelMetric[];
}
export interface PredictionResponse {
  status: string; id: number; prediction: number; label: string; probability: number | null;
  model_name: string | null; model_version: string | null;
}
export interface StoredResult {
  id: number; created_at: string; prediction: number; label: string; probability: number | null;
  model_version: string | null; features: Record<string, number>;
}
export interface ResultsResponse { status: string; total: number; items: StoredResult[] }

/** Single gateway to the PHP REST API. The frontend never talks to the ML service directly. */
@Injectable({ providedIn: 'root' })
export class ApiService {
  private readonly http = inject(HttpClient);
  private readonly base = environment.apiBaseUrl;

  health(): Observable<HealthResponse> { return this.http.get<HealthResponse>(`${this.base}/health`); }
  research(): Observable<ResearchResponse> { return this.http.get<ResearchResponse>(`${this.base}/research`); }
  dataset(): Observable<DatasetInfo> { return this.http.get<DatasetInfo>(`${this.base}/dataset/info`); }
  models(): Observable<ModelsResponse> { return this.http.get<ModelsResponse>(`${this.base}/models`); }
  predict(payload: Record<string, number>): Observable<PredictionResponse> {
    return this.http.post<PredictionResponse>(`${this.base}/predict`, payload);
  }
  results(limit = 20): Observable<ResultsResponse> {
    return this.http.get<ResultsResponse>(`${this.base}/results`, { params: new HttpParams().set('limit', limit) });
  }
}
