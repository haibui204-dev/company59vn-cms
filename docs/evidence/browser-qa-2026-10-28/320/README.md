# 320 px responsive evidence — 2026-10-28

Captured with headless Chrome via the DevTools Protocol using
`Emulation.setDeviceMetricsOverride` at **320×900 CSS px**, against the clean
seeded SQLite database.

| Page | `scrollWidth` | 320 px overflow | Screenshot |
|---|---|---|---|
| `/` | 305 | none | [`home-cdp.png`](home-cdp.png) |
| `/lien-he` | 305 | none | [`contact-cdp.png`](contact-cdp.png) |
| `/tin-tuc` | 305 | none | [`news-cdp.png`](news-cdp.png) |
| `/cpanellogin/login` | 320 | none | [`login-cdp.png`](login-cdp.png) |

Raw measurements (inner width, scroll width, H1 width, off-canvas elements):
[`metrics.json`](metrics.json).

**Fixes made from this pass:** removed the inline `3fr 1fr` news layout and
two-column grid (now `.news-layout` collapses at 768 px), added `min-width:0`
to contact cards, restored banner horizontal padding, and reduced the footer/
gallery touch-target issues.

**Not covered:** real iOS/Android browsers, 320 px Lighthouse mobile scoring,
orientation changes, screen readers.
