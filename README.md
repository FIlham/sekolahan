# School Administration System

🌐 **English** · [Bahasa Indonesia](README.id.md)

A school administration web app: student records and classroom placements, daily attendance per
classroom, and tuition/other-fee invoices with payments, receipts, and an audit log. The web UI
and the JSON API live in a single Laravel application; API authentication uses Sanctum tokens
with role-based access control and per-domain token abilities.

## Features

- **Students** — student CRUD, filtering by status/classroom/search, and atomic bulk import from
  CSV/XLSX (max 2,000 rows, 5 MB, 1,000 characters per cell): one bad row rejects the whole file.
- **Classrooms & enrollments** — academic years (exactly one active), classrooms per academic
  year, homeroom teachers, enrollment and classroom transfers within the same academic year.
- **Attendance** — one session per classroom per date, filled in by the homeroom teacher/admin,
  with recap over a date range. The module can be disabled (`MODULE_ATTENDANCE=false` → endpoints
  respond 404).
- **Billing** — fee types, idempotent invoice generation per period, installment payments under
  a database lock, reason-required payment voiding, an outstanding-invoice report, a finance
  dashboard, and a receipt page. The module can be disabled (`MODULE_BILLING=false`).
- **Users & roles** — five roles: `admin`, `bendahara` (treasurer), `guru` (teacher), `kepsek`
  (principal), `ortu` (parent — sees only their own children's invoices). Deactivating a user
  revokes all of their tokens immediately.
- **Audit log** — user creation/updates, payments and voids, settings changes, and student
  imports are recorded in the `audit_logs` table.
- **Operational web pages** — login, summary, students, attendance, invoices, create invoice,
  printable A5 receipt, and child invoices for parents; responsive on phones and desktops.

## Tech Stack

| Layer | Technology |
| --- | --- |
| Backend | PHP ^8.3, Laravel 13, Sanctum 4 |
| Database | SQLite (local/default) or MariaDB/MySQL |
| Frontend | Blade + Tailwind CSS 4 + Vite 8 (vanilla JavaScript, no frontend framework) |
| Spreadsheet import | OpenSpout (CSV/XLSX) |
| Tests & CI | PHPUnit 12, Pint, GitHub Actions (PHP 8.3 & 8.5, SQLite + MariaDB) |

## Prerequisites

- PHP ^8.3 with extensions: `pdo_sqlite` or `pdo_mysql`, `zip`, `mbstring`, `xml`, `ctype`,
  `fileinfo`, `openssl`, `tokenizer`, `bcmath`, `json`
- Composer 2
- Node.js 20.19+ or 22.12+ (needed to build assets; not required at production runtime)
- A SQLite file database or MariaDB/MySQL

## Getting Started (Local)

```bash
git clone <your-repo-remote-url>
cd sekolahan

composer setup            # install PHP + JS deps, create .env, generate key, migrate, build assets
php artisan migrate       # if setup was only partially run
composer run dev          # serve + queue + Vite (or: php artisan serve — and npm run dev)
```

Open <http://localhost:8000>, then:

```bash
php artisan migrate:fresh --seed   # LOCAL/TESTING ONLY: demo data + 20 sample students
```

Demo accounts (shown as buttons on the login page **only in local mode**):

| Role | Email | Password |
| --- | --- | --- |
| admin / bendahara / guru / kepsek / ortu | `{role}@demo.test` | `password` |

> The demo seeder **refuses to run** outside the `local`/`testing` environments. Never run
> `migrate:fresh --seed` on a client/production server.

An unstyled test page is available at `/uji` (404 in production) to exercise the same API.

## Deployment — Production

### 1. Prepare the server

- A web server (Nginx/Apache) with the document root pointing at the **`public/`** directory,
  PHP-FPM ^8.3, and HTTPS enabled (Let's Encrypt, etc.).
- Write permission for the PHP-FPM process user on `storage/` and `bootstrap/cache/`
  (e.g. `chown -R www-data:www-data storage bootstrap/cache && chmod -R 775 storage bootstrap/cache`).

### 2. Fetch the code and build assets

```bash
git clone <your-repo-remote-url> /var/www/sekolahan && cd /var/www/sekolahan
composer install --no-dev --optimize-autoloader --no-interaction
npm ci && npm run build        # produces public/build/ (without it: "Vite manifest…")
```

Without `npm run build`, every web page fails with
`Unable to locate file in Vite manifest`. The build only needs to run on a build server/CI —
the resulting `public/build/` output can be deployed as-is.

### 3. Configure the production `.env`

```bash
cp .env.example .env
php artisan key:generate       # ONCE only, before any data exists — never regenerate after going live
```

Minimum values (the example's `APP_DEBUG=true` and `LOG_LEVEL=debug` **must be changed**):

| Variable | Production value |
| --- | --- |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://your-school-domain` (no trailing slash) |
| `APP_NAME`, `APP_TIMEZONE` | school name; `Asia/Jakarta` / `Asia/Makassar` / `Asia/Jayapura` |
| `DB_CONNECTION` | `sqlite` (default) or `mariadb`/`mysql` |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | when not using SQLite |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | `database` (default) — tables created by migrations |
| `LOG_LEVEL` | `warning` |
| `SCHOOL_NAME`, `SCHOOL_NPSN`, `SCHOOL_ADDRESS`, `SCHOOL_PHONE` | initial school profile (admin can change it via the settings API) |
| `MODULE_ATTENDANCE`, `MODULE_BILLING` | `true`/`false` as needed |
| `BCRYPT_ROUNDS` | `12` |

Note: API tokens are same-origin Bearer tokens (the frontend does not use Sanctum's stateful
cookies), so `SANCTUM_STATEFUL_DOMAINS` is not required; if the frontend is later split onto
another domain, set that variable to the frontend's domain.

### 4. Migrate and create the first admin

```bash
php artisan migrate --force
php artisan school:create-admin   # interactive; password must be strong (see Security)
```

### 5. Cache optimization

```bash
php artisan config:cache
php artisan view:cache
php artisan event:cache
```

> **Do not** run `php artisan route:cache` — `routes/web.php` uses closures, which cannot be
> serialized into a route cache. This is intentional and safe; API routes stay fast.

There are currently no queued jobs or scheduled tasks (no `dispatch`/jobs, and the scheduler
only contains Laravel's stock `inspire` command), so **no queue worker or scheduler cron is
required yet**. If jobs/schedules are added later, run a worker (`php artisan queue:work`)
and Laravel's scheduler cron.

### 6. Verify after deploying

```bash
php artisan test --compact       # the full suite (in-memory SQLite) must be green
curl -I https://your-school-domain/up            # Laravel health check → 200
curl -I https://your-school-domain/login         # login page; demo buttons must NOT appear
curl -I https://your-school-domain/login | grep -iE 'x-frame-options|x-content-type-options|content-security-policy'
```

### 7. Updating to the next release

```bash
git pull
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
npm ci && npm run build
php artisan config:cache && php artisan view:cache && php artisan event:cache
# restart PHP-FPM if needed; users log in again (old tokens expire within 12 hours)
```

## Configuration & Behavior

- **School profile & modules** live in the `settings` table and override `config/school.php`.
  Admins manage them via `GET/PUT /api/settings`; a `null` value for a key deletes the override,
  falling back to the `.env`/`config` value.
- **Password policy**: minimum 8 characters including upper- and lowercase letters, a number,
  and a symbol (`Password::defaults()`). Existing weak passwords keep working for login, but
  every new/changed password must satisfy the policy.
- **Built-in security**: login throttling per email+IP (5/min) and per IP (60/min); password-change
  throttling (5/min); Sanctum tokens carry per-domain abilities matching the user's role, expire
  after 12 hours, and are revoked on logout/password change/user deactivation; headers
  `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`,
  and a strict CSP in production (`app/Http/Middleware/SecurityHeaders.php`); all queries are
  parameterized; Blade output is escaped.
- **API rate limits & errors**: `401` unauthenticated, `403` role/ability, `404` module disabled
  or record not found, `409` business conflict (e.g. classroom still has students), `422`
  validation, `429` too many attempts.

## API (Summary)

Base path `/api`, authentication via `Authorization: Bearer <token>` from `POST /api/login`.
The full role-per-endpoint matrix is verified by `tests/Feature/EndpointAccessTest.php`.

```bash
curl -s https://your-school-domain/api/login \
  -H 'Content-Type: application/json' -H 'Accept: application/json' \
  -d '{"email":"admin@demo.test","password":"password"}'
# → {"token":"…","user":{…}}
```

Main endpoints: `me` (+ `PUT me/password`), `users`, `settings`, `academic-years`, `classrooms`
(+ `enrollments`, `attendance`, `attendance-recap`, `attendance-sessions`), `students`
(+ `students/import`), `fee-types`, `invoices` (+ `generate`, `outstanding`, `payments`),
`payments/{id}/void`, `dashboard`, `logout`.

## Tests & Quality

```bash
php artisan test --compact                       # or composer test
vendor/bin/pint --dirty --format agent           # format changed code
composer audit                                   # dependency vulnerability check
```

CI (`.github/workflows/tests.yml`) runs Pint, `composer audit`, and the full suite on
PHP 8.3/8.5 with SQLite and MariaDB.

## Troubleshooting

| Symptom | Cause & fix |
| --- | --- |
| `Unable to locate file in Vite manifest` | Assets not built → `npm install && npm run build` (or `npm run dev` while developing) |
| HTTP 500 pages in production | `APP_DEBUG` must not be `true`; check `storage/logs/laravel.log` and `storage/` permissions |
| Login always fails although the password is correct | Ensure the account is active; watch for throttling (429) and `APP_URL` |
| Demo buttons still visible | `APP_ENV` is still `local` — change it to `production` |
| Attendance/billing module responds 404 | Module disabled in settings/`.env` (`MODULE_ATTENDANCE`/`MODULE_BILLING`) |
| Import rejected | CSV/XLSX only, max 5 MB / 2,000 rows / 1,000 characters per cell; required columns `nis,nama,jenis_kelamin` |

## Project Structure

```text
app/Http/Controllers/Api/   Resource API controllers (authorization via route middleware)
app/Http/Requests/          Form Requests (validation + cross-field business rules)
app/Models/                 Eloquent models (explicit $fillable)
app/Services/               BillingService, StudentImporter, SchoolSettings, AuditLogger
app/Enums/                  Role, StudentStatus
database/migrations/  database/factories/  database/seeders/
resources/views/pages/      Web pages (Blade)   resources/js/  Vanilla JS per page
routes/api.php              All API routes     routes/web.php  Web pages + /uji
tests/Feature/              Feature tests (access matrix, billing, attendance, import, …)
```

## License

There is no `LICENSE` file yet — this is an internal project owned by the repository owner.
Choose a license before sharing the repository with third parties.
