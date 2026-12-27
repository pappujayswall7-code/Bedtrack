# BedTrack — Hospital Bed Booking System

BedTrack is a PHP and MySQL web app for browsing hospital bed availability and managing bed bookings across three roles: Patients (`user`), Hospital Admins (`hospital`), and Super Admins (`super`).

## Requirements

- PHP 7.4 or higher
- MySQL 5.7+ / MariaDB 10.3+
- Apache/XAMPP (or PHP's built-in server)

## Setup

1. Import `sql/bedtrack.sql` into MySQL or phpMyAdmin:
   ```bash
   mysql -u root -p < sql/bedtrack.sql
   ```

2. Check the database credentials in `config/database.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'bedtrackproject');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

3. Make sure the upload folders are writable:
   ```bash
   chmod -R 775 assets/images/uploads/license_docs assets/images/hospital_photos
   ```

4. Run locally:
   - **XAMPP**: Place this folder in `htdocs/BedTrack` and visit `http://localhost/BedTrack/index.php`.
   - **PHP CLI**: Run `php -S localhost:8000` and open `http://localhost:8000/index.php`.

## Demo Accounts

All seeded accounts use the password: `password`

| Role | Email |
| --- | --- |
| Super Admin | `admin@bedtrack.com` |
| Patient | `priya@example.com` |
| Hospital Admin | `admin@sunrise.com` |
| Hospital Admin | `admin@valley.com` |

## Project Structure

```
BedTrack/
├── admin/          Hospital admin dashboard, bed management, and bookings
├── assets/         CSS, JS, hospital photos, and license uploads
├── auth/           Login, registration, and logout
├── config/         Database connection and shared helpers
├── includes/       Shared headers, sidebars, nav, and footers
├── sql/            Database schema and seed data
├── super-admin/    Hospital approvals, user/hospital management, patient history
├── users/          Patient dashboard, hospital search, booking, and profile
└── index.php       Public landing page and hospital directory
```
