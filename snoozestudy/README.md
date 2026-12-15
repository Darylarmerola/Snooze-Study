# SnoozeStudy

SnoozeStudy is an academic workload and sleep tracker with an Angular 19 frontend, a Lumen Framework 10 REST API backend, and a MySQL/MariaDB database.

## Project folders

- `backend/` — Lumen 10 API, routes, controllers, database schema, environment template, and database seeders.
- `frontend/` — Angular application and the existing SnoozeStudy dashboard design.

## Quick setup on Windows + XAMPP

1. Install XAMPP (PHP 8.1+ and MySQL/MariaDB), Composer 2, and Node.js 20.19+.
2. Start MySQL in XAMPP and import `backend/database/schema.sql` through `http://localhost/phpmyadmin`.
3. Open Command Prompt in `backend`, run `composer install`, copy `.env.example` to `.env`, and set your database password if needed.
4. Run `composer dump-autoload`, then `php database/seed.php` to create administrator and demo student accounts through the seeders.
5. Start Lumen with `php -S localhost:8000 -t public`.
6. In another terminal, open `frontend`, run `npm install`, then `npm start`.
7. Visit `http://localhost:4200`.

See `backend/README.md` for full instructions, initial demo credentials, and troubleshooting.

## Requested updates included

- Lumen 10 replaces the standalone PHP API.
- Administrator and demo accounts are created using separate database seeder classes.
- Admin dashboard shows account totals only; student table is removed from that dashboard.
- Admin Accounts uses server-side pagination with 20 records per page and an edit form.
- Student task checkboxes mark tasks Completed or Pending.
- Weekly Study Overview is populated from saved task estimates in the database for the current week.
- Existing blue visual design, login, registration, sleep tracker, history, profile, and analytics are retained.
