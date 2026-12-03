# SnoozeStudy — PHP + Angular + MySQL

SnoozeStudy is a beginner-friendly academic workload and sleep tracker. The interface follows the supplied blue dashboard reference. The project is split into a PHP REST API and an Angular frontend.

## 1. What is included

- Student registration and login
- Five seeded administrator accounts
- Admin dashboard with student account count and full student account list
- Admin edit and delete for student accounts
- Automatically assigned student IDs (`STU-00001`, `STU-00002`, ...)
- Reuse of the lowest available student ID after an account is deleted
- Student dashboard with task, study-hour, sleep, and completion summaries
- Academic task create, edit, complete/reopen, and delete
- Sleep logging with automatic overnight duration calculation
- Analytics comparing recent study-hour estimates and recorded sleep duration
- Sleep history and profile editing
- 200 demo student accounts
- Philippine timezone (`Asia/Manila`)
- Password hashing and bearer-token authentication
- Comments in the important PHP and Angular files

There is no notification feature.

## 2. Requirements

Install these on Windows:

1. XAMPP with PHP 8.2 or newer and MySQL/MariaDB.
2. Node.js 20.19 or newer (LTS recommended) and npm.
3. Angular CLI is not required globally; the project uses its local Angular CLI when you run `npm start`.
4. A modern browser such as Chrome or Edge.

Check your versions in Command Prompt or PowerShell:

```bash
php -v
node -v
npm -v
```

## 3. Install the database

1. Extract `SnoozeStudy.zip`.
2. Open the XAMPP Control Panel.
3. Start **MySQL**. Start **Apache** only if you want to use phpMyAdmin through XAMPP.
4. Open `http://localhost/phpmyadmin`.
5. Select **Import**.
6. Choose `backend/schema.sql` from the extracted project folder.
7. Click **Import** or **Go**. This creates the `snoozestudy` database and its tables.

The default database settings are in `backend/config.php`:

```php
const DB_HOST = '127.0.0.1';
const DB_NAME = 'snoozestudy';
const DB_USER = 'root';
const DB_PASS = '';
```

If your MySQL root account has a password, put it in `DB_PASS` and save the file.

## 4. Create the administrators and 200 demo students

Open Command Prompt or PowerShell and move into the backend folder. Example (change the path to wherever you extracted the ZIP):

```bash
cd C:\xampp\htdocs\SnoozeStudy\backend
php setup.php
```

If you extracted the project somewhere else, use that folder path instead. The setup script creates the five administrators and 200 sample students. It is safe to run again: it checks existing usernames and does not duplicate them.

### Administrator login accounts

| Username | Password |
|---|---|
| Armerola | Daryl |
| Galos | Carlo Jay |
| Azores | Jesebel |
| Sumayod | Jules |
| Magtabog | Ly An |

These five administrator passwords are kept exactly as supplied in your instructions. They are exceptions to the student registration password rule. For real deployment, change these initial passwords to stronger passwords.

### Demo student accounts

- Usernames: `student001` through `student200`
- Password for all demo accounts: `Student123`
- Student ID values are assigned automatically by the setup script.

## 5. Start the PHP backend

Open a new terminal window:

```bash
cd C:\xampp\htdocs\SnoozeStudy\backend
php -S localhost:8000
```

Keep this terminal window open while using SnoozeStudy. The API address is `http://localhost:8000/api.php`.

If port 8000 is already in use, start PHP on another port, then update `API_URL` in `frontend/src/app/api.service.ts` and the CORS origin in `backend/config.php` to match your new setup.

## 6. Start the Angular frontend

Open a second terminal window:

```bash
cd C:\xampp\htdocs\SnoozeStudy\frontend
npm install
npm start
```

Wait until Angular says that it has compiled successfully. Open:

`http://localhost:4200`

Keep this terminal window open too. The frontend and backend must both be running.

## 7. How to use the system

### As an administrator

1. Log in with one of the administrator usernames and passwords above.
2. The dashboard displays the total student account count.
3. The student account table displays student ID, name, username, age, and gender.
4. Use **Edit** to update the account information.
5. Use **Delete** to permanently remove a student account and that student's task/sleep records.
6. The next new registration can reuse the lowest student ID number that is now available.

### As a student

1. Register with your name, username, password, age, and gender.
2. The password must be at least 8 characters and include at least one uppercase letter and one number. Example: `Study123`.
3. The system automatically assigns a student ID. You do not type the ID during registration.
4. Use **My Tasks** to add tasks, update task details, change task status, or delete tasks.
5. Use **Sleep Tracker** to enter the date you went to bed, bedtime, and wake-up time. If you wake up after midnight, the system calculates the overnight duration.
6. Open **Analytics** to compare recent estimated study hours with recorded sleep duration.
7. Use **History** to review saved sleep records and **My Profile** to update your personal details.

## 8. Philippine time

The PHP backend uses `Asia/Manila`. Dates and times entered in the browser are stored as the values entered by the student. The sleep tracker stores the selected date and local clock times; it does not automatically detect a device's timezone.

## 9. Common problems

**A. `Access denied for user 'root'`**

Open `backend/config.php` and set `DB_PASS` to your MySQL root password. Make sure MySQL is running in XAMPP.

**B. `Unknown database 'snoozestudy'` or missing table errors**

Import `backend/schema.sql` into phpMyAdmin first. Then run `php setup.php` from the backend folder.

**C. Login or registration says it cannot connect**

Make sure the PHP server terminal is running at `http://localhost:8000`. Check `API_URL` in `frontend/src/app/api.service.ts`.

**D. Browser reports a CORS error**

The default configuration expects Angular at `http://localhost:4200`. If you use a different frontend address, update `Access-Control-Allow-Origin` in `backend/config.php` to that exact origin.

**E. `ng` is not recognized**

Use `npm start` from inside the `frontend` folder. Do not run `ng serve` globally.

**F. Angular dependency or Node version errors**

Install a current Node.js LTS release (20.19+), close and reopen the terminal, then run `npm install` again in the frontend folder.

## 10. Important notes and limitations

- This is a learning/demo project. Before putting it on the public internet, add HTTPS, stronger administrator password management, login rate limiting, CSRF/security hardening, audit logs, and a production-grade deployment configuration.
- The student dashboard's weekly overview graphic is a visual sample layout. The Analytics page uses actual recent records from the database.
- Analytics are descriptive comparisons, not medical advice and not proof that study time causes a particular sleep outcome.
- The demo student data is fictional. Delete demo accounts before using the system with real student information.
- Do not share the administrator passwords or demo student password with real users.
