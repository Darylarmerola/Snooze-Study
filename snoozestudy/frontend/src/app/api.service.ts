import { Injectable } from '@angular/core';
import { HttpClient, HttpHeaders, HttpParams } from '@angular/common/http';

// Central place for API calls. The Angular frontend now communicates with Lumen 10.
@Injectable({ providedIn: 'root' })
export class ApiService {
  // Use the same computer name/IP as the Angular page. This supports localhost
  // and LAN access (for example, opening the app from a phone on the same Wi-Fi).
  private get API_URL(): string {
    const host = typeof window !== 'undefined' ? window.location.hostname : 'localhost';
    const protocol = typeof window !== 'undefined' && window.location.protocol === 'https:' ? 'https:' : 'http:';
    return `${protocol}//${host}:8000/`;
  }

  constructor(private http: HttpClient) {}

  // Attach the saved bearer token to protected API requests.
  private options(params?: HttpParams) {
    return {
      headers: new HttpHeaders({
        Authorization: `Bearer ${localStorage.getItem('snooze_token') || ''}`
      }),
      params
    };
  }

  // The action parameter keeps the existing frontend API calls compatible.
  get(action: string, page?: number) {
    let params = new HttpParams().set('action', action);
    if (page !== undefined) params = params.set('page', page);
    return this.http.get<any>(this.API_URL, this.options(params));
  }

  post(action: string, body: any) {
    return this.http.post<any>(this.API_URL + `?action=${action}`, body, this.options());
  }

  put(action: string, id: number, body: any) {
    return this.http.put<any>(this.API_URL + `?action=${action}&id=${id}`, body, this.options());
  }

  delete(action: string, id: number) {
    return this.http.delete<any>(this.API_URL + `?action=${action}&id=${id}`, this.options());
  }
}
