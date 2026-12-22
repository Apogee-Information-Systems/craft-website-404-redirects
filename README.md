# Website 404 Redirects (Craft CMS)

Log public 404 paths and manage 301 redirects from the Craft CMS control panel. A Craft 5 port of the
Laravel package [`apogee/website-404-redirects`](https://github.com/Apogee-Information-Systems/website-404-redirects).

## Features

- **Log** unmatched public `GET`/`HEAD` URLs into `website_404_redirects` with hit counts, first/last
  seen timestamps and the last referer.
- **Redirect** paths that have `redirectTo` set before the 404 response is rendered (default **301**).
- **Control panel** section to review hits, set/clear redirects, add notes and ignore noise paths.
- **Craft log**: optionally writes a `404 /path` warning line to `storage/logs` for every logged hit.
- **Console commands**: import from an Apache access log, export CSV, prune stale unresolved rows.
- **Host-agnostic authorization**: Craft permission `website404Redirects:manage`.

## Requirements

- Craft CMS 5.0+ (PHP 8.2+)
- MySQL / PostgreSQL (uses Craft's `Db` and `ActiveRecord`)

## Installation

```bash
composer require apogee/craft-website-404-redirects
php craft plugin/install website-404-redirects
php craft project-config/rebuild   # commit the generated config
```

The install migration creates `website_404_redirects` (with the site's Craft table prefix, if any).
If a table with that name already exists — e.g. from the Laravel package — it is left untouched.

## How it works

- A 404 in Craft throws `yii\web\NotFoundHttpException`. The plugin listens to
  `craft\web\ErrorHandler::EVENT_BEFORE_HANDLE_EXCEPTION`:
  1. if the path has an active redirect row, it responds with that redirect and ends the request;
  2. otherwise, if the path is loggable (method, exclude patterns), it records the hit in the database
     and (optionally) writes a warning to Craft's log.
- Craft's own `config/redirects.php` rules and `craft\web\ErrorHandler::EVENT_BEFORE_REDIRECT` still
  run afterwards for paths the plugin does not redirect.
- Requests that never reach Craft (static files, or URLs handled by `.htaccess` 301 rules) are not
  seen by the plugin. Keep bulk/legacy `.htaccess` redirects as they are.

## Control panel

**404 Redirects** in the CP nav:

- **404 Log** — filterable list (All / Unresolved / Redirected / Ignored), search by path, hit counts,
  first/last seen, last referer, redirect target and status.
- **Edit** a row to set `redirectTo` (site path or allowlisted absolute URL), status code
  (301/302/307/308), ignore flag and notes.
- **New redirect** — add a path manually without waiting for a hit.
- **Settings** — Settings → Plugins → Website 404 Redirects.

Permission: `website404Redirects:manage` (Users & Groups → Website 404 Redirects).

## Settings

Stored in project config (`plugins.website-404-redirects.settings`). Can also be overridden per
environment from `config/website-404-redirects.php`:

| Setting | Default | Notes |
|---|---|---|
| `enabled` | `true` | Master switch |
| `normalizeLowercase` | `true` | Lowercase path segments |
| `maxPathLength` | `512` | Longer paths are ignored |
| `defaultRedirectStatus` | `301` | |
| `redirectMethods` | `GET, HEAD` | Comma-separated |
| `logMethods` | `GET, HEAD` | Comma-separated |
| `excludePatterns` | `admin`, `admin/*`, `actions/*`, `cpresources/*`, `cdn-cgi/*`, asset extensions… | One pattern per line; `*` matches anything |
| `allowExternalRedirects` | `false` | |
| `allowedExternalHosts` | empty | Host allowlist (one per line) |
| `cacheTtl` | `3600` | Active redirect map cache TTL (seconds) |
| `logToCraftLog` | `true` | Write `404 /path` warnings to Craft's log |

## Console commands

```bash
# Import 404 hits from an Apache combined access log (aggregates hits, first/last seen, referer)
php craft website-404-redirects/import-access-log /path/to/access_log [--dry-run]

# Export all rows as CSV
php craft website-404-redirects/export [--out=404s.csv]

# Delete unresolved, non-ignored rows last seen more than N days ago
php craft website-404-redirects/prune [--days=90]
```

## Data schema (`website_404_redirects`)

| Column | Type | Notes |
|---|---|---|
| `id` | PK | |
| `path` | varchar(512), unique | Normalised path with leading `/`, no trailing `/` |
| `hitCount` | int | |
| `firstSeenAt`, `lastSeenAt` | datetime | |
| `redirectTo` | varchar(2048) | Null = log only |
| `redirectStatus` | smallint | 301 default |
| `isIgnored` | bool | Ignored rows are neither logged nor redirected |
| `notes` | text | |
| `lastReferer` | varchar(2048) | |
| `createdBy`, `updatedBy` | int | Craft user IDs |
| `dateCreated`, `dateUpdated`, `uid` | Craft audit columns | |

## Differences from the Laravel package

- The table columns are camelCase (`hitCount`, `redirectTo`, …) and carry Craft's audit columns.
  A Laravel `website_404_redirects` table (snake_case, `created_at`/`updated_at`) can be copied in
  with a one-off SQL/CSV mapping if needed; the plugin leaves an existing table untouched on install.
- Middleware and exception renderable callbacks are replaced by one Craft error-handler event listener.
- Filament resource and `RedirectAdminAuthorizer` are replaced by a Craft CP section and the
  `website404Redirects:manage` permission.
- Config file override path is `config/website-404-redirects.php` (plugin handle).

## License

MIT
