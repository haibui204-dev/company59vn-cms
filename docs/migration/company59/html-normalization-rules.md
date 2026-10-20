# Company 59 HTML Content Normalization & Transformation Rules

## 1. Scope & Strategy

The normalization pipeline transforms uncurated legacy HTML markup from `company59.vn` into clean, semantic, and secure editorial content.

```mermaid
flowchart TD
    A[Legacy Staged HTML] --> B[1. Safe Entity Decoding]
    B --> C[2. Unwrap Theme Containers & Layout Wrappers]
    C --> D[3. Strip Presentation-Only Inline Styles]
    D --> E[4. Rewrite Media URLs to Local Media Library]
    E --> F[5. Rewrite Internal Links to Canonical Routes]
    F --> G[6. Normalize Typography, Spacing & Break Tags]
    G --> H[7. Server-Side Strict Allowlist Sanitization]
    H --> I[Clean Semantic Content in DB]
```

---

## 2. Transformation Rules

### Rule 1: Entity Decoding
- If content starts with `&lt;` or contains escaped tags (`&lt;div`, `&lt;p`, `&lt;h`), run `html_entity_decode(..., ENT_QUOTES | ENT_HTML5, 'UTF-8')`.
- Handle up to 2 levels of encoding safely without altering intentional plain-text ampersands.

### Rule 2: Legacy Layout Container Removal
- Completely unwrap and remove OpenCart template layout wrappers:
  - `content-member`, `member-box`, `block-content`, `scrollB`, `member-pic`, `box-content`, `detail-content`.
- Retain only the inner semantic headings (`<h3>`), paragraphs (`<p>`), and images (`<img>`).

### Rule 3: Presentation Style Stripping
- Strip all `style="..."` attributes completely from all HTML elements.
- Eliminate arbitrary pixel values (e.g. `line-height: 20.7999992370605px; font-size: 13px;`).
- Remove obsolete `<font>` tags.
- Unwrap redundant `<span>` tags.
- Simplify `<strong><span>text</span></strong>` to `<strong>text</strong>`.

### Rule 4: Local Media URL Remapping
- Convert all `https://company59.vn/pictures/...` and relative `pictures/...` URLs to `/uploads/migration_company59/{basename}`.
- Ensure every `<img>` tag has a meaningful `alt="..."` attribute based on filename or context.

### Rule 5: Internal Canonical Link Rewriting
- Convert legacy OpenCart query routes (e.g. `index.php?route=...`) and `.html` paths to modern canonical paths (`/cong-trinh`, `/du-an-dau-tu`, `/tin-tuc`, `/gioi-thieu`, `/lien-he`).

### Rule 6: Typography & Spacing Normalization
- Replace 3+ consecutive `<br>` tags with double `<br>` or semantic paragraph breaks.
- Remove empty paragraphs (`<p></p>`, `<p>&nbsp;</p>`).
- Remove empty `<div>` and `<span>` tags.

### Rule 7: Strict Allowlist Sanitization
- Whitelist approved semantic tags:
  - Headings: `h2, h3, h4, h5`
  - Text: `p, strong, b, em, i, u, blockquote, br, hr`
  - Lists: `ul, ol, li`
  - Media & Tables: `a, img, table, thead, tbody, tr, th, td, figure, figcaption`
- Disallow and strip: `script, style, iframe, object, embed, form, input, onclick, onload, javascript:`.
