# Lighthouse audit — 2026-10-28

**Tool:** in-app Chrome Lighthouse (desktop form factor; accessibility, best
practices, SEO only — this is not a performance benchmark).
**Target:** clean seeded SQLite database, `http://127.0.0.1:8000`.
**Result:** **14/14 pages score 100 on Accessibility, Best Practices and SEO.**

| Page | A11y | Best practices | SEO |
|---|---|---|---|
| `/` | 100 | 100 | 100 |
| `/tin-tuc` | 100 | 100 | 100 |
| `/tin-tuc/{slug}` | 100 | 100 | 100 |
| `/cong-trinh` | 100 | 100 | 100 |
| `/cong-trinh/{slug}` | 100 | 100 | 100 |
| `/du-an-dau-tu` | 100 | 100 | 100 |
| `/du-an-dau-tu/{slug}` | 100 | 100 | 100 |
| `/cong-ty-thanh-vien` | 100 | 100 | 100 |
| `/cong-ty-thanh-vien/{slug}` | 100 | 100 | 100 |
| `/tuyen-dung` | 100 | 100 | 100 |
| `/lien-he` | 100 | 100 | 100 |
| `/tim-kiem?q=an` | 100 | 100 | 100 |
| `/en/tin-tuc` | 100 | 100 | 100 |
| `/cpanellogin/login` | 100 | 100 | 100 |

## Issues found and fixed

| Issue | Fix |
|---|---|
| Orange `#f37021` text failed contrast on white/light surfaces (2.7–2.9:1) | Added `--orange-text: #c2410c` for text; 25 CSS text usages updated |
| Footer social links were 36 px touch targets | 44×44 px links with spacing |
| Heading order skipped levels (widget/footer/news/project cards) | Sequential h1→h2→h3 structure |
| Logo intrinsic ratio wrong (195×62 source rendered as 195×48/160×42) | Correct dimensions + `width:auto` |
| English news “READ MORE” links were non-descriptive | Visible “Read more: {title}” text |
| Privacy-policy link `#0284c7` at 4.09:1 | Darkened to `#0369a1` |
| Admin login had no meta description | Added a noindex-safe description |
| News layout used inline `3fr 1fr` / two-column grid at 320 px | Moved to `.news-layout` classes with a 768 px collapse |
| Banner headings touched the viewport edge | `.banner-content` horizontal padding restored |

Raw JSON reports: [`json/`](json/).

**Not covered:** performance scoring, mobile form-factor Lighthouse, Firefox/
Safari, real GA4/CSP enforcement, staging/production assets.
