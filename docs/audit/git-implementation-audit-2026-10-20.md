# Git Implementation Audit — Web 59

**Date:** 2026-10-20
**Scope:** Version-control setup and practice in `D:\Web 59` (Laravel 10 CMS), benchmarked against
`D:\web-company59vn-lastest` (legacy OpenCart site).
**Out of scope:** Application-code comparison between the two projects — they are different stacks
and different products. This audit covers Git history, ignore policy, CI, artifacts, secrets/PII,
and review workflow only.
**Method:** Read-only inspection (`git log`, `git status`, `git ls-tree`, `git check-ignore`,
`git count-objects`), file inspection, and CI/config review. No commits, rewrites, or pushes were made.
**Independent review:** `c59-review` profile, session `20261020_212945_34f266`, verdict
**APPROVE WITH CHANGES**. Its corrections are applied below; see §7.

> **Corrections after review (2026-10-20):**
> 1. `HEAD` renders CDN assets. The self-hosted `public/vendor/` references exist only in the
>    **working tree**, so this is a release-completeness blocker for the pending commit, not a
>    currently-broken baseline.
> 2. Applicant CV ZIPs are already covered by `.gitignore:50` (`*.zip`). The only addable files under
>    `storage/app/` are two generated HTMLPurifier `.ser` cache files. The earlier "PII leak waiting
>    for `git add .`" was wrong and has been downgraded.
> 3. File counts are taken with NUL-delimited `git ls-tree -rz`: 1,234 picture files, including 880
>    cache files.
> 4. The reference has 41 commits reachable from `HEAD` and 16 merge commits, not "16 merged PRs".
>    Only 14 distinct PR numbers appear in merge subjects (#2–#16, no #12).

> **Post-remediation state (end of 2026-10-20 session).** Phase 0 and the safe part of Option B are
> implemented and verified: a rewritten, multi-commit history on `main`, tag
> `baseline-2026-10-20`; 172 tests pass on a freshly seeded SQLite database; `deploy:verify` passes
> before tests; CI bootstraps its own database and is green on `main`; the secret-scan workflow is
> green; `.env.example` is tracked; seeder credentials are environment-driven and random locally;
> and the history was rewritten so the PII dump is replaced by a sanitized copy,
> `company59_export.sql` is removed, and hardcoded credential strings are redacted. No bcrypt hash or
> seeded password remains in reachable history. `.git` is 114.8 MiB, fully packed, with no unreachable
> commits. Published privately at `github.com/haibui204-dev/company59vn-cms`; CODEOWNERS, Dependabot,
> a PR template, and gitleaks are in place.
> **Blocked:** GitHub Free does not allow branch protection or rulesets on private repositories
> (HTTP 403). Requires GitHub Pro or a public repo; until then, PR + green CI is mandatory by
> convention. Remaining: decide the media/thumbnail/raw-media baseline (kept because the database
> references those paths and no regeneration path is proven); de-duplicate content paths. The
> concurrent RBAC patch is now committed and verified (172/893). The evidence tables below describe
> the **pre-remediation** state (`2bbcf2a`).

---

## 1. Verdict

**Not ready to publish as a version-control implementation.** The repository is a single local
snapshot: one commit, no remote, no review path, a CI workflow that cannot produce a trustworthy
result on a clean runner, and 97.4% of its tracked bytes are media. The final security remediation batch
is uncommitted, and the pending frontend self-hosting change is missing its assets from the index.

Two things make this urgent but cheap to fix:

- The only commit is **not the current state**, so `HEAD` cannot be reviewed or deployed as the app.
- There is **no remote**, so there is no force-push or collaborator-clone cost to rebuilding history.
  That advantage ends the day `git push` runs. It does not prove no copies exist elsewhere; take a
  backup first (§5).

**Maturity score (0–5)**

| Dimension | Web 59 | Reference | Notes |
|---|---:|---:|---|
| History & traceability | 1 | 4 | One commit vs 41 commits / 16 merge commits |
| Branch / PR / review | 0 | 4 | No remote, branch, template, or review record |
| CI | 1 | 3 | Workflow exists but is not a reliable gate; reference is advisory-only but runs |
| Ignore & repo hygiene | 2 | 4 | Good secret ignores; generated cache addable |
| Secrets & PII | 1 | 4 | No `.env` leaked; DB dumps with 61 hashes committed; seeded credentials |
| Binary / artifact management | 1 | 2 | 165.8 MiB repo, 97.4% media, 880 generated thumbnails |
| Onboarding & docs | 2 | 4 | Rich internal docs; no root README, no PR contract |
| **Overall** | **1.1 / 5** | **3.6 / 5** | Reference is not perfect, but it is disciplined |

---

## 2. Observed state (evidence)

| Fact | Value |
|---|---|
| Branch | `main` only |
| Remote | none (`git remote -v` empty) |
| Commits | 1 — `2bbcf2a` "Initial commit: Company 59 project with Hermes workflow docs" |
| Commit size | 2,290 files, 155,577 insertions |
| Commit time | 2026-10-20 16:52:58 +0700 |
| Working tree | 65 entries flagged modified, 16 untracked entries. Real content delta: 55 files, +609/−100. The other 10 have no content diff (`git ls-files --eol` shows `i/lf w/crlf`), consistent with EOL/stat churn |
| `.git` size | 115.7 MiB (121,329,155 bytes); 2,191 loose objects; **0 packfiles** |
| Tracked content | 165.8 MiB (173,812,145 bytes); media 161.4 MiB (**97.4% of tracked bytes**) |
| App code | roughly 4.4 MiB |
| Tags / stash | none |
| Hooks | none visible in `.git/hooks`; `core.hooksPath` unset |
| Line endings | `core.autocrlf=true`, no `.gitattributes` in the tree |

**Tracked media breakdown**

| Path | Files | Size |
|---|---:|---:|
| `company59-cms/public/pictures/` | 1,234 | 103.2 MiB |
| — of which `pictures/cache/` (generated thumbnails) | 880 | 8.2 MiB |
| `company59-cms/public/uploads/` (CMS runtime writes here) | 108 | 29.1 MiB |
| `company59-cms/storage/migration/` (import staging + raw media) | 357 | 22.2 MiB |
| `company59-cms/public/images/` | 12 | 6.9 MiB |

Duplicate analysis: **202 identical-blob groups containing 357 redundant paths across the whole
repository** (not media only). Example: `bg5.jpg` is stored five times across `pictures/`,
`uploads/hero-slides/`, and `uploads/migration_company59/`.

**Reference state**

| Fact | Value |
|---|---|
| Remote | `origin` → `github.com/haibui204-dev/company59vn-website` |
| History | 41 commits reachable from `HEAD` (42 across all refs), 16 merge commits, task-scoped branches (`haibui204-dev/site-00N-...`) |
| PR evidence | 14 distinct PR numbers in merge subjects (#2–#16; #12 absent) |
| Workflow docs | `.company59/START.md`, `TASK-CONTRACT.md`, `DEFINITION-OF-DONE.md`, `ROUTING.md` |
| PR contract | `.github/pull_request_template.md` (candidate SHA, scope, verification table, independent review, acceptance, deployment status) |
| CI | advisory `credential-free-checks.yml`: PHP lint on changed files + `git diff --check`; DB checks explicitly local-only |
| Repo size | 57.7 MiB across 41 commits; 2,254 tracked files |
| Ignores | `/config.local.php`, `cookies.txt`, `.env*`, DB export `/database/localhost.sql`, logs/cache |
| Gaps | no `.gitattributes`; `setup-php` action is unpinned; DB tests are not run in CI |

---

## 3. Findings

### P0 — fix before any push

**P0-1. The only commit is stale; the final remediation batch is uncommitted.**
`HEAD` predates the fifth remediation batch: 55 files with real diffs plus untracked
`UploadValidator.php`, `AuthorizesDestructiveActions.php`, `config/purifier.php`,
`HtmlSanitizerPurifierTest.php`, the admin change-password view, and `.github/workflows/ci.yml`.
A disk failure loses the security work, and `git checkout`/`git clean` can destroy it. The
handover claim in `docs/audit/system-audit-2026-10-20.md:7` — "working tree clean" — is false.
*Fix:* commit in thematic batches now (security, assets, CI, docs); tag the result; correct the stale
audit line.

**P0-2. CI is not a gate and cannot produce a trustworthy green on a clean runner.**
Four distinct problems in `.github/workflows/ci.yml` and `phpunit.xml`:
1. `cp .env.example .env 2>/dev/null || true` (CI:27) is a no-op: `company59-cms/.env.example`
   does not exist, and `.gitignore:8` (`.env.*`) would ignore it if created. This is a setup gap,
   not by itself fatal.
2. `phpunit.xml:21` hardcodes `DB_DATABASE=d:/Web 59/company59-cms/database/testing.sqlite`. On
   Ubuntu SQLite cannot open that path; every DB-backed test fails. The `touch database/testing.sqlite`
   step creates a different file.
3. Most tests do **not** use `RefreshDatabase`; they query the pre-populated, gitignored
   `database/testing.sqlite` (3.7 MB locally). CI has no migration/seed or fixture bootstrap, so a
   portable path alone still would not give a clean run.
4. `php artisan deploy:verify || true` (CI:34) makes the production-readiness check non-blocking.
   This does not stop CI passing; it makes the gate **falsely green**, which is worse.

*Fix:* add and whitelist `.env.example`; set `DB_DATABASE` from a CI env var pointing at a workspace
path (or use `:memory:` only after adding a schema/fixture bootstrap); add a migrate/seed or fixture
step; remove `|| true`; add `composer validate` / `composer audit`; cache `vendor/`.

**P0-3. The pending frontend self-hosting change is incomplete and would ship broken.**
`HEAD`'s layout uses CDN URLs and is fine. The **working tree** (`main.blade.php:54,56,57,154,156`)
switches to `vendor/fontawesome`, `vendor/aos`, `vendor/glightbox` with SRI hashes, while the 11 asset
files exist only as untracked `company59-cms/public/vendor/`. Committing the working-tree template
without those files gives 404 CSS/JS and SRI failures.
*Fix:* commit `public/vendor/` as pinned source (it is the deliberate output of the self-hosting step)
or add an explicit asset-build step. Verify a clean clone of the **pending** commit, not `HEAD`.
The fifth-batch "CI workflow added" claim is also uncommitted.

**P0-4. The default seeder installs a known privileged password and resets existing accounts.**
`database/seeders/UserSeeder.php` previously hardcoded a privileged development password for the
`admin` superadmin (value redacted), and the editor seeder used another known password. Both used
`updateOrCreate`, so running the seeder on an existing database **reset** those passwords.
`DatabaseSeeder.php` called it, so any routine `db:seed` or test bootstrap could silently restore
known credentials.
*Fix:* require bootstrap credentials from environment variables, refuse to run in production without
them, generate random local-only passwords otherwise, and split demo users out of `DatabaseSeeder`.

**P0-5. Production database dumps with password hashes and personal data are committed.**
`company59-cms/database/company59_production_clean.sql` (1.27 MiB) contains 59 `oc_user` rows with
bcrypt hashes — including `admin@company59.vn` and `editor@company59.vn` — plus 4,780 email matches and
contact/recruitment records with CV-path fields. `company59_export.sql` (0.22 MiB) adds 2 more bcrypt
hashes. The reference repo explicitly ignores its DB export (`.gitignore:62`), which is the correct
pattern. This is a **publication hold**, not proof of a live credential breach; provenance and password
reuse are unverified.
*Fix:* remove both dumps from the repository before publishing; ship a sanitized seeder or a private
release artifact. Rotate the real admin password if the hash is live.

**P0-6. History bakes in 165.8 MiB, including 880 generated thumbnails and 357 duplicate paths.**
97.4% of tracked bytes are media; `.git` is already 115.7 MiB after one commit. Pushing makes this
permanent for every future clone. 2,191 loose objects and zero packs also means `git gc` has never run.
*Fix (decide before push):* ignore `public/pictures/cache/`; de-duplicate redundant media; either move
bulk media to Git LFS or keep it out of history. Then `git gc --aggressive --prune=now`. Because there
is no remote, a clean re-baseline is still cheap — but preserve a verified backup first.

### P1 — fix before the first PR

**P1-1. `.env.example` is a silent casualty of `.env.*`.**
`.gitignore:8` ignores every `.env.*`, with no `!.env.example` exception. This breaks onboarding,
CI, and `composer`'s `post-root-package-install` script. Add the negation.

**P1-2. No line-ending policy.**
`core.autocrlf=true` with no `.gitattributes` produces "LF will be replaced by CRLF" warnings on
nearly every touched file, whole-file churn on Windows, and a real risk that the reference's
`git diff --check` gate fails on CR characters. Ten files are flagged modified while `git diff` is
empty — consistent with EOL/stat churn — which trains reviewers to ignore `git status`. Add:
```
* text=auto eol=lf
*.png binary
*.jpg binary
*.jpeg binary
*.webp binary
*.woff2 binary
*.zip binary
```
(Two files under a literal `"` directory — `"company59-cms/public/pictures/cache/...` — also indicate
a past shell-quoting accident and should be renamed.)

**P1-3. No branch/PR/review model.**
`main` is the only branch, there is no remote, no PR template, no SHA-based review, no release
ledger. The reference proves the lightweight version works: one short-lived branch per task, exact-SHA
review, PR body with evidence, merge to `main`, ledger entry. Adopt the same shape without importing
its project-specific docs.
*Fix:* create a private GitHub repo; protect `main`; require PR + CI; add
`.github/pull_request_template.md` with Objective / Candidate SHA / Scope / Verification / Review /
Acceptance / Deployment.

**P1-4. The working tree has no source boundary.**
`public/uploads/` is written directly by `MediaController.php:98-104`,
`ImageUploadController.php:32-45`, and `MediaController.php:156` also scans `public/images`.
108 upload files are currently versioned. Reference draws an explicit "website-only boundary" and
ignores agent/task state. Web 59 needs an equivalent decision:
- demo/seed imagery → `public/images/` or a seeder, versioned;
- runtime uploads → `public/uploads/`, ignored and backed up separately;
- migration staging (`storage/migration/`) → artifact, not source.
Also decide whether `.agents/`, `execution/*.py`, and `docs/audit/*` belong in the product repo.
Committing them is defensible, but it must be a written decision, not an accident.

**P1-5. No root onboarding or ownership files.**
No `README.md`, `LICENSE`, `CONTRIBUTING.md`, `CODEOWNERS`, `SECURITY.md`, or Dependabot config.
A new developer or agent cannot boot the app from the repo alone (missing `.env.example`, database
bootstrap, storage link, asset step). The reference has the same `setup-php` unpinned-action and
no-DB-tests gaps, so treat this as a shared improvement, not a competitive weakness.

**P1-6. Documentation drift is now a Git fact.**
`docs/audit/system-audit-2026-10-20.md:7` says the tree is clean; it is not. Claims like
"CI workflow added" refer to an untracked file. Any status claim that is not backed by a commit SHA
or command output should be treated as unverified.

### P2 — hygiene

- **P2-1.** No commit convention or template. Reference messages are task-scoped and descriptive
  (`SITE-005 escape stored webmail-link href…`, `fix(review): …`). Add a short convention and,
  optionally, commitlint in CI.
- **P2-2.** No tags/releases; a `v0.1.0` tag after the clean baseline would make deploys referable.
- **P2-3.** No secret scanning. `.env` is correctly ignored, and no live secrets were found in tracked
  text, but a gitleaks/trufflehog CI job is cheap insurance given the DB-dump history.
- **P2-4.** No `CODEOWNERS` for `app/`, `routes/`, `database/`, `.github/`.
- **P2-5.** `composer.json` sets `audit.block=false`. Enable blocking on high/critical in CI.
- **P2-6.** Generated `storage/app/purifier` `.ser` cache is addable (two files today); ignore it.
  `storage/app/backups/` and `*.zip` are correctly ignored. Add a directory-level rule so future
  non-ZIP CV archives cannot slip in.
- **P2-7.** No `.gitmessage`/hooks. The reference disables hooks too (`no-hooks`), so this is parity,
  not a regression.

---

## 4. What to copy from the reference — and what not to

| Keep | Why | Do not copy |
|---|---|---|
| Remote + `main` as accepted record | Single source of truth, off-machine backup | Its 62 MiB media baseline |
| Branch per task, short-lived | Isolates work without worktree sprawl | Task-specific `.company59` docs verbatim |
| PR template with exact candidate SHA | Reviewable, auditable acceptance | Commit history that admits cache files |
| Advisory CI that states what is NOT run | Honest evidence, no false green | DB checks in CI with no credentials |
| Explicit secret/DB-export ignores | Prevents the P0-5 class of leak | Ignoring `AGENTS.md`/task docs if they are product docs here |
| Release ledger (local) | Maps accepted SHA → later manual deploy | — |

---

## 5. Remediation plan

### Phase 0 — today, local (no push)
0. **Back up first:** copy the whole working tree and `.git` to an access-restricted location. A tag
   is not an independent backup.
1. Fix `.gitignore`: whitelist `.env.example`; ignore `storage/app/purifier/`, `public/pictures/cache/`,
   `public/uploads/`; decide on `*.sql` dumps; keep `*.zip` and `storage/app/backups/`.
2. Add `.gitattributes` (LF policy + binary rules).
3. Add `company59-cms/.env.example` from `.env.production` with placeholder secrets.
4. Fix CI: portable test DB path + migrate/seed or fixtures; remove `|| true`; add
   cache/validate/audit steps. Fix `phpunit.xml` without hardcoding a machine path.
5. Commit in four batches using **explicit paths**, never `git add .`:
   (a) security code + tests, (b) self-hosted assets + templates, (c) CI/docs, (d) ignore/attributes.
   Tag `baseline-2026-10-20`.
6. Run `git gc --aggressive --prune=now` only after the tree is clean and verified.
7. Correct the stale "working tree clean" line in the audit doc.

### Phase 1 — before the first push (one-way door)
Decide the media/history strategy **now**:
- **Option A — fast:** keep the current single baseline, accept ~116 MiB, push private. Dumps and
  media remain in the ancestor commit, so they are still part of history.
- **Option B — recommended:** build a sanitized baseline separately, without generated thumbnails,
  duplicate paths, DB dumps, and migration raw media; keep genuine content media (optionally Git LFS).
  Do not delete `.git` from the only working copy. Preserve a verified backup, and prove a restore /
  regeneration / deployment path before removing media from history.

Either way, rotate the admin password exposed in the dump if it is live, and remove the dumps from the
tree. "No remote" lowers coordination risk; it does not guarantee no copies or prior disclosure.

### Phase 2 — first remote
Create a private GitHub repo; push `main`; protect `main` (PR required, CI required, no force-push);
add PR template, CODEOWNERS, Dependabot, secret scanning; verify a clean clone boots
(`composer install`, `.env`, `key:generate`, `storage:link`, `artisan test`).

### Phase 3 — steady state
Branch per task (`task/<id>-slug`), commit small with task IDs, open PR with SHA + evidence,
review the exact SHA, merge, append to a release ledger. Run
`php artisan test --compact` before every completion claim.

---

## 6. Definition of done for this audit

- [ ] Working tree clean; `HEAD` contains the security remediation.
- [ ] `.env.example` present, tracked, and secret-free.
- [ ] `php artisan test` green on a clean clone in CI, with an explicit database bootstrap.
- [ ] No runtime uploads, backups, purifier cache, or generated thumbnails tracked or addable.
- [ ] `public/vendor` assets tracked or reproducibly built; clean-clone frontend verified.
- [ ] No production DB dump or password hash in history; seeded admin credentials come from env.
- [ ] `main` protected; PR template and CI required.
- [ ] Repo size and clone time documented after the baseline decision.

---

## 7. Independent review outcome

Verbatim review: `docs/audit/git-implementation-audit-review-2026-10-20.md`.

**Reviewer:** Hermes profile `c59-review` (model `cx/gpt-6.1-sol-medium`)
**Session:** `20261020_212945_34f266`
**Verdict:** **APPROVE WITH CHANGES**
**Constraint:** read-only; no files staged, committed, or pushed.

Confirmed independently: commit count and commit size; 65 flagged / 55 real-diff / 16 untracked;
no remote/tags/stash; `.git` 121,329,155 bytes with 2,191 loose objects and zero packs; 173,812,145
tracked bytes with 161.4 MiB media (97.4%); 108 uploads / 357 migration / 12 images; 202 duplicate
groups / 357 redundant paths; 59 bcrypt hashes in the clean dump; missing and ignored `.env.example`;
absolute SQLite path; `|| true` in CI; untracked `public/vendor` referenced by the working tree;
unignored purifier cache; `core.autocrlf` without `.gitattributes`.

Corrections applied:
1. HEAD vs working-tree asset claim (P0-3).
2. CV ZIP ignore claim (P2-6; was P0-4).
3. Picture counts 1,234 / 880.
4. Reference history 41 commits / 16 merge commits / 14 PR numbers.
5. CI wording separated into setup gaps, execution failures, missing fixtures, and false-green gate.
6. Portable-DB fix corrected (no PHP expression in XML).
7. MiB units and "97.4% of tracked bytes" used consistently.

Added from review:
- **P0-4** hardcoded seeded credentials and `updateOrCreate` password reset.
- **P0-5** expanded to `company59_export.sql` and contact/recruitment PII.
- **P0-2** note that CI lacks a schema/fixture bootstrap; tests depend on a local pre-seeded DB.
- **P1-5** fairness note that the reference shares the unpinned-action and no-DB-tests gaps.
- **Phase 0/1** backup-first, explicit-path staging, and restore-before-rewrite safeguards.

Residual uncertainty: no application, CI, or browser execution was performed under the read-only
constraint. Live-account exposure, hosted branch protection, complete secret coverage, and media
regeneration remain unverified. P0-5 is a publication hold, not a confirmed breach.
