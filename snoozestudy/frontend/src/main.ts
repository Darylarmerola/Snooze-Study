import { bootstrapApplication } from '@angular/platform-browser';
import { provideHttpClient } from '@angular/common/http';
import { AppComponent } from './app/app.component';

// Starts the Angular application and makes HTTP requests available to services.
bootstrapApplication(AppComponent, { providers: [provideHttpClient()] }).catch(err => console.error(err));
