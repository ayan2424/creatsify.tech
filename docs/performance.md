# Performance checks

Run a production build against local fixtures, then run Lighthouse 12.8.2 on the homepage with Chromium mobile simulation, WebGL disabled and an empty cache. Check the portfolio and estimator with ordinary and reduced motion. On real iOS and Android, test cold and repeat loads, scroll and play the character. Record device, browser, network and frame intervals. Targets are 16.7 ms desktop and 33.3 ms on a low-end phone.

| Local mobile lab | P6.9 | P7.1 |
| --- | ---: | ---: |
| First load JS (Next build) | 234 kB | 192 kB |
| LCP | 5.9 s | 5.6 s |
| Total blocking time | 510 ms | 370 ms |
| CLS | 0 | 0 |
| Performance | 61 | 69 |

These are single lab observations. The hero poster remains the priority image. Defer project images below the fold, reuse portfolio queries and keep font caching enabled. The live Sora font returned a CDN hit and 86400 s freshness. Local checks covered 21 internal paths and eight viewport widths. Investigate the remaining mobile LCP gap on target devices.

## Field measurements

Run `php tools/vitals.php` from the private checkout. The 28-day report counts opted-in public navigations only, grouped by device and metric. An empty report means no eligible samples. Each p75 is the upper bound of the nearest-rank bucket. LCP uses 50 ms bins, INP 10 ms and CLS 0.005. A null upper bound means overflow. Compare with 2500 ms, 200 ms and 0.1 respectively. Retain the sample counts and report collection dates. Total blocking time cannot substitute for INP. Keep the studio worker scheduled to expire older buckets.
