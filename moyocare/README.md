# MoyoCare: Sprint 1 foundation

Private digital clinic and home healthcare platform for Malawi. This is the Sprint 1 build from the SRS:
project foundation, database migrations, authentication, role-based access control, dashboards and audit logging.

PHP 8.1+ (tested on 8.3), MySQL 8 or MariaDB 10.4+, Apache. No Composer packages are needed.

## Install on WAMP

1. Start WAMP and wait for the tray icon to turn **green**.
2. Copy the `moyocare` folder to `C:\wamp64\www\moyocare`.
3. Make sure Apache's rewrite module is on: tray icon, Apache, Apache modules, tick `rewrite_module`.
   (It is on by default in most WAMP builds. The folder's `.htaccess` files need `AllowOverride All`, which WAMP sets for `www`.)
4. Check PHP extensions: tray icon, PHP, PHP extensions, tick `pdo_mysql` and `mbstring` (both are normally on).
5. On the server itself, open **http://localhost/moyocare/** in your browser. First visit opens the installer; it is not available from other computers.
6. Leave the database settings as they are (host `127.0.0.1`, port `3306`, user `root`, empty password), type a database name
   (`moyocare_db`), then enter your name, email and a password of at least 10 characters. Click **Install MoyoCare**.
7. Sign in. The installer locks itself when it finishes.

If your WAMP MySQL runs on another port (for example 3307), put that port in the installer.

### Command-line alternative

```
cd C:\wamp64\www\moyocare
copy .env.example .env
C:\wamp64\bin\php\php8.x.x\php.exe bin\migrate.php
C:\wamp64\bin\php\php8.x.x\php.exe bin\make-admin.php "Your Name" you@example.com
```

`bin/migrate.php` is safe to run again. It applies only new migrations and never overwrites permission changes made in the app.

### Using it from other computers on the clinic network

Links are relative, so `http://192.168.1.10/moyocare/` works from a reception PC as well. Set `APP_URL` in `.env` only when you
have a public address, because it is used for links inside emails and SMS.

## What is built

| Area | Status |
|---|---|
| Project structure, config, `.env`, autoloader, router, CSRF protection | Built |
| Database migrations (SQL files in `database/migrations`) and seed data | Built |
| Patient self-registration with consent record and unique patient number (`MC-2026-000001`) | Built |
| Sign in by email or phone, sign out, 30-minute idle timeout, forgot and reset password | Built |
| Login throttling (5 failures in 15 minutes per account and address) | Built |
| Roles (11), permissions (37), many-to-many roles per user, permission editor | Built |
| Staff accounts with employed or contracted status and credential status (pending until verified) | Built |
| Suspend, reactivate, temporary passwords, forced password change | Built |
| Audit log viewer with filters. Rows cannot be edited or deleted (database triggers) | Built |
| Admin, staff and patient dashboards | Built |
| MFA for privileged accounts (FR-01) | Not yet: columns exist, next increment |
| Email and phone verification, real SMS and email sending | Not yet: messages are written to `storage/logs/mail.log` |
| Credential verification screen (the data model is ready) | Stage 4 |

## Where things are

```
app/Core          framework: router, auth, database, validator, audit, migrator
app/Controllers   request handlers (Admin/ holds the admin screens)
config/app.php    settings read from .env
database/         migrations (*.sql) and seeders/defaults.php (roles, permissions, matrix)
public/           the only web-facing folder: index.php, install.php, assets
resources/views   screens
routes/web.php    every URL and the permission it needs
storage/          logs and private files (never web-accessible)
```

To add a feature: add the permission to `database/seeders/defaults.php`, add the route to `routes/web.php` with `perm:your.permission`,
write the controller and view. Permissions already seeded for later modules are listed in `defaults.php`.

## Security decisions worth knowing

- Passwords use PHP's `password_hash` (bcrypt by default) and are rehashed automatically when the algorithm improves.
- Sessions are HttpOnly, SameSite=Lax, regenerated at sign-in, and expire after 30 idle minutes. A suspension or permission change takes effect on the person's next click because permissions are read from the database on every request.
- Every form is CSRF-protected. Output is escaped. The page security policy blocks inline scripts and styles, so keep new views free of them.
- Login errors never reveal whether an account exists. Reset links are single-use, expire after 60 minutes, and only a hash of the token is stored.
- The Super Administrator role has no clinical record permissions and the permission screen will not grant them. It always keeps the permissions needed to manage access, and the system keeps at least one active Super Administrator.
- Gateway secrets, passwords and tokens are redacted from audit entries.
- Timestamps are stored in UTC and shown in Malawi time (Africa/Blantyre).

Before real patient data goes in: set `APP_DEBUG=false`, use HTTPS, give MySQL a root password and a dedicated database user, schedule encrypted backups, and complete the licensing and data protection checks in the project report.

## Schema notes (differences from the SRS draft)

- `users.display_name` is added so every account has a name. Patient and staff tables keep their own formal names.
- `sequences` issues patient and staff numbers atomically. `login_attempts`, `password_resets` and `migrations` are supporting tables the SRS said we would need.
- `audit_logs` has no foreign key to users on purpose, so audit history survives any account change.

## Troubleshooting

- **404 on /moyocare/login, but /moyocare/public/ works:** rewrite module or `AllowOverride` is off (step 3).
- **"Connection refused":** MySQL is not running or the port is wrong. Check the WAMP icon and the port in `.env`.
- **Blank or generic error page:** open `storage/logs/app.log`. With `APP_DEBUG=true` the page also shows the message.
- **Reset email never arrives:** by design in development. Open `storage/logs/mail.log` and copy the link.
- **Locked out of the only admin account:** `php bin\make-admin.php "Name" new@example.com` creates another Super Administrator.
