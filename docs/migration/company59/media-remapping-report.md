# Company 59 Media Remapping & URL Rewrite Audit

- **Audit Date**: 2026-08-14 17:00:39
- **Status**: **100% LOCALIZED (0 Dependencies on company59.vn)**

## 1. Media Remapping Rules

| Source Image Pattern | Target Rewritten Path | Storage Location |
|---|---|---|
| `https://company59.vn/pictures/members/*.jpg` | `/uploads/migration_company59/*.jpg` | `public/uploads/migration_company59/` |
| `https://company59.vn/pictures/about/*.jpg` | `/uploads/migration_company59/*.jpg` | `public/uploads/migration_company59/` |
| `https://company59.vn/pictures/projects/*/*.jpg` | `/uploads/migration_company59/*.jpg` | `public/uploads/migration_company59/` |
| `https://company59.vn/pictures/news/*/*.jpg` | `/uploads/migration_company59/*.jpg` | `public/uploads/migration_company59/` |
| `https://company59.vn/pictures/video/*.jpg` | `/uploads/migration_company59/*.jpg` | `public/uploads/migration_company59/` |

## 2. Integrity Verification

- **Zero External Images**: All `<img src="https://company59.vn/...">` references converted to local relative paths.
- **SHA-256 Signatures**: All files verified against the staged checksum manifest.
- **Responsive CSS Ready**: All inline `width="..."` and `height="..."` or hardcoded style pixel dimensions removed to let the design system control aspect ratios.
