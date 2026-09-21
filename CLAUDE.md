# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

**MTS POS System** — a multi-tenant, offline-first Point-of-Sale backend built on Laravel 12 + Filament 5. It serves two audiences:

- **POS devices** (outlet terminals, likely offline-capable) via versioned REST APIs (`routes/v1/api.php`, `routes/v2/api.php`), authenticated with Sanctum, syncing sales, inventory, shifts, receipts, etc.
- **Back-office admins/merchants** via two Filament panels: `admin` (platform-level: companies, admins, error/debug logs — `app/Filament/Admin`) and `customer` (per-company: outlets, items, staff, discounts, taxes, etc. — `app/Filament/Customer`).

## Commands

```bash
# Full local dev stack (server + queue worker + vite), from composer.json "dev" script
composer run dev

# Individually
php artisan serve
php artisan queue:listen --tries=1
npm run dev        # vite dev server
npm run build       # vite production build

# Tests (Pest, run via artisan)
php artisan test --compact
php artisan test --compact tests/Feature/ExampleTest.php   # single file
php artisan test --compact --filter=testName                 # single test/name filter

# Code style — must be run before finalizing PHP changes
vendor/bin/pint --dirty --format agent

# Filament / Livewire scaffolding
php artisan make:filament-resource ModelName --panel=customer
php artisan make:livewire Namespace\\ComponentName
```

Tests run against SQLite in-memory (`.env.testing`, `QUEUE_CONNECTION=sync`, `BROADCAST_CONNECTION=log`).

## Architecture

### Multi-tenancy via global scopes, not a tenancy package

Tenant isolation is implemented with a config-driven registry of Eloquent global scopes rather than a package like `spatie/laravel-multitenancy`:

- `config/model-scopes.php` maps model classes to one or more scope classes (`App\Models\Scopes\{AdminCompanyScope,CompanyScope,OutletScope,ShiftScope,StaffScope}`).
- `App\Providers\ModelScopeServiceProvider` reads that config at boot and calls `Model::addGlobalScope()` for every entry — so scoping is centrally declared, not scattered across model classes with `use` traits.
- Scoping chains: e.g. `Receipt` is scoped by `StaffScope` + `OutletScope`; `Timecard` by `OutletScope` + `ShiftScope`; `CashManagement` by `ShiftScope`. Adding a new tenant-scoped model means adding an entry here, not editing the model.
- When debugging "why is this record missing/visible", check `config/model-scopes.php` first before assuming a query bug.

Tenancy hierarchy: `Company` → `Outlet` → `Staff`/`Shift` → transactional records (`Sale`, `Receipt`, `Timecard`, `CashManagement`, ...).

### Data-change sync pipeline (offline POS sync)

POS terminals sync by pushing/pulling changes rather than always being online, so several pieces exist purely to track and broadcast mutations:

- `config/data-sync.php` lists which models are "tracked". `App\Providers\DataSyncServiceProvider` registers Eloquent model events (created/updated/deleted) for each tracked model and coalesces multiple saves of the same model within one DB transaction into a single post-commit broadcast (keyed by `modelClass:id:event`).
- `App\Providers\FilamentDataSyncProvider` does the equivalent for changes made through the Filament admin UI (hooks into `DeleteAction`/`DeleteBulkAction`/Filament's serving lifecycle), so admin-panel edits also flow into the same sync/broadcast pipeline as API-driven changes.
- `App\Services\DataChangeEventService` is the shared emitter both providers call into.
- `App\Services\PendingChangesService` (extends `Controller`) processes a device's `PendingChangeSyncRequest` batch — a fluent API (`setSuccessMessage`, `setHaltMessage`, `beforeProcess`/`afterProcess` callbacks) wraps applying a batch of pending local changes from a POS device against the server, used by `PendingChangesController`.
- Deletions are tracked explicitly via `DeletedPivot` / `DeletedSaleItem` models (and corresponding `DeletedModelController`/`DeletedPivotController`) so deletes propagate through sync the same way creates/updates do — a plain soft-delete isn't enough here.
- `SyncCheckController` / `routes/v1/api.php` exposes a sync-status check endpoint for devices to know if they need to pull.
- Real-time push uses Laravel Reverb (Laravel Cloud WebSockets in production; `pusher-php-server`/`pusher-js` are still required because Reverb speaks the Pusher protocol) (see `laravel/reverb`, `laravel-echo`, `pusher-js` in composer/package.json, and `routes/channels.php`).
- Test/debugging tools (broadcasting, queue, email, environment variables) live on one super-admin-only page in the admin panel: `App\Filament\Admin\Pages\DeveloperTools` (`/admin/developer-tools`), built from Livewire components in `app/Livewire/Admin/DeveloperTools/`. Add new diagnostics there — never as public routes. Each component re-checks `DeveloperTools::canAccess()` on every request via the `IsDeveloperTool` trait.

When changing a model that participates in sync or tenancy, check both `config/data-sync.php` and `config/model-scopes.php` — a model can be tracked, scoped, both, or neither, and that's not obvious from the model class alone.

### API versioning

`routes/v1/api.php` and `routes/v2/api.php` are separate, fully-listed route files (not automatically diffed) with controllers under `App\Http\Controllers\api\v1` / `api\v2`. v1 is large and covers nearly every domain entity (items, sales, inventory, discounts, taxes, staff, shifts, printing, receipts, sync). Check which version a change targets — don't assume v2 mirrors v1's controller set.

### Filament panels

- `app/Providers/Filament/AdminPanelProvider.php` — panel id `admin`, path `/admin`, platform-wide (companies, platform admins, error/debug logs, app versions).
- `app/Providers/Filament/CustomerPanelProvider.php` — panel id `customer`, per-company back office (outlets, items, categories, modifiers, discounts, taxes, staff, role groups, printers, receipts, timecards, POS devices, etc.).
- Resources for each panel live under `app/Filament/Admin/Resources` and `app/Filament/Customer/Resources` respectively — mirror the existing resource's structure (Form/Table/Pages subclasses) when adding new ones rather than inventing a new pattern.

### Exports and stored reports

Every export in the customer panel produces a stored, re-downloadable `Report` (Customer panel → Report → Reports), not a Filament `Export`:

- Use `App\Filament\Actions\ReportExportAction` (a subclass of Filament's `ExportAction`, same modal) with a normal Filament `Exporter` for the columns. Do **not** use plain `ExportAction`: its files would never appear on the Reports page. Add a `ReportTypeEnum` case mapping the exporter.
- The action captures the query at click time (serialized into `reports.payload`); `GenerateDataExportReport` / `DataExportWriter` replay it in the queue worker **as the requesting user** (the tenancy scopes read the logged-in user) and write an XLSX and a CSV to the default disk (`FILESYSTEM_DISK`; a bucket on Laravel Cloud). A queue worker has no session, so an exporter must not read `session()` while writing rows: pass filters through the action's `->options()` (see `SalesSummaryExporter`). A page that shows computed rows rather than a query gives its exporter a static `reportRecords(array $options)` (see `SalesByPaymentTypeExporter`).
- The **Create New Report** button on the Reports page (`ReportFilterForm`, `ReportBuilder`) makes any report without visiting its page: pick a type, set its filters, generate. There is no page there to capture a query from, so every exporter behind a report type defines a static `queryForFilters(Builder $query, ?array $filterData)` (or `reportRecords()`); the page's own button passes it the session's filters, the form passes it the form's. A new report type needs a `ReportTypeEnum` case (with its `permission()`), its exporter's `queryForFilters()`, and a filter schema in `ReportFilterForm`.
- The items export (`ItemsExport`, `GenerateItemsExportReport`) writes a CSV in the item import template's layout so it can be edited and re-imported.
- The Reports page is gated by `ReportResource::exportPermissions()`; the panel's `CheckRouteAccess` middleware also needs the route listed under those permissions in `config/permission-routes.php`, or users are silently redirected to the dashboard. Any new panel page/resource needs its route listed there too.

### Other structural notes

- `app/Models` is large (~75 models) and mostly maps 1:1 to Filament resources and API controllers of the same name; pivot-like join models (e.g. `ItemOutlet`, `OutletStaff`, `CategoryTax`) represent scoped many-to-many relationships used heavily by the tenancy/sync scopes above.
- `app/Observers` + `app/Policies` hold model lifecycle hooks and authorization; check for an existing observer/policy for a model before adding ad-hoc logic in a controller.
- `app/Services/Webhooks` holds outbound webhook integrations, separate from the internal data-sync pipeline.
- This project follows Laravel 12's streamlined structure: middleware, exception handling, and route file registration live in `bootstrap/app.php` (no `app/Http/Kernel.php`); service providers are listed in `bootstrap/providers.php`; console commands in `app/Console/Commands` auto-register.

## Conventions (from `.cursor/rules/laravel-boost.mdc`)

- PHP 8 constructor property promotion; explicit return types on all methods/functions.
- Prefer `Model::query()` / Eloquent relationships over raw `DB::`; eager-load to avoid N+1s.
- Form Request classes for validation, not inline controller validation.
- Config values via `config()`, never `env()` outside config files.
- All tests are Pest, live in `tests/Feature` and `tests/Unit` (browser tests would go in `tests/Browser`); use factories, not manual model setup.
- Tailwind v4 (CSS-first `@theme`, no `tailwind.config.js` needed for new theme values) — this repo still has a `tailwind.config.js`, check it before assuming pure CSS-first config.
- Run `vendor/bin/pint --dirty --format agent` before finishing a change; don't use `--test` mode, just let it fix.

<!-- gitnexus:start -->
# GitNexus — Code Intelligence

This project is indexed by GitNexus as **mts-pos-system-v2** (38210 symbols, 100463 relationships, 1043 execution flows).

> Index stale? Run `node .gitnexus/run.cjs analyze --index-only` from the project root — it auto-selects an available runner. No `.gitnexus/run.cjs` yet? Bootstrap with `npx`, `bunx`, or `pnpm dlx` — e.g. `bunx gitnexus@latest analyze` (npm 11 npx crash; #1939).

## Always Do

- **MUST run impact before editing.** Use `impact({target: "symbolName", direction: "upstream"})` or `node .gitnexus/run.cjs impact "symbolName" --direction upstream --repo .`; report callers, processes, and risk. Never substitute grep for graph analysis.
- **MUST analyze graph changes before committing.** Use `detect_changes({scope: "all"})` (MCP) or `node .gitnexus/run.cjs detect-changes --scope all --repo .` (CLI fallback). `partial: true` or `truncated: true` is not a clean check — a zero means unseen, not unaffected; re-run it. For regression review: `detect_changes({scope: "compare", base_ref: "main"})` or `node .gitnexus/run.cjs detect-changes --scope compare --base-ref "main" --repo .`.
- MUST warn on HIGH/CRITICAL `risk` pre-edit; never use `riskSharedAxes` to waive a HIGH/CRITICAL `risk` warning. Compare File/symbol: MCP File omits axes; Graph-RAG expands File.
- **MUST treat `risk: UNKNOWN` as unresolved, not as low.** An empty caller set is not evidence the symbol is unused — it can also mean the callers are not resolvable by the index (plain-object property access, dynamic dispatch, cross-language calls). `impact` pairs `UNKNOWN` with a `riskNote` saying so. Confirm with a text search before treating the symbol as safe to change or delete; do not proceed on the strength of a zero.
- **MUST use `query({search_query: "concept"})` for concepts/flows, `context({name: "symbolName"})` for a named symbol, or `impact` for blast radius, on read-only callers, dependencies, imports, or execution flow.** Graph first; text search only for empty/`UNKNOWN`/literals.
- For security review, `explain({target: "fileOrSymbol"})` lists taint findings (source→sink flows; needs `analyze --pdg`).

## Never Do

- NEVER edit a function, class, or method before MCP/CLI impact analysis.
- NEVER ignore HIGH or CRITICAL risk warnings from impact analysis, and never read `UNKNOWN` as an all-clear — it means the walk could not answer, which is the one verdict that requires confirming by other means.
- NEVER rename symbols with find-and-replace — use `rename` which understands the call graph.
- NEVER commit before MCP/CLI graph change analysis.

## Resources

| Resource | Use for |
| --- | --- |
| `gitnexus://repo/mts-pos-system-v2/context` | Codebase overview, check index freshness |
| `gitnexus://repo/mts-pos-system-v2/clusters` | All functional areas |
| `gitnexus://repo/mts-pos-system-v2/processes` | All execution flows |
| `gitnexus://repo/mts-pos-system-v2/process/{name}` | Step-by-step execution trace |

## CLI

| Task | Read this skill file |
| --- | --- |
| Understand architecture / "How does X work?" | `.claude/skills/gitnexus-exploring/SKILL.md` |
| Blast radius / "What breaks if I change X?" | `.claude/skills/gitnexus-impact-analysis/SKILL.md` |
| Trace bugs / "Why is X failing?" | `.claude/skills/gitnexus-debugging/SKILL.md` |
| Rename / extract / split / refactor | `.claude/skills/gitnexus-refactoring/SKILL.md` |
| Tools, resources, schema reference | `.claude/skills/gitnexus-guide/SKILL.md` |
| Index, status, clean, wiki CLI commands | `.claude/skills/gitnexus-cli/SKILL.md` |

<!-- gitnexus:end -->
