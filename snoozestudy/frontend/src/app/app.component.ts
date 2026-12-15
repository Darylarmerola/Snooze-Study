import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { ApiService } from './api.service';

// Main screen component: handles login, navigation, forms, and dashboard data.
@Component({ selector: 'app-root', standalone: true, imports: [CommonModule, FormsModule], templateUrl: './app.component.html' })
export class AppComponent {
  user: any = this.readSavedUser();
  page = 'Dashboard'; message = ''; error = '';
  login = { username: '', password: '' };
  register = { username: '', password: '', first_name: '', last_name: '', age: 18, gender: 'Prefer not to say' };
  stats: any = { total_tasks: 0, completed: 0, study_hours: 0, sleep_hours: 0 };
  tasks: any[] = []; logs: any[] = []; accounts: any[] = []; history: any[] = [];
  weeklyStudy: any[] = [];
  adminStats: any = { students: 0, admins: 0, total_accounts: 0 };
  accountPage = 1; accountLastPage = 1; accountTotal = 0; accountPerPage = 20;
  selectedAccount: any = null;
  accountForm: any = { first_name: '', last_name: '', username: '', age: '', gender: 'Prefer not to say' };
  selectedTask: any = null;
  taskEditForm: any = { subject: '', task_name: '', difficulty: 'Medium', deadline: '', estimated_hours: 1 };
  taskForm: any = { subject: '', task_name: '', difficulty: 'Medium', deadline: new Date().toISOString().slice(0,10), estimated_hours: 1, status: 'Pending' };
  sleepForm: any = { sleep_date: new Date().toISOString().slice(0,10), bedtime: '22:00', wake_time: '06:00' };
  profile: any = {};
  private readSavedUser() {
    try { return JSON.parse(localStorage.getItem('snooze_user') || 'null'); }
    catch { localStorage.removeItem('snooze_user'); localStorage.removeItem('snooze_token'); return null; }
  }

  constructor(private api: ApiService) {
    // Verify a saved token before showing a protected page. Expired/deleted
    // tokens are cleared so the user is returned to the login screen.
    if (this.user) {
      this.api.get('me').subscribe({
        next: r => { this.user = r.user; localStorage.setItem('snooze_user', JSON.stringify(r.user)); this.loadPage(); },
        error: () => this.clearSession()
      });
    }
  }
  notify(text: string, isError = false) { this.message = isError ? '' : text; this.error = isError ? text : ''; }
  loginUser() { this.api.post('login', this.login).subscribe({ next: r => { localStorage.setItem('snooze_token', r.token); localStorage.setItem('snooze_user', JSON.stringify(r.user)); this.user=r.user; this.notify('Welcome to SnoozeStudy!'); this.loadPage(); }, error: e => this.notify(e.error?.message || 'Unable to log in.', true) }); }
  registerUser() { this.api.post('register', this.register).subscribe({ next: r => { this.notify(r.message); this.register={username:'',password:'',first_name:'',last_name:'',age:18,gender:'Prefer not to say'}; }, error: e => this.notify(e.error?.message || 'Registration failed.', true) }); }
  logout() { this.api.post('logout', {}).subscribe({ complete: () => this.clearSession(), error: () => this.clearSession() }); }
  clearSession() { localStorage.removeItem('snooze_token'); localStorage.removeItem('snooze_user'); this.user=null; this.page='Dashboard'; }
  go(page: string) { this.page=page; this.message=''; this.error=''; this.loadPage(); }
  loadPage() {
    if (!this.user) return;
    if (this.user.role === 'admin') {
      if (this.page === 'Accounts') this.loadAccounts(this.accountPage);
      else this.api.get('dashboard').subscribe(r => this.adminStats = r.stats || this.adminStats);
      return;
    }
    if (this.page === 'Dashboard') this.api.get('dashboard').subscribe(r => { this.stats=r.stats; this.tasks=r.recent_tasks || []; this.weeklyStudy=r.weekly_study || []; });
    if (this.page === 'My Tasks') this.api.get('tasks').subscribe(r => this.tasks=r.tasks || []);
    if (this.page === 'Sleep Tracker') this.api.get('sleep').subscribe(r => this.logs=r.logs || []);
    if (this.page === 'History') this.api.get('history').subscribe(r => this.history=r.sleep_history || []);
    if (this.page === 'My Profile') this.api.get('me').subscribe(r => this.profile=r.user);
    if (this.page === 'Analytics') this.api.get('analytics').subscribe(r => { this.logs=r.sleep || []; this.tasks=r.study || []; });
  }
  addTask() { this.api.post('tasks', this.taskForm).subscribe({next:r=>{this.notify(r.message);this.taskForm={subject:'',task_name:'',difficulty:'Medium',deadline:new Date().toISOString().slice(0,10),estimated_hours:1,status:'Pending'};this.loadPage();},error:e=>this.notify(e.error?.message||'Could not save task.',true)}); }
  // The checkbox switches a task between Completed and Pending.
  changeTask(task: any) { const updated={...task,status:task.status==='Completed'?'Pending':'Completed'}; this.api.put('tasks',task.id,updated).subscribe({next:()=>{this.notify(updated.status==='Completed'?'Task marked as completed.':'Task marked as pending.');this.loadPage();},error:e=>this.notify(e.error?.message||'Could not update task status.',true)}); }
  // Open a regular form for editing a task instead of browser prompt dialogs.
  editTask(task: any) {
    this.selectedTask = { ...task };
    this.taskEditForm = {
      subject: task.subject,
      task_name: task.task_name,
      difficulty: task.difficulty,
      deadline: task.deadline,
      estimated_hours: task.estimated_hours
    };
  }

  saveTaskEdit() {
    if (!this.selectedTask) return;
    const updated = { ...this.selectedTask, ...this.taskEditForm };
    this.api.put('tasks', this.selectedTask.id, updated).subscribe({
      next: r => { this.notify(r.message || 'Task updated.'); this.selectedTask = null; this.loadPage(); },
      error: e => this.notify(e.error?.message || 'Could not update task.', true)
    });
  }

  cancelTaskEdit() { this.selectedTask = null; }
  deleteTask(id: number) { if(confirm('Delete this task?')) this.api.delete('tasks',id).subscribe({next:r=>{this.notify(r.message || 'Task deleted.');this.loadPage();},error:e=>this.notify(e.error?.message || 'Could not delete task.',true)}); }
  saveSleep() { this.api.post('sleep',this.sleepForm).subscribe({next:r=>{this.notify(`Sleep record saved: ${r.duration_hours} hours.`);this.loadPage();},error:e=>this.notify(e.error?.message||'Could not save sleep record.',true)}); }
  deleteSleep(id:number) { if(confirm('Delete this sleep record?')) this.api.delete('sleep',id).subscribe({next:r=>{this.notify(r.message || 'Sleep record deleted.');this.loadPage();},error:e=>this.notify(e.error?.message || 'Could not delete sleep record.',true)}); }
  saveProfile() { this.api.put('profile',this.user.id,this.profile).subscribe({next:r=>{this.notify(r.message || 'Profile updated.');this.user={...this.user,...this.profile};localStorage.setItem('snooze_user',JSON.stringify(this.user));},error:e=>this.notify(e.error?.message || 'Could not update profile.',true)}); }
  deleteAccount(id:number) { if(confirm('Permanently delete this student account?')) this.api.delete('accounts',id).subscribe(r=>{this.notify(r.message);this.loadPage();}); }
  // Load one page of student accounts; the Lumen API limits every page to 20 rows.
  loadAccounts(page: number) {
    this.api.get('accounts', page).subscribe({ next: r => {
      this.accounts = r.accounts || [];
      this.accountPage = r.current_page || 1;
      this.accountLastPage = r.last_page || 1;
      this.accountTotal = r.total || 0;
      this.accountPerPage = r.per_page || 20;
    }, error: e => this.notify(e.error?.message || 'Could not load student accounts.', true) });
  }

  // Change the account page without leaving the Accounts screen.
  changeAccountPage(page: number) {
    if (page < 1 || page > this.accountLastPage) return;
    this.selectedAccount = null;
    this.loadAccounts(page);
  }

  // Open the edit form in the page instead of using browser prompt dialogs.
  editAccount(account: any) {
    this.selectedAccount = { ...account };
    this.accountForm = {
      first_name: account.first_name,
      last_name: account.last_name,
      username: account.username,
      age: account.age || '',
      gender: account.gender || 'Prefer not to say'
    };
  }

  // Save the values entered in the inline administrator edit form.
  saveAccount() {
    if (!this.selectedAccount) return;
    this.api.put('accounts', this.selectedAccount.id, this.accountForm).subscribe({
      next: r => { this.notify(r.message || 'Account updated.'); this.selectedAccount = null; this.loadAccounts(this.accountPage); },
      error: e => this.notify(e.error?.message || 'Could not update account.', true)
    });
  }

  cancelAccountEdit() { this.selectedAccount = null; }

  studyWidth(hours: number) { return Math.min(100, Number(hours) * 12); }
  weeklyBarHeight(hours: number) { const max = Math.max(1, ...this.weeklyStudy.map(day => Number(day.study_hours) || 0)); return Number(hours) > 0 ? Math.max(4, Number(hours) / max * 100) : 0; }
  weeklyHoursLabel(hours: number) { return `${Number(hours).toFixed(2).replace(/\.00$/, '')}h`; }
  sleepWidth(hours: number) { return Math.min(100, Number(hours) / 12 * 100); }
  get completion() { return this.stats.total_tasks ? Math.round(this.stats.completed / this.stats.total_tasks * 100) : 0; }
}
