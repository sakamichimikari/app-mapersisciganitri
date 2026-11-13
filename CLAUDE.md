# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Read first
- **How to run, test, and troubleshoot:** `HOW-TO-RUN.md`. On Windows, `composer run dev` fails (Laravel Pail needs `pcntl`); run `php artisan serve` / `npm run dev` / `queue:listen` separately.
- **Planning docs** (PRD, specs, security, decisions) live in the separate repo `mughny18/docs-sdn110pasirkaliki`, usually cloned next to this one as `../docs`. Start with `00-INDEX.md`; current status and next steps are in `11-PROGRESS.md`; decisions are recorded in `07-ROADMAP.md`. Do not re-open decisions recorded there without asking the user.
- After a work session, add an entry to `CHANGELOG.md` (`[Unreleased]`) here and to `11-PROGRESS.md` in the docs repo.

## Commands
- Setup: `composer run setup` · Admin user: `php artisan make:filament-user`
- Test all: `php artisan test` · Single: `php artisan test --filter=NameTest`
- Format: `vendor/bin/pint`

## Architecture
Laravel 12 monolith + Filament v4. Frontend and backend are one app; there is no separate API or SPA.
- **Public website:** Blade + Tailwind (Vite), `resources/views`, controllers under `app/Http/Controllers/Public` (planned).
- **Two Filament panels**, each with its own provider in `app/Providers/Filament/`:
  - `admin` (`/admin`): staff (Super Admin, Kepsek, Admin Konten, guru). Resources/pages under `app/Filament/Resources`, `app/Filament/Pages`.
  - `ortu` (`/ortu`): parents only. Resources/pages under `app/Filament/Ortu/*`.
- Planned (see docs `05-SPEC-BE.md`): RBAC via spatie/laravel-permission + Filament Shield; Policies scoping data per class/child (out-of-scope returns 404); business logic in `app/Actions`; custom auth layer on top of Filament MFA (per-role MFA, lockout, trusted devices, sudo mode).

## Constraints that shape the code
- **Production is cPanel shared hosting**: PHP + MySQL only, no Redis, no long-running workers, no Node at runtime. Queue/cache/session use the `database` driver; background work runs from cron `schedule:run`. Never introduce a dependency that needs a daemon or Node in production.
- **Children's personal data (UU PDP):** NIK/KK are encrypted columns with a blind index; never log NIK, OTP, passwords or tokens; audit logs record only field names for sensitive fields. Never commit `.env`, Dapodik exports, DB dumps, backups, or real student data (see `.gitignore`); use synthetic data in tests and seeders.
- UI language is Bahasa Indonesia.
