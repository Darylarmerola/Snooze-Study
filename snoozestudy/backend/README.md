# SnoozeStudy Backend — Lumen Framework 10

This folder contains the Lumen 10 REST API. Administrator and demo student accounts are created through database seeders, not a standalone setup script.

## Requirements

- XAMPP with PHP 8.1+ and MySQL/MariaDB
- Composer 2
- Node.js 20.19+ and npm (for the Angular frontend)

Check PHP with `php -v`. Lumen 10 requires PHP 8.1 or newer.

## 1. Install PHP dependencies

Open Command Prompt in the backend folder:

```bat
cd C:\xampp\htdocs\SnoozeStudy\backend
composer install
composer dump-autoload
```

Composer creates the `vendor` folder and registers the seeder namespace. Do not copy a vendor folder from another computer.

## 2. Configure the database

1. Copy `.env.example` and rename the copy to `.env`.
2. Open `.env` and confirm the MySQL settings. The default XAMPP values are:

```dotenv
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=snoozestudy
DB_USERNAME=root
DB_PASSWORD=
APP_TIMEZONE=Asia/Manila
FRONTEND_ORIGIN=http://localhost:4200,http://127.0.0.1:4200
```

3. Start MySQL in the XAMPP Control Panel.
4. Open `http://localhost/phpmyadmin`.
5. Select **Import**, choose `database/schema.sql`, and click **Go**.

If your MySQL root account has a password, enter it in `DB_PASSWORD`.

## 3. Create administrator and demo accounts with seeders

Run the database seeder from the backend folder:

```bat
php database/seed.php
```

The runner executes `DatabaseSeeder`, which calls `AdminSeeder` and `DemoStudentSeeder`. It is safe to run more than once: existing usernames are skipped and their current passwords are not overwritten.

### Administrator accounts

| Username | Initial password |
|---|---|
| Armerola | Daryl |
| Galos | Carlo Jay |
| Azores | Jesebel |
| Sumayod | Jules |
| Magtabog | Ly An |

### Demo student accounts

- Usernames: `student001` through `student200`
- Password: `Student123`
- Student IDs are automatically assigned using the lowest available student number.

The individual seeder classes are in `database/seeds/`:
- `DatabaseSeeder.php` — runs the complete set of seeders.
- `AdminSeeder.php` — creates the five administrator accounts.
- `DemoStudentSeeder.php` — creates up to 200 sample student accounts.

Change the initial passwords before using real student information.

## 4. Start the Lumen backend

From the backend folder, run:

```bat
php -S 0.0.0.0:8000 -t public
```

Keep this terminal open. Binding to `0.0.0.0` allows your phone to reach the backend over the same Wi-Fi. Lumen handles API requests through `public/index.php` and `routes/web.php`.

## 5. Start the Angular frontend

Open a second Command Prompt:

```bat
cd C:\xampp\htdocs\SnoozeStudy\frontend
npm install
npm start
```

Open `http://localhost:4200` in your browser. The Angular API service automatically uses the same hostname as the frontend and connects to backend port `8000`. For phone testing, find your PC IPv4 address with `ipconfig`, add `http://YOUR-PC-IP:4200` to `FRONTEND_ORIGIN` in `.env`, restart the backend, and open `http://YOUR-PC-IP:4200` on the phone. Allow ports 4200 and 8000 through Windows Firewall on your private network.

## 6. Features included

- Student registration, login, logout, bearer-token authentication, and automatic student IDs.
- Admin dashboard shows account totals without the student table.
- Admin Accounts page has server-side pagination (20 students per page), an edit form, and delete action.
- Student task checkboxes mark tasks Completed or Pending.
- Weekly Study Overview uses saved task estimates for the current Monday-to-Sunday week.
- Sleep logging, overnight duration calculation, history, profile editing, and workload/sleep analytics.
- Philippine timezone (`Asia/Manila`).

## 7. Common problems

**Composer says PHP is too old:** Check `php -v`. Lumen 10 requires PHP 8.1+. If Command Prompt uses a different PHP version, use `C:\xampp\php\php.exe` explicitly.

**Database connection error:** Confirm MySQL is running and `.env` contains the correct database name, username, and password.

**Seeder says class not found:** Run `composer dump-autoload` inside `backend`, then retry `php database/seed.php`.

**Seeder says table does not exist:** Import `database/schema.sql` through phpMyAdmin before running the seeder.

**CORS error:** The backend allows `http://localhost:4200` and `http://127.0.0.1:4200`. If Angular runs at another origin, add it to the comma-separated `FRONTEND_ORIGIN` value in `.env` and restart Lumen. The frontend and backend must use the same computer hostname/IP.

**API returns 404 or cannot connect:** Start the PHP server from the backend directory using `php -S 0.0.0.0:8000 -t public`. Then open `http://localhost:8000/?action=health`; a working API should return `{"status":"ok","database":"connected"}`.

## 8. Security notes

This is an academic/demo project. Before public deployment, use HTTPS, replace the initial administrator passwords, configure a production database account with limited permissions, disable debug mode, and add login rate limiting and audit logging.
