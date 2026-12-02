# Changelog

## 1.0.0 (2026-12-03)
- First release.
- Read-only check framework: `CheckInterface`, `CheckPool` filled from di.xml so other modules can add checks.
- CLI command `bin/magento mconnect:health` with `--format=table|json`. Exit code 1 when any check fails.
- Admin report page in System > Tools > Store Health Check (ACL `Mconnect_StoreHealthCheck::report`).
- 14 checks: cron last run, stuck cron jobs, cron errors in 24 hours, invalid indexers, disabled cache types, deploy mode, default admin path, admin 2FA module, Magento version, PHP version, large tables, large log files, unused admin accounts, search engine ping.
- Settings for the admin page switch and the table and log size limits.
