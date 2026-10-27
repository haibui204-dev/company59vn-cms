# Admin content workflows (B-16)

Scope: construction projects (`congtrinhxaydung`) and news (`news`). Investment
projects (`duandautu`) expose the same publish state but have no featured/hot
flag.

## Publish status

| Stored value | Meaning | Public visibility |
|---|---|---|
| `status = 1` | Published | Listed and detail pages resolve |
| `status = 0` | Draft | Public list/detail queries exclude the row (404 on the detail URL) |

The column is the existing `tinyInteger('status')`; B-16 adds no migration.

### Defaults

- **Service / API creates** (`NewsService::createNews`, `ProjectService::createProject`)
  default to **draft** when the request omits `status`.
- **Admin create forms** keep the existing editor behaviour: the
  "Xuất bản ngay" checkbox is checked, and the form submits an explicit
  `status=1`. Unchecking it saves a draft. This is the documented exception to
  the draft default: the current UI intentionally publishes on create.
- `DuandautuController::store` also defaults to draft when `status` is absent.

### Forms and partial updates

Each workflow control is rendered as a hidden `0` followed by a checkbox `1`, so
unchecking a box submits `0` instead of omitting the key. Without the hidden
input an absent key would be treated as "preserve", making it impossible to
unpublish or un-feature a record.

`NewsService::updateNews`, `ProjectService::updateProject` and
`DuandautuController::update` preserve the stored value when the key is absent
(API PATCH/partial form). They never null a workflow column.

## Featured / hot flags

- `noibat = 1` on a construction project: homepage featured grid
  (`ProjectService::getFeaturedProjects`).
- `tinhot = 1` on a news article: hot-news block
  (`NewsService::getHotNews`).
- Both are optional booleans in the store/update FormRequests, so the admin
  form and the authenticated JSON API share the same validation.

## Draft preview

| Route | Name | Ability |
|---|---|---|
| `GET /cpanellogin/preview/news/{id}` | `admin.previews.news` | `content.view` |
| `GET /cpanellogin/preview/projects/{id}` | `admin.previews.projects` | `content.view` |

- Guarded by the normal admin chain (`admin.auth`, MFA/password gates, B-05
  `admin.ability`). A guest is redirected to the admin login; a role without
  `content.view` gets 403.
- Loads the row by primary key, so a draft can be previewed without changing
  its status. The public detail controllers still require `status = 1`.
- Renders the real frontend detail view with a visible preview banner.
- `SeoPresenter::forPreview()` keeps the title, description and social cards
  (so the editor sees the intended result) but emits `noindex, nofollow`, no
  hreflang alternates, a self-referential preview canonical, an `X-Robots-Tag:
  noindex, nofollow, noarchive` header and `Cache-Control: no-store, private`.
  It never points a canonical at an unpublished public URL.
- Preview does not increment the B-09 view counter and does not touch the
  public content cache.

## Tests

`tests/Feature/AdminContentWorkflowTest.php` covers draft 404 / published 200,
preview authentication and noindex/no-store, editor access (preview yes, delete
no), form round-trips for `status`/`noibat`/`tinhot`, absent-field preservation
and the draft default.
