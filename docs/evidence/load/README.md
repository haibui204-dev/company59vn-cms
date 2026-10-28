# Local load/stability smoke — 2026-10-28

**This is a bounded local smoke, not a capacity/load test.** The target was the
PHP built-in development server in **single-worker** mode on SQLite. `artisan
serve` warned that `PHP_CLI_SERVER_WORKERS` is ignored without `--no-reload`, so
these numbers reflect one worker, not four. It cannot predict
production throughput; its purpose was to catch concurrency errors, 5xx
responses and SQLite lock failures before staging.

## Results

| Endpoint | Requests | Concurrency | Failed | Non-2xx | Req/s | Mean per request |
|---|---|---|---|---|---|---|
| `/` | 300 | 10 | 0 | 0 | 2.49 | 402 ms |
| `/tin-tuc` | 300 | 10 | 0 | 0 | 2.91 | 343 ms |
| `/cong-trinh` | 300 | 10 | 0 | 0 | 2.94 | 340 ms |
| `/lien-he` | 300 | 10 | 0 | 0 | 2.99 | 334 ms |
| `/tim-kiem?q=an` | 300 | 10 | 0 | 0 | 2.67 | 375 ms |
| `/api/v1/news?per_page=10` | 100 | 5 | 48 (all 429) | 48 | 3.96 | 253 ms |

- No **5xx**, no PHP exceptions, no `database is locked`, no timeouts.
- The API's 48 non-2xx responses are the expected `throttle:60,1` rate limit
  (52 requests succeeded). This confirms the limiter, not a defect.
- HTML pages were ~120–170 KB per request; the dev server is the bottleneck.
- Server log remained clean; aborted keep-alive connections at test stop are
  client-side (`ab` timeout), not application errors.

Raw ApacheBench reports: [`home.txt`](home.txt), [`news.txt`](news.txt),
[`projects.txt`](projects.txt), [`contact.txt`](contact.txt),
[`search.txt`](search.txt), [`api.txt`](api.txt).

## Not covered

- Production/staging web server (Apache/Nginx + PHP-FPM), MySQL 8, OPcache,
  Brotli/gzip, CDN/WAF.
- Sustained soak, ramp-up, large payloads, authenticated admin traffic, POST
  submissions, or concurrent writes.
- A real load-test sign-off is still **NOT RUN**.
