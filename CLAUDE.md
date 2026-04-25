# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

SSAU LMS — a CodeIgniter 4 CRM/LMS for Start Solar Australia. Dual-app architecture: **Solar** (primary) and **Heatpump** (secondary sub-app at `app/Modules/Heatpump/`). Both share authentication but use separate databases and have independent module sets.

- **PHP**: ^8.1, **Framework**: CodeIgniter 4.x with Shield auth
- **Primary DB**: `ssau_v3` (MySQL), **Heatpump DB**: `ssau_hp_v1`, **Legacy DB**: `au_startsolarlms_v2`
- **Session**: Database-backed (`ssau_session` table, 8-hour expiry), auto-detects Redis at runtime
- **Cache**: Redis with automatic file-handler fallback (see `.env.shared-hosting` vs `.env.vps-redis`)
- **Local URL**: `http://localhost/ssau_v2`

## Development Commands

```bash
# Start dev server (alternative to XAMPP)
php spark serve

# Run migrations
php spark migrate

# Run all tests
php vendor/bin/phpunit

# Run a single test
php vendor/bin/phpunit --filter TestClassName

# CLI commands (scheduled tasks)
php spark followup:notify      # Followup notifications
php spark mail:worker          # Process email queue
php spark opensolar:sync       # OpenSolar API sync
php spark pylon:sync           # Pylon battery sync
php spark report:schedule      # Scheduled reports
php spark auth:cleanup         # Clean stale sessions
php spark quotation:reminder   # Quotation reminders
php spark export:process       # Process queued exports
php spark report:schedule-run  # Run scheduled report

# Legacy migration commands (one-time use)
php spark migrate:legacy-leads
php spark migrate:legacy-users
php spark migrate:legacy-master

# Install dependencies
composer install
```

## Architecture

### Dual-App Pattern
- **Solar app**: Main application. Modules live in `app/Modules/`.
- **Heatpump app**: Sub-application at `app/Modules/Heatpump/` with 16 nested sub-modules, own DB connection (`heatpump`), own sidebar menu (`Config/HpSidebarMenu.php`), own metadata (`Config/HpMasterMeta.php`). All Heatpump routes use the `hp/` URL prefix (e.g., `/hp/leads`, `/hp/dashboard`).
- **App switcher**: `/switch-app/:segment` toggles between Solar and Heatpump.
- **Lead transfer**: `LeadTransferService` moves leads between Solar and Heatpump databases.

### Module System (~38 modules)
Each module is self-contained under `app/Modules/{ModuleName}/`:
```
ModuleName/
├── Config/Routes.php    ← required, auto-discovered by app/Config/Routes.php
├── Controllers/
├── Models/
├── Views/
└── Services/            ← optional
```

Routes.php scans `app/Modules/` and includes each module's `Config/Routes.php` automatically. Heatpump does the same for its sub-modules.

**Key modules**: Leads (core CRM), Master (settings hub with 40+ sub-models), Dashboard (widgets), Auth (Shield extensions), Reporting, Quotation, Invoice, Salesform, Followup, Notification.

### Authentication & Permissions
- **Shield** session-based auth with dynamic groups loaded from `user_groups` DB table (not hardcoded).
- **ACL dependencies** in `Config/AclDependencies.php` define parent-child permission chains (e.g., `leads.edit` requires `leads.view`).
- **Roles**: superadmin, manager, admin, developer, user, beta (dynamic).
- **User context**: `BaseController::ctx()` returns `['user_id', 'group_name', 'vendor_id']`.
- **ForcePasswordResetFilter** is applied globally (except auth routes) — forces users to change password when flagged.
- User groups/permissions are cached in session with version tracking — cache refreshes when admin updates permissions.

### BaseController Pattern
All module controllers extend `App\Controllers\BaseController` which:
- Loads helpers: url, form, text, number, session, cookie, global_helper, security_helper
- Caches AppSettings in session (refreshes on config change)
- Provides `ctx()` for user context, `isAjaxCall()`, `jsonResponse()` (auto-attaches CSRF tokens)
- Passes `$currentUser`, `$isLoggedIn`, `$appConfig`, `$profileCompletion` to all views

### Global Helpers (`app/Common.php`)
- `current_user()` — returns `auth()->user()`
- `is_logged_in()` — boolean auth check
- `is_admin()` — checks admin group membership

### Services Registry
Custom services in `Config/Services.php`: `leadActivityLogger`, `opensolar`, `acl`, `notification`, `s3`, `pylon`, `consentService`, `imageGallery`, `activityValueResolver`, `leadActivityTitleBuilder`.

### Frontend Stack
- Bootstrap 5 dashboard theme, jQuery, Select2, Flatpickr, ApexCharts
- DataTables with server-side processing (via `datatable-helper.js` → `AppDataTable.init()`)
- `AppOffcanvas.js` handles all slide-out form panels (AJAX load, submit, dirty tracking)
- Firebase Cloud Messaging for push notifications
- CSRF tokens injected via meta tags and auto-appended to JSON responses

### DataTables Pattern (Leads and other list pages)
- Frontend calls `AppDataTable.init('#tableId', config)` from `public/assets/js/datatable-helper.js`
- Server-side endpoint returns `{draw, recordsTotal, recordsFiltered, data}`
- Saved Views system: users create/share column configurations via `SavedViews` controller
- Filters flow: UI → `window.EXTRA_DT_FILTERS` → DataTable ajax.data callback → server POST
- Advanced search uses jQuery QueryBuilder → `window.ADV_FILTER_JSON`

## Key Conventions

- **JSON responses**: Always use `$this->jsonResponse()` from BaseController — it auto-attaches fresh CSRF tokens.
- **Visibility**: Lead access is controlled by `LeadVisibilityService` (group/hierarchy-based), not just permissions.
- **Master module**: Central hub for all settings, tags, lead sources, document categories, custom fields, task definitions. Config in `Config/MasterMeta.php`.
- **Navigation**: Solar sidebar defined in `Config/MasterMenu.php`, Heatpump in `Config/HpSidebarMenu.php`. Both are permission-gated.
- **Activity logging**: Use `LeadActivityLogger` service (via `LeadActivityTrait`) to log lead changes.
- **Offcanvas forms**: Standard pattern is `AppOffcanvas.open({url, method, postData, size, onSuccess})` — don't create custom modals.
- **PHP-to-JS data**: Use `PHPtoJS` library (`$this->phptojs->put($data)`) to pass server data to frontend scripts.

## Database Notes

- Three named connections in `Config/Database.php`: `default` (ssau_v3), `heatpump` (ssau_hp_v1), `legacy` (migration source).
- Use `db_connect()` or `db_connect('heatpump')` for cross-DB queries.
- Migrations in `app/Database/Migrations/` (40+ files). Run with `php spark migrate`.
- Session table: `ssau_session`. Do not drop.

## File Locations

| What | Where |
|------|-------|
| Global helpers | `app/Helpers/global_helper.php`, `app/Common.php` |
| Security helpers | `app/Helpers/security_helper.php` |
| Date helpers (AU timezone) | `app/Helpers/au_datetime_helper.php` |
| CRUD library | `app/Libraries/Crud.php` |
| OpenSolar API client | `app/Libraries/Opensolar.php` |
| Custom filters (middleware) | `app/Filters/AdminAclFilter.php`, `RateLimitFilter.php`, `ForcePasswordResetFilter.php` |
| CLI commands | `app/Commands/` (18 commands: migrations, sync, notifications, mail queue) |
| Layout template | `app/Views/template/index.php` |
| JS: DataTable helper | `public/assets/js/datatable-helper.js` |
| JS: Offcanvas forms | `public/assets/js/AppOffcanvas.js` |
| JS: App utilities | `public/assets/js/app-jquery.js` |
