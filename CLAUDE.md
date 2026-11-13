# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Read first
- **How to run, test, and troubleshoot:** `HOW-TO-RUN.md`. On Windows, `composer run dev` fails (Laravel Pail needs `pcntl`); run `php artisan serve` / `npm run dev` / `queue:listen` separately.
- **Planning docs** (PRD, specs, security, decisions) live in the separate repo `mughny18/docs-sdn110pasirkaliki`, usually cloned next to this one as `../docs`. Start with `00-INDEX.md`; current status and next steps are in `11-PROGRESS.md`; decisions are recorded in `07-ROADMAP.md`. Do not re-open decisions recorded there without asking the user.
- After a work session, add an entry to `CHANGELOG.md` (`[Unreleased]`) here and to `11-PROGRESS.md` in the docs repo.

## Commands
- Setup: `composer run setup` · Roles + local demo accounts: `php artisan db:seed` (password `password`; email OTP codes appear in `storage/logs/laravel.log`)
- Test all: `php artisan test` · Single: `php artisan test --filter=NameTest`
- Format: `vendor/bin/pint`

## Architecture
Laravel 12 monolith + Filament v4. Frontend and backend are one app; there is no separate API or SPA.
- **Public website** (formal/institutional style, see Constraints): routes in `routes/web.php` → `App\Http\Controllers\Public\SiteController`; views in `resources/views/site/*`, shared Blade components in `resources/views/components/site/*` (`<x-site.layout>`, header, footer, page-heading, date-block, carousel). `$school` (`SchoolProfile::current()`, cached singleton) is injected into all site views by a view composer in `AppServiceProvider`. Contact form is the Livewire component `App\Livewire\ContactForm` (honeypot, 3-second time trap, 3 msgs/10 min per IP, optional Turnstile). Tailwind tokens (school colours, Lexend font bundled via npm) are in `resources/css/app.css`.
- **CMS** (admin panel, nav group "Website"): one Filament resource per content model in `app/Filament/Resources/*` (Posts, Categories, Events, Announcements, Slides, Pages, Staff, SpmbInfos, ContactMessages) plus `app/Filament/Pages/SchoolProfileSettings`. Shared field builders in `App\Filament\Support\Fields` (image upload rules, rich editor, slug) — reuse them. Content models use traits `App\Models\Concerns\HasSlug` and `SanitizesHtml` (HTMLPurifier on save; never render unsanitized HTML). Policies extend `App\Policies\ContentPolicy` (Shield permission names `Action:Model`).
- **Two Filament panels**, each with its own provider in `app/Providers/Filament/`:
  - `admin` (`/admin`): staff (Super Admin, Kepsek, Admin Konten, guru). Resources/pages under `app/Filament/Resources`, `app/Filament/Pages`.
  - `ortu` (`/ortu`): parents only. Resources/pages under `app/Filament/Ortu/*`.
- **Authorization layers** (docs `05-SPEC-BE.md` §4):
  1. Panel access: `User::canAccessPanel()`. Staff roles (`App\Support\Roles::STAFF`) → `admin`; `ortu` role → `ortu`. No role → no panel.
  2. RBAC: spatie/laravel-permission + Filament Shield. Role names are constants in `app/Support/Roles.php` (seeded by `RoleSeeder`, idempotent). Permission keys use Shield's `Action:Model` format (e.g. `ViewAny:Role`), generated with `php artisan shield:generate` once resources exist. Super Admin gets everything via `Gate::before` (`config/filament-shield.php` → `define_via_gate`).
  3. Policies scoping data per class/child (planned; out-of-scope returns 404).
- **Auth/MFA** (docs `05` §1a, `06` §2). Built on Filament's MFA, with school rules layered on top:
  - `App\Auth\Mfa\SchoolEmailAuthentication` (extends Filament's email provider): 5 wrong tries burn the code, 60 s resend cooldown, max 5 codes/hour, no self-service on/off. Sends `App\Notifications\Auth\EmailOtpCode` synchronously.
  - `App\Filament\Auth\Login` (both panels) + `App\Auth\LoginLockout`: 10 consecutive failures (password or any MFA code) lock the account 15 min (`users.locked_until`, owner emailed); 10 failures per IP block the IP 15 min.
  - `App\Http\Middleware\EnsureSuperAdminHasAppAuthentication`: Super Admin must set up TOTP (redirected to profile). `User::hasEmailAuthentication()` turns email OTP off for a Super Admin who has TOTP, so they cannot fall back to email.
  - Tests: `tests/Feature/Auth/*` (built-in behaviour we rely on is locked in `MultiFactorAuthenticationTest`).
  - Trusted devices ("Ingat perangkat ini"): `App\Auth\TrustedDevices` + `TrustedDeviceAwareChallenge` (used only by our Login). Staff 7 days, parents 30, Super Admin never; duration is re-evaluated from the user's *current* role. Random token in an HttpOnly cookie, only its SHA-256 in `trusted_devices`. Password change revokes all devices (`User::booted`).
  - Page `App\Filament\Account\DevicesAndSessions` ("Perangkat & sesi", user menu, both panels): lists sessions (from the `sessions` table; session IDs are never sent to the browser, only their hash) and remembered devices, with revoke actions.
  - **Sudo mode** (`App\Auth\SudoMode`, 10 min, stored in session per user): sensitive actions require re-entering password + MFA code on page `App\Filament\Account\ConfirmIdentity` (`/{panel}/konfirmasi-identitas?back=…`; back URL restricted to the same panel). Applies to Super Admin too, so it is deliberately NOT a Policy (Gate::before bypasses policies). How to use:
    - whole page sensitive → `use App\Filament\Concerns\RequiresSudoMode;` + call `$this->ensureSudoMode()` in `beforeSave()`/`beforeCreate()` (see `app/Filament/Resources/Roles/Pages/EditRole.php`);
    - single action → wrap it: `SudoMode::guard(DeleteAction::make())`.
    - Must be used for: role/permission changes, deleting students, exporting student data, revealing full NIK (docs `06` §3).
- **Audit log** (docs `06` §6, `08` C1): `audit_logs` is append-only (`App\Models\AuditLog` throws on update/delete; pruned after 2 years by the scheduler). Add `use App\Audit\Auditable;` to every model holding school data; list personal fields in `protected array $auditSensitive` (values become "(disembunyikan)") and noise in `$auditExclude`. Other events: `App\Audit\AuditLogger::record($action, $subject, $changes)`. Auth/role events are wired in `App\Audit\AuditEventSubscriber` (also sends `NewDeviceLogin`). Read-only UI: "Riwayat aktivitas" (`AuditLogResource`).
- **Default permissions per role** live in `App\Support\Roles::defaultPermissions()` and are applied (additively) by `RoleSeeder`. When adding a resource, add its Shield permission names there.
- **Scheduler** (`routes/console.php`) is driven by one cPanel cron entry in production: queue worker every minute (`--stop-when-empty`), daily encrypted backup (spatie/laravel-backup, disk `backups`; SQLite is backed up as a file, MySQL via mysqldump), audit pruning.
- **Academic data** (docs `05` §2, nav group "Akademik"): `AcademicYear` (one active; auto-creates 2 semesters), `Semester::current()`, `Subject`, `Classroom` (rombel per year, `homeroom_teacher_id`), `TeachingAssignment` (teacher × class × subject), `Student`, `Guardian` (pivot `guardian_student` with `can_access_portal`/`revoked_at`). Students & guardians use **ULID route keys**. NIK/KK are `encrypted` casts with `nik_bidx` blind index (`App\Support\SensitiveData`, key `BLIND_INDEX_KEY`); search with `Student::whereNik()`, display with `maskedNik()`. Forms never prefill NIK (empty = unchanged). Full NIK only via the "revealNik" action (permission `ViewNik:Student` + sudo + audit).
- **Data scoping is the core security rule**: always start student/classroom queries from `Student::visibleTo($user)` / `Classroom::visibleTo($user)` (homeroom → own class, subject teacher → assigned classes, parent → own children, `ViewAll:Student` → everything). Resources apply it in `getEloquentQuery()` so out-of-scope records 404.
- **Filament gotchas learned the hard way**: (1) closure parameters are injected **by name** — use `$query`, `$record`, `$data`, `$state`; a closure typed `Builder $q` silently receives an empty container-built Builder (model null → 500). (2) `SudoMode::guard()` checks on **mount and run**; call it after `fillForm()`/`mountUsing()`. (3) Don't eager-load with scoped closures in `modifyQueryUsing` (`with(['rel' => fn …])`); eager-load plainly and filter in PHP.
- **Shield's Role resource is published** into `app/Filament/Resources/Roles` (so sudo mode can be added). Re-publishing with `--force` would drop those changes.
- **Panel theme**: both panels share `resources/css/filament/sekolah/theme.css` (Tailwind v4, compiled by Vite). Custom Blade views under `resources/views/filament/**` and classes in `app/Filament/**` are scanned. Run `npm run build` after changing them.
- Planned: business logic in `app/Actions`.

## Constraints that shape the code
- **Production is cPanel shared hosting**: PHP + MySQL only, no Redis, no long-running workers, no Node at runtime. Queue/cache/session use the `database` driver; background work runs from cron `schedule:run`. Never introduce a dependency that needs a daemon or Node in production.
- **Children's personal data (UU PDP):** NIK/KK are encrypted columns with a blind index; never log NIK, OTP, passwords or tokens; audit logs record only field names for sensitive fields. Never commit `.env`, Dapodik exports, DB dumps, backups, or real student data (see `.gitignore`); use synthetic data in tests and seeders.
- UI language is Bahasa Indonesia.
- **Public website UI must be FORMAL** (explicit user requirement, 14 Nov 2026): institutional like an official school/government site — clean white backgrounds, no decorative motifs or tilted elements, standard Indonesian (bahasa baku) with Title Case section titles ("Berita Terbaru", "Agenda Sekolah", "Informasi Kontak"). It must also **not look AI-generated**: no purple/indigo gradients, glassmorphism, emoji, generic hero slogans, middle-dot meta strings, identical 3-card feature grids, stock illustrations. Identity comes only from the school's colours/logo/real photos. Admin/parent panels: user-friendly, plain Indonesian. Full rules: docs `03-DESIGN.md` §3a. Load the frontend-design skill before building UI but resolve it toward formality; check results in a real browser.
- Email OTP is sent synchronously via `App\Notifications\Auth\EmailOtpCode` (Filament's default notification is queued, which would delay codes up to a minute on cron-driven shared hosting). OTP emails must never contain login links.
