# URL Migration & SEO Redirection Strategy

## 1. Overview & Objective

To preserve 100% of organic search ranking, domain authority, and backlink integrity from the legacy Company 59 website, all historical URL structures (including OpenCart dynamic query strings and `.html` permalinks) are mapped to canonical modern routes with HTTP 301 Permanent Redirects.

---

## 2. Global URL Transformation Rules

```
┌────────────────────────────────────────────────────────────┐
│                    Legacy URL Pattern                      │
├────────────────────────────────────────────────────────────┤
│ 1. OpenCart Query Strings (?route=information/information) │
│ 2. Legacy .html Extensions (/gioi-thieu.html)              │
│ 3. OpenCart SEO Keyword Aliases (oc_url_alias_description) │
└─────────────────────────────┬──────────────────────────────┘
                              │
                              ▼  (HTTP 301 Permanent Redirect)
┌────────────────────────────────────────────────────────────┐
│                    Target Canonical URL                    │
├────────────────────────────────────────────────────────────┤
│ Clean RESTful Slugs (/gioi-thieu, /cong-trinh/tru-so-bqp)  │
└────────────────────────────────────────────────────────────┘
```

---

## 3. Static & Category Route Redirection Map

| Legacy URL | Target Canonical URL | HTTP Status | Notes |
|---|---|---|---|
| `/index.php` | `/` | 301 | Homepage root |
| `/index.php?route=common/home` | `/` | 301 | Legacy homepage parameter |
| `/gioi-thieu.html` | `/gioi-thieu` | 301 | Company Overview |
| `/about.html` | `/gioi-thieu` | 301 | Alias |
| `/about` | `/gioi-thieu` | 301 | English / generic about |
| `/lich-su-truyen-thong.html` | `/lich-su-truyen-thong` | 301 | History & Milestones |
| `/ban-lanh-dao.html` | `/ban-lanh-dao` | 301 | Leadership |
| `/bao-cao-nang-luc.html` | `/bao-cao-nang-luc` | 301 | Capacity Reports |
| `/nang-luc-thiet-bi.html` | `/nang-luc-thiet-bi` | 301 | Equipment Fleet |
| `/cong-trinh-xay-dung.html` | `/cong-trinh` | 301 | Projects Index |
| `/du-an-dau-tu.html` | `/du-an-dau-tu` | 301 | Investments Index |
| `/cong-ty-thanh-vien.html` | `/cong-ty-thanh-vien` | 301 | Subsidiaries Index |
| `/tin-tuc.html` | `/tin-tuc` | 301 | News Index |
| `/tuyen-dung.html` | `/tuyen-dung` | 301 | Careers Index |
| `/careers.html` | `/tuyen-dung` | 301 | Careers alias |
| `/lien-he.html` | `/lien-he` | 301 | Contact Page |
| `/contact.html` | `/lien-he` | 301 | Contact alias |
| `/search.html` | `/tim-kiem` | 301 | Search page |

---

## 4. Dynamic Entity Redirection Matrix

### 4.1 Construction Projects (`congtrinhxaydung`)

| Legacy URL Pattern | Target Canonical Pattern | Resolution Logic |
|---|---|---|
| `/index.php?route=information/congtrinhxaydung&congtrinhxaydung_id={ID}` | `/cong-trinh/{slug}` | Look up `slug` in `projects` by legacy ID |
| `/cong-trinh/{ID}` | `/cong-trinh/{slug}` | 301 redirect to canonical slug |
| `/{legacy_seo_keyword}.html` | `/cong-trinh/{slug}` | Matched via `redirects` table |

### 4.2 News & Articles (`news`)

| Legacy URL Pattern | Target Canonical Pattern | Resolution Logic |
|---|---|---|
| `/index.php?route=information/news&news_id={ID}` | `/tin-tuc/{slug}` | Look up `slug` in `news_articles` by legacy ID |
| `/tin-tuc/{ID}` | `/tin-tuc/{slug}` | 301 redirect to canonical slug |
| `/{legacy_seo_keyword}.html` | `/tin-tuc/{slug}` | Matched via `redirects` table |

### 4.3 Investment Projects (`duandautu`)

| Legacy URL Pattern | Target Canonical Pattern | Resolution Logic |
|---|---|---|
| `/index.php?route=information/duandautu&duandautu_id={ID}` | `/du-an-dau-tu/{slug}` | Look up `slug` in `investments` by legacy ID |
| `/du-an-dau-tu/{ID}` | `/du-an-dau-tu/{slug}` | 301 redirect to canonical slug |

### 4.4 Member Companies (`congtythanhvien`)

| Legacy URL Pattern | Target Canonical Pattern | Resolution Logic |
|---|---|---|
| `/index.php?route=information/congtythanhvien&congtythanhvien_id={ID}` | `/cong-ty-thanh-vien/{slug}` | Look up `slug` in `subsidiaries` by legacy ID |
| `/cong-ty-thanh-vien/{ID}` | `/cong-ty-thanh-vien/{slug}` | 301 redirect to canonical slug |

---

## 5. Middleware Redirection Handler Implementation

The `RedirectsMiddleware` intercepts unmatched routes and queries the indexed `redirects` table in under 1ms:

```php
namespace App\Http\Middleware;

use App\Models\Redirect;
use Closure;
use Illuminate\Http\Request;

class UrlRedirectMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $path = '/' . ltrim($request->path(), '/');

        // Check exact match in redirects table
        $redirect = Redirect::where('source_path', $path)
            ->where('is_active', true)
            ->first();

        if ($redirect) {
            $redirect->increment('hit_count');
            return redirect($redirect->target_path, $redirect->status_code);
        }

        // Check query string parameters (OpenCart legacy route format)
        if ($request->has('route')) {
            $route = $request->query('route');
            if ($request->has('congtrinhxaydung_id')) {
                $p = \App\Models\Congtrinhxaydung::find($request->query('congtrinhxaydung_id'));
                if ($p) return redirect("/cong-trinh/{$p->congtrinhxaydung_id}", 301);
            }
            if ($request->has('news_id')) {
                $n = \App\Models\News::find($request->query('news_id'));
                if ($n) return redirect("/tin-tuc/{$n->news_id}", 301);
            }
        }

        return $next($request);
    }
}
```
