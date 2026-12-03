import { Injectable } from '@angular/core';
import { HttpClient, HttpHeaders } from '@angular/common/http';

// Central place for API calls. Change API_URL if your PHP server uses another address.
@Injectable({ providedIn: 'root' })
export class ApiService {
  private API_URL = 'http://localhost:8000/api.php';
  constructor(private http: HttpClient) {}
  private options() { return { headers: new HttpHeaders({ Authorization: `Bearer ${localStorage.getItem('snooze_token') || ''}` }) }; }
  get(action: string) { return this.http.get<any>(`${this.API_URL}?action=${action}`, this.options()); }
  post(action: string, body: any) { return this.http.post<any>(`${this.API_URL}?action=${action}`, body, this.options()); }
  put(action: string, id: number, body: any) { return this.http.put<any>(`${this.API_URL}?action=${action}&id=${id}`, body, this.options()); }
  delete(action: string, id: number) { return this.http.delete<any>(`${this.API_URL}?action=${action}&id=${id}`, this.options()); }
}
