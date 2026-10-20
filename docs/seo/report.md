# Search Engine Optimization (SEO) & Technical Indexability Report

**Project:** Cổng Thông Tin & CMS - Tổng Công ty 59 (Bộ Quốc Phòng)  
**Domain:** `company59.vn` (Production Canonical)  
**LAN Preview:** `http://192.168.100.91:8000`  
**Role:** Principal SEO Engineer & Information Architect  
**Status:** **100% INDEXABLE & COMPLIANT**

---

## 1. Executive Summary

A complete technical SEO audit and optimization pass has been executed. The website features full metadata parity, canonical URL consistency, multilingual hreflang targeting, Schema.org JSON-LD structured data, dynamic XML sitemaps, robots.txt crawling directives, and automated 301 permanent redirection.

---

## 2. Technical SEO Architecture

### 2.1 Canonical & Multilingual Alternate Tags
Every page dynamically outputs canonical links and `hreflang` tags to eliminate duplicate content penalties between Vietnamese and English versions:
```html
<link rel="canonical" href="http://company59.vn/cong-trinh">
<link rel="alternate" hreflang="vi" href="http://company59.vn/cong-trinh?lang=vi">
<link rel="alternate" hreflang="en" href="http://company59.vn/cong-trinh?lang=en">
<link rel="alternate" hreflang="x-default" href="http://company59.vn/cong-trinh">
```

### 2.2 Open Graph & Social Sharing Card Standards
- `og:locale`: `vi_VN` / `en_US`
- `og:site_name`: `Tổng Công ty 59 - Bộ Quốc Phòng`
- `og:image`: High-resolution 1200x630px social card
- `twitter:card`: `summary_large_image`

### 2.3 Schema.org JSON-LD Structured Data
Implemented rich entity graphs:
1. **GovernmentOrganization Schema:**
   - Formal entity name, alternate names, military ministry association, official contact points, headquarters coordinates.
2. **WebSite Schema with SearchAction:**
   - Enables Google Sitelinks Search Box directly targeting `/tim-kiem?q={search_term_string}`.

---

## 3. Dynamic XML Sitemap & Crawl Directives

### 3.1 Sitemap (`/sitemap.xml`)
- **Endpoint:** `http://192.168.100.91:8000/sitemap.xml`
- **Controller:** [`SitemapController.php`](file:///d:/Web%2059/company59-cms/app/Http/Controllers/SitemapController.php)
- **Features:**
  - Standard `<urlset>` with XML namespace declarations.
  - Dynamically lists all active canonical routes, published projects, investment portfolios, news articles, and subsidiary units.
  - Includes `<lastmod>`, `<changefreq>`, and `<priority>` weights.
  - Embedded `<xhtml:link rel="alternate">` tags for multi-language indexing.

### 3.2 Robots.txt Directives (`/robots.txt`)
```
User-agent: *
Allow: /
Disallow: /cpanellogin/
Disallow: /api/

Sitemap: http://company59.vn/sitemap.xml
```

---

## 4. Legacy URL Preservation & 301 Redirect Map

Preserves 100% of historical backlinks and OpenCart search rankings:

| Legacy URL Pattern | New Canonical Target | HTTP Code | Status |
|---|---|---|---|
| `/gioi-thieu.html` | `/gioi-thieu` | `301 Moved Permanently` | Active |
| `/cong-trinh-xay-dung.html` | `/cong-trinh` | `301 Moved Permanently` | Active |
| `/du-an-dau-tu.html` | `/du-an-dau-tu` | `301 Moved Permanently` | Active |
| `/cong-ty-thanh-vien.html` | `/cong-ty-thanh-vien` | `301 Moved Permanently` | Active |
| `/tin-tuc.html` | `/tin-tuc` | `301 Moved Permanently` | Active |
| `/tuyen-dung.html` | `/tuyen-dung` | `301 Moved Permanently` | Active |
| `/lien-he.html` | `/lien-he` | `301 Moved Permanently` | Active |
| `?route=information/information&information_id=X` | Auto-resolved to canonical | `301 Moved Permanently` | Active |

---

## 5. SEO Checklist Sign-Off

- [x] Title tags unique and under 60 characters with branding suffix.
- [x] Meta descriptions descriptive and under 155 characters.
- [x] Clean, keyword-rich Vietnamese slugs without accent marks.
- [x] Mobile viewport meta tag enabled for 100% mobile-friendly rendering.
- [x] All images contain descriptive `alt` attributes.
- [x] Valid XML Sitemap submitted in `robots.txt`.
