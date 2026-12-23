import { Routes } from '@angular/router';

export const routes: Routes = [
  { path: '', pathMatch: 'full', redirectTo: 'dashboard' },
  { path: 'dashboard', title: 'Dashboard', loadComponent: () => import('./pages/dashboard').then((m) => m.Dashboard) },
  { path: 'predict', title: 'Predict', loadComponent: () => import('./pages/predict').then((m) => m.Predict) },
  { path: 'results', title: 'Results', loadComponent: () => import('./pages/results').then((m) => m.Results) },
  { path: '**', redirectTo: 'dashboard' },
];
