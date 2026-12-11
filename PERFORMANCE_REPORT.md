# MASR Security — Performance and Reliability Report

Audit date: 24 October 2026 (Cairo).

The site is substantially lighter and faster in the local browser tests. Several checkout and payment defects were corrected. The tested release is now deployed on Vercel and basic live-page checks passed. A real Paymob transaction and provider delivery/reconciliation still need verification before payment reliability can be signed off. The dependency security updates were subsequently completed and verified as recorded below.

## What the measurements mean

“Before” is the working project at the start of this audit, including its existing uncommitted work. “After” includes the changes listed below. Page weight means the data downloaded during the browser test. LCP is the time until the largest visible item appears. TTFB is the wait for the first response from the server.

Tests ran on this Mac using Laravel 13.30.1, PHP 8.5.5, Vite 8.2.2, Tailwind CSS 4.3.3, Alpine.js 3.17.1, and Lighthouse 13.5.0. These laboratory measurements used local PHP 8.5.5; the later hosted release was verified to respond on PHP 8.4.14.

Browser tests used the local MySQL catalogue with 14 products, 10 categories and 2 packages. No product photographs are currently stored; product pages show their designed placeholders. Add real photographs and repeat these tests before treating the page weights as representative of the finished catalogue.

Debug output was disabled for all before/after browser tests. A temporary process-only encryption key, separate audit cookies, and an in-memory cache kept the audit separate from existing sessions and cached business data. No `.env` secrets were edited. Browser tests used the production Vite build, but the PHP development server did not use production asset compression or a CDN.

Each Lighthouse entry is one fresh browser run with its standard simulated mobile or desktop profile. TTFB and HTML-response timings are medians of five requests. These are local laboratory results, not measurements from a phone on an Egyptian mobile network or a production hosting plan.

## Before and after

### Mobile

| Page | Score /100 | Largest item visible, seconds | First server response, ms | Page weight, KB | Database reads* |
| --- | ---: | ---: | ---: | ---: | ---: |
| Home — EN | 81 → 96 | 4.65 → 2.55 | 32.94 → 33.40 | 712.5 → 299.7 | 3 → 3 |
| Category — EN | 90 → 98 | 3.45 → 2.10 | 18.60 → 17.94 | 447.1 → 199.2 | 5 → 5 |
| Product — EN | 90 → 98 | 3.45 → 2.10 | 19.12 → 19.09 | 449.9 → 202.1 | 5 → 5 |
| Home — AR | 82 → 95 | 4.65 → 2.55 | 33.72 → 33.45 | 715.4 → 302.6 | 3 → 3 |
| Category — AR | 90 → 98 | 3.45 → 1.95 | 16.96 → 18.42 | 448.1 → 200.3 | 5 → 5 |
| Product — AR | 90 → 98 | 3.45 → 1.96 | 19.07 → 17.85 | 451.0 → 203.1 | 5 → 5 |

*Database reads are from separate isolated feature-test fixtures with one product, not the MySQL browser sessions. They are included to show application query behaviour; they must not be interpreted as the queries underlying the TTFB column. The larger-catalogue test appears below. KB uses 1,000 bytes.

The English home page became 57.9% lighter; Arabic became 57.7% lighter. Server response times changed only slightly, so this audit does not claim a meaningful backend speedup for these pages.

### Desktop and other browser measurements

All tested pages had zero measured layout shift (CLS = 0) and zero main-thread blocking time (TBT = 0) in both passes. Real-user interaction delay (INP) was not measured. The table below records first visible content (FCP) and largest visible content (LCP).

| Language / page | Desktop score before → after | Desktop LCP, seconds | Mobile FCP, seconds | Desktop FCP, seconds |
| --- | ---: | ---: | ---: | ---: |
| EN / home | 99 → 100 | 0.88 → 0.52 | 2.10 → 1.95 | 0.44 → 0.46 |
| EN / category | 100 → 100 | 0.72 → 0.48 | 1.95 → 1.95 | 0.44 → 0.44 |
| EN / product | 100 → 100 | 0.72 → 0.48 | 1.95 → 1.95 | 0.44 → 0.44 |
| AR / home | 99 → 100 | 0.92 → 0.56 | 2.10 → 2.10 | 0.48 → 0.48 |
| AR / category | 100 → 100 | 0.72 → 0.50 | 1.95 → 1.80 | 0.44 → 0.46 |
| AR / product | 100 → 100 | 0.72 → 0.48 | 1.95 → 1.80 | 0.46 → 0.44 |

Desktop page weights differ from mobile by at most one byte in these runs; the mobile table gives the effective totals. No Lighthouse run reported a runtime error or a warning.

### Cart, checkout and administration

The empty guest cart returned a real page: English TTFB was 14.35 → 14.79 ms; Arabic was 14.59 → 16.21 ms. These small differences are not a proven regression or improvement.

An empty cart redirects away from checkout, and an anonymous visitor is redirected away from administration. Those redirects were verified, but their timings are not measurements of a populated checkout or authenticated dashboard. The following are application-only feature-test measurements of the actual pages, excluding browser rendering, network travel and process startup:

| English page / isolated fixture | Database reads before → after | Application response median, ms | Database time, ms, final sample before → after |
| --- | ---: | ---: | ---: |
| Home | 3 → 3 | 7.14 → 7.40 | 0.18 → 0.18 |
| Category | 5 → 5 | 6.32 → 5.25 | 0.23 → 0.39 |
| Product | 5 → 5 | 5.45 → 4.82 | 0.15 → 0.12 |
| Populated cart | 4 → 4 | 4.41 → 4.82 | 0.10 → 0.11 |
| Populated checkout | 4 → 4 | 7.93 → 6.98 | 0.17 → 0.13 |
| Order confirmation | 6 → 5 | 4.24 → 4.47 | 0.10 → 0.10 |
| Admin dashboard, warm cache | 0 → 0 | 1.97 → 2.33 | 0.00 → 0.00 |

The confirmation page now makes one fewer database read (six down to five). Its tiny timing differences are measurement noise; the established improvement is the removed query. Fixtures have controlled record counts but generated text, so small differences elsewhere should not be sold as speed gains.

## What was fixed

1. Reduced the bundled banner and logo downloads with responsive WebP images, preserving the originals and existing upload settings. The image-only pass improved the English home mobile score from 81 to 89 and reduced its download from 712.5 KB to 439.2 KB.
2. Reduced the embedded browser icon from 151,818 to 12,354 bytes. The final English home mobile result reached 96, at 299.7 KB. The banner variants are 23,890 / 58,318 / 91,940 bytes; logo variants are 4,814 / 11,866 bytes.
3. Kept pending Paymob payments pending until the final callback. Previously, an intermediate pending callback could permanently mark a payment failed and prevent the later success from being applied.
4. Returned a retryable HTTP 503 response for unexpected webhook processing errors, instead of falsely acknowledging successful receipt. Invalid signatures still cannot update payment state. Actual Paymob redelivery remains to be verified with the provider.
5. Removed payment matching through an unsigned merchant reference. A regression test demonstrated that a valid signed callback could otherwise be redirected to a different order with the same amount. Matching now uses stored Paymob order or transaction identifiers. Live activation must confirm the provider’s intention order ID is stored correctly.
6. Matched checkout address validation to the 255-character database field, preventing a long address from reaching an insert that MySQL could reject.
7. Kept the latest five guest order references. Previously, the sixth order could receive an inaccessible confirmation page.
8. Removed the duplicate payment lookup on order confirmation while preserving selection of the latest payment.
9. Added five missing admin labels in each language: account, pricing, inventory, low-stock threshold and specifications.
10. Applied the three existing additive migrations locally: a nullable image storage key, the category/brand link table, and the catalogue lookup indexes. No old migration was edited and no table or business record was deleted.
11. Applied the approved admin translation change: order/product/payment/quote statuses, product types and payment methods now follow the selected language. The underlying status values and payment behaviour were preserved.

## Checks completed

- Dependency installation and the production asset build succeeded. Initial build: 468 ms; final build: 435 ms. Build timings are local and are not visitor loading times.
- Initial full PHP suite: 463 passed, four skipped. Final full suite: 478 passed, 4 skipped, 4,008 assertions. Additional tests were added during this audit. The four skipped cases require the separate PostgreSQL concurrency test database. The normal suite uses isolated SQLite, not the live MySQL business database.
- Nine JavaScript tests passed. PHP formatting and whitespace checks passed.
- Enumerated 101 application routes; controller methods, middleware and literal controller view references resolve. Tested 45 customer/admin page scenarios in each language with correct HTML language and reading direction.
- Registration, login, logout, browsing, literal search and filters, carts, server-calculated totals, checkout, order access, admin product/category/order management and logo/image upload paths passed automated tests. Admin access is enforced server-side; repeated failed login attempts are rate limited.
- State-changing forms on the tested pages include CSRF tokens. Real local requests without a cart CSRF token returned HTTP 419 in both languages. The Paymob webhook is the deliberate exception and validates its signature.
- Twenty browser page/viewport combinations across home, category, product, login and registration had no horizontal overflow, broken image loads or JavaScript errors. Password visibility controls worked in both languages. Authenticated admin/account layouts were rendered in feature tests, not visually signed off in a browser.
- Payment tests cover invalid signatures, wrong amounts, duplicate finalization, pending-to-success transition, unexpected processing errors and the unsigned-reference attack. Gateway HTTP calls are simulated in tests; no live charge was made.
- Upload tests cover normal uploads, rollback/failure handling and invalid-image handling. Real remote storage delivery and real SMTP delivery were not exercised.
- Configuration, route, view and event cache commands all succeeded using temporary cache locations, which were removed afterwards. Local development was not left with production caches enabled.
- The earlier log’s missing-key error was historical: an application key was already present when current configuration was checked. Current local settings are intentionally `APP_ENV=local` and `APP_DEBUG=true`. Neither was changed. Other recent error entries from this audit include deliberately injected test failures, not evidence of recurring customer incidents.
- Local business record counts remained 14 products, 10 categories, three orders, five order items and four users after the schema changes. Product photos remain zero. Migration status now has no pending entries locally.

## Remaining decisions and risks

**Before accepting live payments:** supply the real Paymob keys and integration identifiers through the production secret manager, verify callback/return URLs over HTTPS, and complete successful, failed, delayed and repeated callback tests with Paymob. All inspected Paymob credential/integration fields were unset locally; the local simulator was disabled. Cash-on-delivery behaviour passed tests. Unknown signed callbacks remain logged and acknowledged by the existing handler, so reconciliation and alerting are still necessary for early or unmatched deliveries.

**Dependency security updates completed:** approved release preparation updated CommonMark 2.10.0 → 2.10.4, Symfony HttpFoundation 8.1.6 → 8.1.9, Vite 8.2.2 → 8.2.4, concurrently 10.0.5 → 10.0.6, shell-quote 1.9.0 → 1.12.0, and source-map-js 1.2.1 → 1.2.2, with their required lockfile metadata. The declared major-version ranges were preserved. Fresh Composer and npm audits both report zero known advisories. This clears the previously recorded dependency findings; it does not establish that no undiscovered vulnerability exists.

**Arabic finishing work:** application translation catalogues now have matching keys and no unresolved literal application references were found. The approved admin enum-label translations have been applied and verified in both English and Arabic. Default framework validation messages can also fall back to English because a dedicated Arabic validation catalogue is absent. Some empty-configuration branding/hero fallback text remains English. These are remaining text gaps, even though the tested layouts and language directions work.

**Scale has not been proven:** the local catalogue and order history are too small to establish a visitor or orders-per-minute limit. No production concurrency/load test, mobile-network test in Egypt, recovery drill, MySQL locking stress test, production OPcache check, or real-user INP collection was performed.

**Hosting recommendation:** use managed Laravel/PHP hosting with HTTPS, managed MySQL, automatic backups, monitored workers and a way to increase resources. Laravel Cloud or a Forge-managed server are candidates supported by Laravel’s deployment guidance; this is a recommendation to evaluate them, not a measured comparison of providers or regions. Choose the region and server size after testing the deployed site from Egypt. [Laravel deployment guidance](https://laravel.com/framework/docs/deployment).

**Delivery and growth:** serve public images and built assets through a CDN, with compression and cache headers. Keep cart, checkout, account, admin pages and payment callbacks out of public full-page caching. A CDN such as Cloudflare can cache static resources near visitors; its actual benefit to this deployment has not been measured. [Cloudflare CDN documentation](https://developers.cloudflare.com/cache/).

**Cache, sessions and queues:** database-backed cache, sessions and queues are already configured. Keep these shared services rather than file-based state when using more than one application server; consider Redis when measurements show database cache/session load is material. Keep purchases and current prices out of shared full-page caches. Password emails and uploaded-image resizing are still synchronous; moving them to workers needs a monitored worker setup and delivery/failure tests first. It was not changed without those deployment decisions. [Laravel queue operation](https://laravel.com/framework/docs/13.x/queues).

## Questions a client is likely to ask

**How fast does the site load on mobile in Egypt?** The local simulated-mobile tests show the largest home content at about 2.55 seconds, down from 4.65 seconds. Final category/product results were about 1.95–2.10 seconds. Actual Egyptian mobile-network speed was not measured, so those are not promises for real visitors.

**Can it handle many visitors at once?** That is not yet established. The larger fixture tests kept queries bounded, but a hosting-specific concurrency test is needed before quoting a visitor limit.

**Is checkout and payment reliable and secure?** Several confirmed defects were fixed and regression tests pass. Access checks, server-calculated prices and signature checks are present. Real Paymob operation is not signed off; credentials, live delivery, reconciliation, production configuration and live verification still require completion.

**Is it fast in Arabic and English?** Yes in these local tests: mobile home scores were 96 English / 95 Arabic, and category/product scores were 98 in both. Desktop scores were 100. Some Arabic validation and empty-configuration fallback text still needs finishing as described above.

**What happens when traffic grows?** Monitor response time, database load, payment callback failures and queue backlog. Add shared cache capacity, workers and application resources based on those measurements. Today’s test does not establish the traffic level at which upgrades will be required.

**What do you recommend for hosting?** Managed Laravel hosting with monitored MySQL, backups, HTTPS and workers. No specific machine size, monthly cost or regional speed claim is supported by this local audit.

## Engineer handover

### Database and larger-catalogue measurements

The stress fixture uses 50 products with 400 photos and a package with eight components; the package editor and price-preview tests use 500 products. Relationships are eagerly loaded, lists are paginated, category/settings/menu metadata is already cached, and existing cache tests exercise invalidation after admin changes. No new N+1 defect was demonstrated, so those areas were preserved.

| Page, cold cache | Queries before → after | SQL time in final sample, ms | Application median, ms |
| --- | ---: | ---: | ---: |
| package-editor | 1 → 1 | 0.21 → 0.21 | 6.25 → 5.78 |
| product-detail | 7 → 7 | 0.19 → 0.25 | 6.45 → 6.80 |
| home | 9 → 9 | 0.76 → 0.69 | 16.62 → 16.46 |
| shop | 5 → 5 | 0.39 → 0.40 | 15.40 → 13.77 |
| package-detail | 6 → 6 | 0.35 → 0.33 | 9.66 → 10.23 |
| dashboard | 4 → 4 | 0.15 → 0.11 | 3.47 → 2.85 |
| product-editor | 5 → 5 | 0.15 → 0.18 | 9.16 → 10.05 |

The busiest measured cold page was home (nine queries; final sampled SQL time 0.69 ms). Warm dashboard requests use zero SQL queries in this isolated cache fixture; a cold dashboard uses four. These are query-bound and fixture tests, not concurrent visitor capacity tests.

Existing unique indexes cover product/category slugs, SKU, email and order number. Order user/status and the main relation foreign-key lookups are indexed. Two previously pending indexes now cover `(products.category_id, status, created_at)` and `(product_specs.product_id, sort_order)`. No duplicate migration or speculative extra index was added.

The read-only MySQL plans showed:

- Category lookup before the new index: category-only filtering plus sorting, estimated cost 1.09 for the inspected category. After application: the new category/status index is used, estimated cost 0.35. These costs are optimizer estimates, not milliseconds.
- A controlled read-only comparison on category 2 ignored the new index to reproduce the old access path: `EXPLAIN ANALYZE` read 14 product rows and finished at 0.0749 ms. Allowing the new index read two matching rows and finished at 0.0362 ms. This was a single tiny-data comparison; it does not establish a production speedup.
- Dashboard top sellers: order-item scan, join to orders and a temporary aggregation/sort. With five order items this was not a measured bottleneck. Large-history aggregates should be benchmarked before adding indexes or changing the reporting model.
- Payment transaction-ID lookup: a full scan on the three-row payment table; provider transaction/order identifiers have no dedicated indexes. Evaluate those indexes against a realistic payment history before introducing a new migration.
- Substring catalogue search (`%camera%` across names/SKU/model) can scan products and sort. Ordinary extra indexes do not eliminate this pattern; reassess search architecture when the catalogue is large enough to measure the need.

### Frontend findings

The build already minifies assets and splits storefront, administration, gallery, catalogue and company-profile code. The main storefront stylesheet is 69.75 KB raw / 12.66 KB gzip; admin CSS is 69.16 / 12.39 KB; shared app CSS is 40.08 / 7.88 KB. Storefront JavaScript is 3.54 / 1.47 KB plus Alpine 54.20 / 19.09 KB and its small preload helper. These bundles did not change in this audit; image delivery produced the measured gain.

Below-fold image components already use lazy loading and dimensions; the hero is eager with high fetch priority. Responsive derivatives already exist for uploaded media. The brand images were the demonstrated exception fixed here. The page uses system fonts, so there was no external font download to preload. Lighthouse reported no actionable unused-CSS savings; it still estimated about 32 KB of Alpine code unused on the sampled home page and about 150 ms of render-blocking stylesheet opportunity. That coverage estimate is not proof Alpine can be removed without breaking menus, carts and filters.

### Production commands

The dependency updates are now tested. For a future conventional-server deployment, run these commands only after production secrets are configured and pending migrations on the actual production database are reviewed. The local migrations are applied. A read-only check of the connected production database also found every release migration recorded as applied. The current Vercel release has already built successfully; no manual production commands are needed for this deployment. The following commands are a reference for a conventional server, not commands to run blindly on Vercel. Build in the release pipeline where possible. Do not run the development server or Vite development server as production services.

```sh
composer install --no-dev --optimize-autoloader --no-interaction
npm ci
npm run build
php artisan migrate:status --no-interaction
# After reviewing and backing up the production database:
php artisan migrate --force --no-interaction
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction
php artisan event:cache --no-interaction
php artisan queue:restart --no-interaction
```

Use `APP_ENV=production`, `APP_DEBUG=false`, `PAYMOB_SANDBOX_MODE=false`, HTTPS and secure session cookies in production. Retain the established application key; do not rotate it as a deployment step. Confirm OPcache in the actual PHP web-server process: it is loaded in the inspected CLI, but CLI OPcache is off and PHP-FPM was not inspected. Configure a process monitor for queue workers if asynchronous work is introduced. The cache commands were verified in isolated temporary locations; actual production execution was not performed.

### Files changed by this audit

The checkout contained extensive pre-existing changes. This list describes only paths edited by this audit, not ownership of the entire Git diff.

- `app/Enums/OrderStatus.php`
- `app/Enums/PaymentMethod.php`
- `app/Enums/PaymentStatus.php`
- `app/Enums/ProductStatus.php`
- `app/Enums/ProductType.php`
- `app/Enums/QuoteStatus.php`
- `app/Http/Controllers/CheckoutController.php`
- `app/Http/Controllers/Payments/PaymobWebhookController.php`
- `app/Http/Requests/CheckoutRequest.php`
- `app/Services/Payments/PaymobGateway.php`
- `app/Services/MediaVariants.php`
- `app/Services/ProductImageStorage.php`
- `composer.lock`
- `package-lock.json`
- `lang/en/admin.php`
- `lang/ar/admin.php`
- `public/favicon.svg`
- `public/images/branding/masr-security-hero-640.webp`
- `public/images/branding/masr-security-hero-1280.webp`
- `public/images/branding/masr-security-hero-1920.webp`
- `public/images/branding/masr-security-logo-160.webp`
- `public/images/branding/masr-security-logo-320.webp`
- `tests/Feature/BrandSettingsTest.php`
- `tests/Feature/ClientAuditTest.php`
- `tests/Feature/MediaOptimizationTest.php`
- `tests/Feature/PaymobGatewayTest.php`
- `tests/Feature/ProductBrandMigrationTest.php`
- `PERFORMANCE_REPORT.md`

### Evidence and remaining approvals

Raw Lighthouse JSON files for baseline, image-only and final passes are in `/tmp/masr-browser-before/`, `/tmp/masr-browser-after/` and `/tmp/masr-browser-final/`. Local timing, test and advisory logs are `/tmp/masr-*.log` and `/tmp/masr-*-audit.json`; these are temporary artifacts, not durable client evidence. The tables above preserve the measured results in this report.

The nine-file admin-label translation change was applied after explicit approval. All 27 targeted locale/audit tests passed, including the two new English/Arabic admin-label scenarios; the full suite then passed with 478 tests passed and four skipped. These display-text changes did not introduce another performance optimization; the before/after performance tables above retain the measured optimization results. Dependency patching is complete. Production access and basic hosted-release verification are now complete. A monitored worker/queue rollout, capacity testing, real product photography and live Paymob validation remain outstanding.

Payment authenticity was checked against [Paymob’s signed-field specification](https://developers.paymob.com/paymob-docs/developers/webhook-callbacks-and-hmac/hmac/hmac-transaction-callback). Dependency findings came from the installed lockfiles and current advisory checks; examples include [Symfony’s header parsing advisory](https://symfony.com/cve-2026-108082), [CommonMark denial-of-service advisory](https://github.com/advisories/GHSA-3q6v-r5mr-hxv8) and [shell-quote advisory](https://github.com/advisories/GHSA-pqg4-j6r4-53mv).

## Release verification update — 24 October 2026

The security-patched release passes the complete test suite on the same database engine selected in the Vercel configuration: **482 PostgreSQL tests passed, with no skips and 4,048 assertions**. The separate SQLite run passed **478 tests**, with its four PostgreSQL-only cases skipped and 4,008 assertions. Nine JavaScript tests passed. Formatting, Composer validation, installed-platform requirements and the production Vite build passed; the patched build took 502 ms locally.

This extra verification found and fixed a PostgreSQL-specific product-upload failure path. A failed insert left its transaction unusable before object cleanup could run, leaving newly uploaded files behind. A nested transaction now rolls back the insert before cleanup executes. The existing 19-case product-image suite passed on PostgreSQL after the fix. Existing business files were not deleted by this verification. One historical migration test was also corrected to preserve its previous table and index under temporary names instead of trying to drop a table that newer foreign keys reference. These operations occurred only in the isolated test database.

The first simultaneous test runs interfered with their shared fake-upload directory. They were rerun sequentially; all cases passed. The final PostgreSQL run includes the previously skipped pricing-lock/concurrency cases. This does not replace a production visitor-capacity test or a real payment-provider test.

The performance tables above describe the earlier measured optimization passes. The later security updates and upload-failure correction were not another performance optimization, and no new browser speed claim is made for them. The patched Vite build retained the displayed storefront asset filenames.

The linked deployment target is Vercel project `masr-security`. Its project configuration selects PostgreSQL, unlike the local MySQL development configuration. The pinned `vercel-php@0.8.0` runtime targets PHP 8.4 according to the [runtime maintainer’s version table](https://github.com/vercel-community/php#-versions); the hosted build completed successfully and live responses identified PHP 8.4.14.

**Deployment status: DEPLOYED — 24 October 2026.** After the owner approved Vercel team access, release `dpl_3pxcA1d6DijnVxMqGDnYqbhfMykH` built successfully and was promoted to [masr-security.vercel.app](https://masr-security.vercel.app). The main domain was verified to point to that deployment. The team alias also points to it. No production secrets were edited, no production migrations were run, and no orders, users or existing business records were deleted. Ordinary page checks created only their own guest sessions/cache entries.

A source release archive, excluding environment files, dependency folders, local databases and private working files, is prepared at `/tmp/masr-security-release.tar.gz`. It contains the 410 source/assets files uploaded for this deployment; deployment and domain verification are recorded separately above. Release archive SHA-256: `5e97abfee27a203ac5bfb16dad4a4327d03a8ccc40667069ec2bd242836f5daa`.

The prepared release also passed a clean, production-only `composer install --no-dev --optimize-autoloader` in a separate temporary source copy, followed by successful configuration, route, view and event cache compilation. No production credentials were used for that check.


## Hosted release checks — 24 October 2026

The production build completed with Vite 8.2.4, including the patched PHP dependencies and optimized autoload files. Vite took 715 ms in the hosted build. The only identified build warning explains that the existing explicit `builds` configuration takes precedence over dashboard build settings. The build succeeded; this warning is informational.

The release was requested with production settings and `--skip-domain`. Vercel updated the team alias during staging, while the main `masr-security.vercel.app` address remained on the previous release. After the checks passed, an explicit promotion switched the main address. Both mappings were then inspected. The previous deployment remains available for a provider rollback if required; no schema change accompanied this release.

Checks on the exact release returned successful pages for home, catalogue, category filtering, search using the actual `q` parameter, a real product, cart, login and registration. The empty checkout route completed its expected redirect; this does not demonstrate a populated live checkout. English pages used `lang="en" dir="ltr"`. Arabic home, catalogue, category, search, product, cart, login and registration used `lang="ar" dir="rtl"`. The guest admin request returned HTTP 302 to login. The responsive WebP and SVG favicon returned HTTP 200 with the correct content types. Product edits, uploads, admin login, order creation and payment were covered by the isolated automated suite, not exercised with real production writes.

On the Arabic staged release, single-request TTFB / total response measurements from this audit machine were: category 632 / 690 ms; search 435 / 497 ms; product 556 / 581 ms; cart 430 / 446 ms; login 500 / 504 ms; registration 554 / 556 ms. The empty-checkout redirect chain took 695 / 707 ms. These include the authenticated Vercel request path and network travel. They are smoke-test observations, not Egyptian mobile measurements or a comparable before/after performance study. No hosted Lighthouse score or capacity limit is claimed.

After promotion, the main address returned HTTP 200 for home, search and product. Its Arabic language-switch request also completed successfully and returned `lang="ar" dir="rtl"`; that single redirect-chain request measured 916 ms TTFB / 969 ms total from the audit machine. Their application-reported processing times were 128, 158 and 124 ms respectively; these are server processing durations, not TTFB. Production environment key names were checked without exposing values. Protected secrets could not be downloaded and were not modified; key presence alone does not prove Paymob credentials are valid. Live Paymob delivery, a controlled real transaction, refunds/reconciliation, authenticated production administration and traffic-capacity testing remain unverified.

The connected production PostgreSQL database records all 23 repository migrations as applied, including image storage, category/brand relations and catalogue indexes. This was a read-only migration-history check, not an exhaustive physical-schema or data-integrity audit. No new migration was necessary for this release.
