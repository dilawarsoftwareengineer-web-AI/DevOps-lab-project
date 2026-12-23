import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { App } from './app';
import { ApiService } from './core/api.service';

describe('App shell', () => {
  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [App],
      providers: [provideRouter([]), provideHttpClient(), provideHttpClientTesting()],
    }).compileComponents();
  });

  it('shows connected status when the health endpoint answers', async () => {
    const fixture = TestBed.createComponent(App);
    fixture.detectChanges();
    TestBed.inject(HttpTestingController)
      .expectOne('/api/health')
      .flush({ status: 'ok', service: 'backend-php', ml_service: 'ok', time: 'now' });
    await fixture.whenStable();
    fixture.detectChanges();
    expect(fixture.nativeElement.querySelector('[data-testid="api-status"]').textContent).toContain('connected');
  });

  it('shows unavailable status on API failure', async () => {
    const fixture = TestBed.createComponent(App);
    fixture.detectChanges();
    TestBed.inject(HttpTestingController).expectOne('/api/health').error(new ProgressEvent('error'));
    fixture.detectChanges();
    expect(fixture.nativeElement.querySelector('[data-testid="api-status"]').textContent).toContain('unavailable');
  });
});

describe('ApiService', () => {
  it('posts predictions to /api/predict', () => {
    TestBed.configureTestingModule({ providers: [provideHttpClient(), provideHttpClientTesting()] });
    const api = TestBed.inject(ApiService);
    api.predict({ Amount: 1 }).subscribe();
    const req = TestBed.inject(HttpTestingController).expectOne('/api/predict');
    expect(req.request.method).toBe('POST');
    expect(req.request.body).toEqual({ Amount: 1 });
  });
});
