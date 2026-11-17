# Upstream corporate ingest (company59.vn)

`c59:ingest-upstream` now ingests the corporate sections that previously
rendered empty after demo content was removed. It is dry-run by default.

```powershell
# Dry run: fetch and report only
C:\xampp\php\php.exe artisan c59:ingest-upstream --only=leadership,subsidiaries,hero_slides,videos,history,recruitment --limit=50

# Apply media + database rows
C:\xampp\php\php.exe artisan c59:ingest-upstream --only=leadership,subsidiaries,hero_slides,videos,history,recruitment --limit=50 --write
```

`--limit=50` is used for the corporate run so all 13 leaders are fetched; the
default limit (12) intentionally caps every group.

## Verified live sources

| Group | Source | Rows | Media |
|---|---|---|---|
| Leadership | `/gioi-thieu/ban-lanh-dao.html` | 13 | 13 avatars |
| Subsidiaries | `/cong-ty-thanh-vien.html` | 5 | 5 photos |
| Hero slides | `/` hero slider (`.bg-page .slide-full .bg`) | 3 | 3 backgrounds |
| Videos | `/gioi-thieu/phim-tu-lieu.html` + `view-video.html?gioithieu_id=*` | 2 | 2 posters |
| History | `/gioi-thieu/lich-su-hinh-thanh-va-phat-trien.html` | 4 milestones | shared banner |
| Recruitment | `/tuyen-dung/vi-tri-tuyen-dung.html` | 1 opening | 1 image |

Videos are verified against YouTube oEmbed before they are written:
`Q1nauzqN6bI` (40 năm xây dựng và phát triển) and `fsTy-VxiyMc`
(Khúc hát tự hào).

## Sections intentionally left empty

The following pages return the OpenCart 404 page (HTTP 200 with
`page-not-found`), so no records are invented:

| Group | Probed path | Result |
|---|---|---|
| Equipment | `/nang-luc.html`, `/nang-luc-thiet-bi.html` | no live page |
| Capacity reports | `/bao-cao.html`, `/gioi-thieu/bao-cao-nang-luc.html` | no live PDF |

Both groups are marked `skipped_groups` in
`storage/migration/company59/reports/production_sync_report.json` and are never
pruned or overwritten by the command.

## Safety contract

- Manifest-gated: only rows whose demo signature still matches
  `database/seeders/demo-content-manifest.php` may be overwritten or pruned.
- Per-group completeness: a partial page, unparseable block or failed required
  image clears the whole group, so `sort_order` never shifts onto a real row.
- Media is copied under `storage/app/public/production_sync` and deduplicated
  by SHA-256; no upstream image is hotlinked.
- VI is canonical; the same description is written to language 2 as a
  documented fallback until an owner-approved EN translation exists.
- Subsidiaries use canonical slugs plus 301 redirects from the legacy
  `/cong-ty-thanh-vien/*.html` detail URLs.
- `cms:demo-content-audit` must stay PASS after every ingest run.
