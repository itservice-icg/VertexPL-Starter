# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

**`AGENTS.md` is the authoritative rulebook for this project** (dev workflow, DB safety policy, NCR workflow contracts, security, UI/theme rules, UI-task report format). Read and follow it; this file only adds orientation. Respond in Thai by default.

## Commands (Windows / PowerShell)

```powershell
composer install; php artisan migrate; php artisan serve
php artisan db:seed --class=DatabaseSeeder      # roles, permissions, NCR master data, settings
php artisan test                                  # full PHPUnit suite
php artisan test --filter=NcrFlowBoundaryTest     # single class (or --filter=method_name)
composer analyse                                  # PHPStan/Larastan (phpstan.neon)
npm.cmd run dev        # build assets (Laravel Mix -> public/css, public/js)
npm.cmd run prod       # production build
npm.cmd run test:theme # node --test tests/frontend/theme.test.cjs
```

Playwright E2E lives in its own package under `tests/e2e/` (see `tests/e2e/SMOKE-README.md`). Run from that folder against a server already running on `http://127.0.0.1:8001`. `smoke.spec.js` is read-only. `workflow.spec.js` creates real NCRs in `vertex_pl` and runs only when `NCR_E2E_ALLOW_WRITES=YES` and `NCR_E2E_TARGET_DB=vertex_pl` are set. Use `--workers=1`, because Dev Login is rate-limited.

After deploying, or after changing users, roles or departments, run `php artisan permission:cache-reset`. A stale Spatie cache causes 403 errors on `/ncr`.

**Test DB:** `phpunit.xml` forces MySQL `vertex_pl_test` (same server as `.env`); most Feature tests use `RefreshDatabase`, which may wipe only that DB. `tests/CreatesApplication.php` aborts unless the connection is `mysql`/`vertex_pl_test` in `testing`, and `tests/TestCase.php` disconnects after each test to avoid exhausting MySQL connections. Never point tests at `vertex_pl`, and never run `migrate:fresh`/`db:wipe` against it. Migrations must stay within MySQL's 64-character identifier limit (pass explicit index/foreign key names when needed).

## Architecture

Laravel 8 + Blade + Alpine.js + Tailwind 3 app for managing Non-Conformance Reports (NCR). Domain glossary and canonical statuses: `CONTEXT.md`. Workflow docs: `docs/NCR-DOCUMENTATION.md`, `docs/NCR-CURRENT-FLOWCHART.md`, `docs/STATUS.md` (open items, decisions).

- **Lifecycle:** `DRAFT → INITIAL_REVIEW → PENDING_MANAGER_APPROVAL → DISPOSITION_APPROVED → (PENDING_DESTRUCTION_APPROVAL for SCRAP) → ACTION_IN_PROGRESS → PENDING_ACTION_VERIFICATION → QA_VERIFIED → CLOSED`, with return branches (`RETURNED_FOR_CORRECTION`, `RETURNED_FOR_DISPOSITION_REVISION`, `RETURNED_FOR_REWORK`). Rework opens a new Corrective Action Cycle; earlier cycles remain as history. Statuses/labels are configured in `config/ncr.php`.
- **`app/Services/NcrWorkflowService.php`** — the single home for state transitions and business rules (transactions, row locks, `version_no` optimistic concurrency, plan snapshots, history). Controllers (`NcrReportController`, `NcrTaskController`, `NcrDashboardController`) delegate here.
- **`app/Services/NcrVisibilityService.php`** — scopes which NCRs a user may see; reuse for lists, dashboards, attachments, PDF.
- Supporting services: `NcrNumberService` (report numbering), `NcrFileUploadService` (uploads), `AuditLogger` (+ `config/audit.php`).
- **Authorization:** Spatie permissions (labels in `config/permission_labels.php`) combined with responsible department and current cycle; validation in FormRequests under `app/Http/Requests`.
- **PDF:** mPDF rendering `resources/views/ncr/pdf.blade.php`, only for `CLOSED` reports.
- **Theme:** `html[data-theme]` light/dark; palette in `resources/theme/palette.js` → `tailwind.config.js`; shared styles `resources/css/app.css`; `resources/js/theme.js` loaded synchronously in head via `theme-head` component; preference key `vertexpl-theme`.
- **Design/product intent:** `DESIGN.md` (design tokens and visual language) and `PRODUCT.md` (product brief). Read these before UI work.
- **Dev-only:** `/dev` quick login (local/testing only); mock users via `NcrMockupSeeder` (see README).
