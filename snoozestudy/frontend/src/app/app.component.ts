import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { ApiService } from './api.service';

// Main screen component: handles login, navigation, forms, and dashboard data.
@Component({ selector: 'app-root', standalone: true, imports: [CommonModule, FormsModule], templateUrl: './app.component.html' })
export class AppComponent {
  user: any = JSON.parse(localStorage.getItem('snooze_user') || 'null');
  page = 'Dashboard'; message = ''; error = '';
  login = { username: '', password: '' };
  register = { username: '', password: '', first_name: '', last_name: '', age: 18, gender: 'Prefer not to say' };
  stats: any = { total_tasks: 0, completed: 0, study_hours: 0, sleep_hours: 0 };
  tasks: any[] = []; logs: any[] = []; accounts: any[] = []; history: any[] = [];
  taskForm: any = { subject: '', task_name: '', difficulty: 'Medium', deadline: new Date().toISOString().slice(0,10), estimated_hours: 1, status: 'Pending' };
  sleepForm: any = { sleep_date: new Date().toISOString().slice(0,10), bedtime: '22:00', wake_time: '06:00' };
  profile: any = {};
  constructor(private api: ApiService) { if (this.user) this.loadPage(); }
  notify(text: string, isError = false) { this.message = isError ? '' : text; this.error = isError ? text : ''; }
  loginUser() { this.api.post('login', this.login).subscribe({ next: r => { localStorage.setItem('snooze_token', r.token); localStorage.setItem('snooze_user', JSON.stringify(r.user)); this.user=r.user; this.notify('Welcome to SnoozeStudy!'); this.loadPage(); }, error: e => this.notify(e.error?.message || 'Unable to log in.', true) }); }
  registerUser() { this.api.post('register', this.register).subscribe({ next: r => { this.notify(r.message); this.register={username:'',password:'',first_name:'',last_name:'',age:18,gender:'Prefer not to say'}; }, error: e => this.notify(e.error?.message || 'Registration failed.', true) }); }
  logout() { this.api.post('logout', {}).subscribe({ complete: () => this.clearSession(), error: () => this.clearSession() }); }
  clearSession() { localStorage.removeItem('snooze_token'); localStorage.removeItem('snooze_user'); this.user=null; this.page='Dashboard'; }
  go(page: string) { this.page=page; this.message=''; this.error=''; this.loadPage(); }
  loadPage() {
    if (!this.user) return;
    if (this.user.role === 'admin') { this.api.get('accounts').subscribe(r => this.accounts=r.accounts || []); return; }
    if (this.page === 'Dashboard') this.api.get('dashboard').subscribe(r => { this.stats=r.stats; this.tasks=r.recent_tasks || []; });
    if (this.page === 'My Tasks') this.api.get('tasks').subscribe(r => this.tasks=r.tasks || []);
    if (this.page === 'Sleep Tracker') this.api.get('sleep').subscribe(r => this.logs=r.logs || []);
    if (this.page === 'History') this.api.get('history').subscribe(r => this.history=r.sleep_history || []);
    if (this.page === 'My Profile') this.api.get('me').subscribe(r => this.profile=r.user);
    if (this.page === 'Analytics') this.api.get('analytics').subscribe(r => { this.logs=r.sleep || []; this.tasks=r.study || []; });
  }
  addTask() { this.api.post('tasks', this.taskForm).subscribe({next:r=>{this.notify(r.message);this.taskForm={subject:'',task_name:'',difficulty:'Medium',deadline:new Date().toISOString().slice(0,10),estimated_hours:1,status:'Pending'};this.loadPage();},error:e=>this.notify(e.error?.message||'Could not save task.',true)}); }
  changeTask(task: any) { const updated={...task,status:task.status==='Completed'?'Pending':'Completed'}; this.api.put('tasks',task.id,updated).subscribe(()=>this.loadPage()); }
  editTask(t:any) { const name=prompt('Task name',t.task_name); if(name===null)return; const subject=prompt('Subject',t.subject); if(subject===null)return; const deadline=prompt('Deadline (YYYY-MM-DD)',t.deadline); if(deadline===null)return; const hours=prompt('Estimated study hours',t.estimated_hours); if(hours===null)return; this.api.put('tasks',t.id,{...t,task_name:name,subject,deadline,estimated_hours:Number(hours)}).subscribe(()=>{this.notify('Task updated.');this.loadPage();}); }
  deleteTask(id: number) { if(confirm('Delete this task?')) this.api.delete('tasks',id).subscribe(()=>{this.notify('Task deleted.');this.loadPage();}); }
  saveSleep() { this.api.post('sleep',this.sleepForm).subscribe({next:r=>{this.notify(`Sleep record saved: ${r.duration_hours} hours.`);this.loadPage();},error:e=>this.notify(e.error?.message||'Could not save sleep record.',true)}); }
  deleteSleep(id:number) { if(confirm('Delete this sleep record?')) this.api.delete('sleep',id).subscribe(()=>this.loadPage()); }
  saveProfile() { this.api.put('profile',this.user.id,this.profile).subscribe(r=>this.notify(r.message)); }
  deleteAccount(id:number) { if(confirm('Permanently delete this student account?')) this.api.delete('accounts',id).subscribe(r=>{this.notify(r.message);this.loadPage();}); }
  editAccount(a:any) { const first=prompt('First name',a.first_name); if(first===null)return; const last=prompt('Last name',a.last_name); if(last===null)return; const username=prompt('Username',a.username); if(username===null)return; const age=prompt('Age',a.age); if(age===null)return; const gender=prompt('Gender',a.gender||''); if(gender===null)return; this.api.put('accounts',a.id,{first_name:first,last_name:last,username,age,gender}).subscribe(()=>{this.notify('Account updated.');this.loadPage();}); }
  studyWidth(hours: number) { return Math.min(100, Number(hours) * 12); }
  sleepWidth(hours: number) { return Math.min(100, Number(hours) / 12 * 100); }
  get completion() { return this.stats.total_tasks ? Math.round(this.stats.completed / this.stats.total_tasks * 100) : 0; }
}
