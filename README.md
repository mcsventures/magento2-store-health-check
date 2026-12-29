# Magento 2 Store Health Check

Free Magento 2 module from M-Connect Media. It runs 14 read-only checks on your store and shows the result in the admin and on the command line.

- Product page: [mconnectmedia.com/magento-2-store-health-check.html](https://www.mconnectmedia.com/magento-2-store-health-check.html)
- Blog post: [Magento health check](https://www.mconnectmedia.com/blog/magento-health-check/)

## The problem

Many store problems stay quiet until a customer notices. Cron stops and order emails, price rules and reindexing stop with it. An indexer goes invalid and products vanish from category pages. A cache type gets switched off during debugging and never switched back on. Log files and tables such as `customer_visitor` grow until the disk or the database is full.

Each of these is easy to see if you know where to look. Most teams do not look until something breaks.

## What this module does

It reads the state of the store and reports OK, WARN or FAIL for each check, with a short note on how to fix it.

| Check | Status rules |
|---|---|
| Cron last run | Age of `MAX(executed_at)` in `cron_schedule`. WARN over 15 minutes, FAIL over 60 minutes or when no job has ever run |
| Cron jobs stuck | WARN when jobs have been in `running` status for more than 1 hour |
| Cron errors | WARN when jobs ended with `error` in the last 24 hours, with counts per job code |
| Indexers | FAIL when any indexer is invalid (needs a reindex) |
| Cache types | WARN with the list of disabled cache types |
| Deploy mode | WARN in developer mode |
| Admin URL path | WARN when the admin path is `admin` |
| Admin 2FA | WARN when `Magento_TwoFactorAuth` is disabled or not installed |
| Magento version | Shows the installed version with a link to [Adobe's release list](https://experienceleague.adobe.com/en/docs/commerce-operations/release/versions). WARN when the release line is older than 2.4.6 |
| PHP version | WARN below PHP 8.1 |
| Large tables | WARN when `customer_visitor`, `report_event`, `report_viewed_product_index`, `cron_schedule`, `quote`, `magento_bulk` or `magento_operation` is over the row or size limit |
| Log files | WARN for files in `var/log` over the size limit |
| Unused admin accounts | WARN with the usernames of active admin users with no login in 90 days |
| Search engine | FAIL when the engine in `catalog/search/engine` does not answer a ping (same call as the "Test Connection" button) |

Where to see it:

- Admin: **System > Tools > Store Health Check**. The "Run again" button reloads the page and runs every check again.
- CLI: `bin/magento mconnect:health` prints a table. `bin/magento mconnect:health --format=json` prints JSON for scripts and monitoring. The exit code is 0 when no check failed and 1 when at least one check failed.

If a check cannot run (for example the database user cannot read `information_schema`), that check shows WARN with "Could not run" and the error text. The rest of the report still runs.

### Add your own check

Write a class that implements `Mconnect\StoreHealthCheck\Api\CheckInterface` (or extends `Mconnect\StoreHealthCheck\Model\Check\AbstractCheck`) and add it to the pool in your module's `etc/di.xml`:

```xml
<type name="Mconnect\StoreHealthCheck\Model\CheckPool">
    <arguments>
        <argument name="checks" xsi:type="array">
            <item name="my_check" xsi:type="object">Vendor\Module\Model\MyCheck</item>
        </argument>
    </arguments>
</type>
```

## What it does not do

- It changes nothing. It does not fix problems, clear caches, reindex, delete rows or rotate logs. It tells you what to look at.
- It does not know the latest Magento patch release. We do not ship a list of version numbers because it would go out of date. Compare your version with Adobe's release page yourself.
- Row counts for large tables come from `information_schema` and are InnoDB estimates, not exact counts.
- The PHP version is the one running the check. The CLI and the web server often use different PHP builds, so run the check from both places.
- It is not a security scan. It does not look for malware, changed core files or missing security patches.
- It sends nothing to any outside server.

## Settings

**Stores > Configuration > M-Connect Media > Store Health Check**

| Config path | Default | What it does |
|---|---|---|
| `mconnect_store_health_check/general/enabled` | `1` | Turns the admin report page on or off. The CLI command works either way |
| `mconnect_store_health_check/thresholds/table_rows` | `1000000` | Row limit for the large tables check |
| `mconnect_store_health_check/thresholds/table_size_mb` | `1024` | Size limit in MB (data plus indexes) for the large tables check |
| `mconnect_store_health_check/thresholds/log_size_mb` | `500` | Size limit in MB for a single file in `var/log` |

Admin access to the report page is controlled by the ACL resource `Mconnect_StoreHealthCheck::report` (System > Tools > Store Health Check in the role editor).

## Requirements

| | |
|---|---|
| Magento | Open Source or Adobe Commerce 2.4.4 or later |
| Tested on | 2.4.8 and 2.4.9 |
| PHP | 7.4 or later (any version your Magento release supports) |

<!-- mcm-screenshots:start -->
## Video guide

[![Store Health Check for Magento 2 video guide](docs/guide-poster.jpg)](docs/guide.mp4)

Click the image to watch the video guide (MP4).

## Screenshots

![Store Health Check for Magento 2: The health report in the admin](docs/health-report.png)
*The health report in the admin* System, Tools, Store Health Check runs 14 checks and marks each OK, WARN or FAIL with a plain fix. Here cron has stopped, and three warnings flag developer mode, the admin path and 2FA.

![Store Health Check for Magento 2: The same report in the terminal](docs/health-cli.png)
*The same report in the terminal* bin/magento mconnect:health prints the same checks as a table, with the commands to run for each problem. It only reads data and changes nothing on the store.

![Store Health Check for Magento 2: JSON output for monitoring](docs/health-json.png)
*JSON output for monitoring* Add --format=json to feed the results into a monitoring script. The command exits with code 1 when any check fails, so a cron job can send an alert.

![Store Health Check for Magento 2: Set your own size limits](docs/health-settings.png)
*Set your own size limits* Choose when a table counts as large, by rows or megabytes, and when a log file is too big. The defaults are one million rows, 1 GB per table and 500 MB per log.

![Store Health Check for Magento 2, step by step](docs/flow.gif)

<!-- mcm-screenshots:end -->

## Install with Composer

```bash
composer config repositories.magento2-store-health-check vcs https://github.com/mcsventures/magento2-store-health-check
composer require mconnect/module-store-health-check:^1.0
bin/magento module:enable Mconnect_StoreHealthCheck
bin/magento setup:upgrade
bin/magento setup:di:compile        # production mode only
bin/magento cache:flush
```

## Install manually

Copy the repository contents to `app/code/Mconnect/StoreHealthCheck`, then run the same `bin/magento` commands as above, from `module:enable` on.

## Check that it works

```bash
bin/magento mconnect:health
echo $?
```

You get a table with 14 rows and a line such as `OK: 11  WARN: 3  FAIL: 0`. `echo $?` prints `0` when nothing failed and `1` when something did.

```bash
bin/magento mconnect:health --format=json
```

prints the same results as JSON with a `summary` and a `checks` list.

In the admin, open **System > Tools > Store Health Check**. You see the same table.

## Uninstall

```bash
bin/magento module:disable Mconnect_StoreHealthCheck
composer remove mconnect/module-store-health-check
bin/magento setup:upgrade
bin/magento cache:flush
```

For a manual install, delete `app/code/Mconnect/StoreHealthCheck` instead of running `composer remove`. The module creates no tables. Its settings stay in `core_config_data` under `mconnect_store_health_check/` until you delete them.

## Need help with your store?

The report tells you what is wrong. If you want our team to fix it, or to check the parts a report cannot see, we can help:

- [Magento support services](https://www.mconnectmedia.com/magento-support-services)
- [Magento security audit](https://www.mconnectmedia.com/magento-security-audit)
- [Magento speed optimization](https://www.mconnectmedia.com/magento-speed-optimization)

If a check keeps failing because of a custom module, our [Magento module development](https://www.mconnectmedia.com/magento-module-development) team can fix it or write a replacement.

## More free extensions from M-Connect Media

- Magento 2 Payflow Guard: [GitHub](https://github.com/mcsventures/magento2-payflow-guard), [product page](https://www.mconnectmedia.com/magento-2-payflow-guard.html)

- Spam Registration Blocker: [GitHub](https://github.com/mcsventures/magento2-spam-registration-blocker) | [Product page](https://www.mconnectmedia.com/magento-2-spam-registration-blocker.html)

- Admin Login Alert: [GitHub](https://github.com/mcsventures/magento2-admin-login-alert) | [Product page](https://www.mconnectmedia.com/magento-2-admin-login-alert.html)

- Cron Watchdog: [GitHub](https://github.com/mcsventures/magento2-cron-watchdog) | [Product page](https://www.mconnectmedia.com/magento-2-cron-watchdog.html)

- Security Headers: [GitHub](https://github.com/mcsventures/magento2-security-headers) | [Product page](https://www.mconnectmedia.com/magento-2-security-headers.html)

- Log and DB Cleaner: [GitHub](https://github.com/mcsventures/magento2-log-db-cleaner) | [Product page](https://www.mconnectmedia.com/magento-2-log-db-cleaner.html)

- Layered Navigation Noindex: [GitHub](https://github.com/mcsventures/magento2-layered-nav-noindex) | [Product page](https://www.mconnectmedia.com/magento-2-layered-nav-noindex.html)

- CMS Script Watch: [GitHub](https://github.com/mcsventures/magento2-cms-script-watch) | [Product page](https://www.mconnectmedia.com/magento-2-cms-script-watch.html)

- Admin Account Alert: [GitHub](https://github.com/mcsventures/magento2-admin-account-alert) | [Product page](https://www.mconnectmedia.com/magento-2-admin-account-alert.html)

- CSP Report Collector: [GitHub](https://github.com/mcsventures/magento2-csp-report-collector) | [Product page](https://www.mconnectmedia.com/magento-2-csp-report-collector.html)

- Failed Payment Log: [GitHub](https://github.com/mcsventures/magento2-failed-payment-log) | [Product page](https://www.mconnectmedia.com/magento-2-failed-payment-log.html)

- Pending Order Cancel: [GitHub](https://github.com/mcsventures/magento2-pending-order-cancel) | [Product page](https://www.mconnectmedia.com/magento-2-pending-order-cancel.html)

- Email Log: [GitHub](https://github.com/mcsventures/magento2-email-log) | [Product page](https://www.mconnectmedia.com/magento-2-email-log.html)

- CMS Revision History: [GitHub](https://github.com/mcsventures/magento2-cms-revision-history) | [Product page](https://www.mconnectmedia.com/magento-2-cms-revision-history.html)

- Low Stock Digest: [GitHub](https://github.com/mcsventures/magento2-low-stock-digest) | [Product page](https://www.mconnectmedia.com/magento-2-low-stock-digest.html)

- Guest Cart Guard: [GitHub](https://github.com/mcsventures/magento2-guest-cart-guard) | [Product page](https://www.mconnectmedia.com/magento-2-guest-cart-guard.html)

- Admin Action Log: [GitHub](https://github.com/mcsventures/magento2-admin-action-log) | [Product page](https://www.mconnectmedia.com/magento-2-admin-action-log.html)

- Admin Session Manager: [GitHub](https://github.com/mcsventures/magento2-admin-session-manager) | [Product page](https://www.mconnectmedia.com/magento-2-admin-session-manager.html)

- Category Mass Assign: [GitHub](https://github.com/mcsventures/magento2-category-mass-assign) | [Product page](https://www.mconnectmedia.com/magento-2-category-mass-assign.html)

- Order Fraud Hold: [GitHub](https://github.com/mcsventures/magento2-order-fraud-hold) | [Product page](https://www.mconnectmedia.com/magento-2-order-fraud-hold.html)

- Guest Coupon Limit: [GitHub](https://github.com/mcsventures/magento2-guest-coupon-limit) | [Product page](https://www.mconnectmedia.com/magento-2-guest-coupon-limit.html)

- Order Comment Author: [GitHub](https://github.com/mcsventures/magento2-order-comment-author) | [Product page](https://www.mconnectmedia.com/magento-2-order-comment-author.html)

- Group Minimum Order: [GitHub](https://github.com/mcsventures/magento2-group-minimum-order) | [Product page](https://www.mconnectmedia.com/magento-2-group-minimum-order.html)

- Salable Qty Fixer: [GitHub](https://github.com/mcsventures/magento2-salable-qty-fixer) | [Product page](https://www.mconnectmedia.com/magento-2-salable-qty-fixer.html)

- Promo Mass Actions: [GitHub](https://github.com/mcsventures/magento2-promo-mass-actions) | [Product page](https://www.mconnectmedia.com/magento-2-promo-mass-actions.html)

All our Magento 2 extensions: https://www.mconnectmedia.com/magento-2-extensions.html

## License

MIT. See [LICENSE](LICENSE). Free to use, change and share, with no warranty. Report problems in [GitHub issues](https://github.com/mcsventures/magento2-store-health-check/issues).
