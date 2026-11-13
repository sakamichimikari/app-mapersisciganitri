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
- **Public website:** Blade + Tailwind (Vite), `resources/views`, controllers under `app/Http/Controllers/Public` (planned).
- **Two Filament panels**, each with its own provider in `app/Providers/Filament/`:
  - `admin` (`/admin`): staff (Super Admin, Kepsek, Admin Konten, guru). Resources/pages under `app/Filament/Resources`, `app/Filament/Pages`.
  - `ortu` (`/ortu`): parents only. Resources/pages under `app/Filament/Ortu/*`.
- **Authorization layers** (docs `05-SPEC-BE.md` §4):
  1. Panel access: `User::canAccessPanel()`. Staff roles (`App\Support\Roles::STAFF`) → `admin`; `ortu` role → `ortu`. No role → no panel.
  2. RBAC: spatie/laravel-permission + Filament Shield. Role names are constants in `app/Support/Roles.php` (seeded by `RoleSeeder`, idempotent). Permission keys use Shield's `Action:Model` format (e.g. `ViewAny:Role`), generated with `php artisan shield:generate` once resources exist. Super Admin gets everything via `Gate::before` (`config/filament-shield.php` → `define_via_gate`).
  3. Policies scoping data per class/child (planned; out-of-scope returns 404).
- **MFA**: Filament built-in providers (admin: TOTP + recovery codes + email OTP; ortu: email OTP; 5-minute codes). Behaviour we rely on is locked by `tests/Feature/Auth/MultiFactorAuthenticationTest.php`. Still to build on top (docs `05` §1a): per-code attempt limit + lockout, resend cooldown, TOTP required for Super Admin, preventing users from disabling email OTP, trusted devices, sudo mode.
- Planned: business logic in `app/Actions`.

## Constraints that shape the code
- **Production is cPanel shared hosting**: PHP + MySQL only, no Redis, no long-running workers, no Node at runtime. Queue/cache/session use the `database` driver; background work runs from cron `schedule:run`. Never introduce a dependency that needs a daemon or Node in production.
- **Children's personal data (UU PDP):** NIK/KK are encrypted columns with a blind index; never log NIK, OTP, passwords or tokens; audit logs record only field names for sensitive fields. Never commit `.env`, Dapodik exports, DB dumps, backups, or real student data (see `.gitignore`); use synthetic data in tests and seeders.
- UI language is Bahasa Indonesia.
- **UI must not look AI-generated** (explicit user requirement): friendly, warm, school-specific; real school photos/colours/logo; plain warm Indonesian copy ("Bapak/Ibu", short sentences, helpful empty/error states). Avoid purple/indigo gradients, glassmorphism, emoji in headings/buttons, generic hero copy, identical 3-card feature grids, stock 3D illustrations. Full rules: docs `03-DESIGN.md` §3a. Load the frontend-design skill before building any UI, and show the user a mockup of the home page + one panel screen before building the rest.
- Email OTP is sent synchronously via `App\Notifications\Auth\EmailOtpCode` (Filament's default notification is queued, which would delay codes up to a minute on cron-driven shared hosting). OTP emails must never contain login links.
