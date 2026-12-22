# Release Notes for Website 404 Redirects

## 1.0.0 - Unreleased

### Added

- Log public 404 paths with hit counts, first/last seen timestamps and last referer
- Database-backed redirects served before the 404 response (301/302/307/308)
- Control panel section to review 404s, create/edit redirects and ignore paths
- Per-path ignore flag, notes, external redirect allowlist, wildcard exclude patterns
- Console commands: import from Apache access log, export CSV, prune stale rows
- Optional Craft log entry for every logged 404
