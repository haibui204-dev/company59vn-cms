# Independent review — Git Implementation Audit (Web 59)

**Reviewer:** Hermes profile `c59-review` (model `cx/gpt-6.1-sol-medium`)
**Session:** `20261020_212945_34f266`
**Date:** 2026-10-20
**Candidate:** `D:\Web 59`, HEAD `2bbcf2a54466dc8d85a17b21d7bc212723f83f01`, plus the current working tree
**Post-review note:** history was rewritten after this review. `2bbcf2a` is the pre-rewrite candidate;
the current baseline is `main` tagged `baseline-2026-10-20`, with a sanitized database dump.
**Constraint:** read-only; no files modified, staged, committed, or pushed

## Verdict

**APPROVE WITH CHANGES**

The audit correctly identifies publication risks, but two headline claims were wrong at review time:
HEAD does not reference the missing local frontend assets, and CV ZIP archives are already ignored.
Both were corrected in the audit before remediation is authorized.

## Confirmed claims

- One commit, 2,290 tracked files, 155,577 insertions: `git rev-list --all --count`, `ls-tree`, `show --shortstat HEAD`.
- 65 modified entries and 16 untracked paths; actual diff is 55 files, +609/−100. The other ten entries have no emitted content diff; "EOL-only" is an interpretation, not fully proved.
- No remote; `main` exists; no tags/stash.
- Approximately 115.7 MiB in `.git` (`du -sb` reports 121,329,155 bytes); 2,191 loose objects, zero packed objects.
- Tracked content 173,812,145 bytes (~165.8 MiB); media directories ~161.4 MiB (97.4%).
- Uploads 108 files / 29.1 MiB; `storage/migration` 357 / 22.2 MiB; `images` 12 / 6.9 MiB.
- 202 identical-blob groups containing 357 redundant paths, repository-wide.
- 59 `oc_user` rows with bcrypt hashes in `company59_production_clean.sql`.
- `.env.example` absent and ignored by `.gitignore:8`.
- `phpunit.xml:21` absolute Windows SQLite path; CI creates a different relative database file. CI lines 27–28 suppress environment/key failures; line 34 suppresses deploy verification.
- Eleven untracked `public/vendor` files are referenced by the working-tree layout at lines 54–57 and 154–156.
- `storage/app/temp` and `storage/app/purifier` lack directory-wide ignores. ZIP probes are ignored by `*.zip`; serialized probes are not.
- `core.autocrlf=true` and no tracked `.gitattributes`.
- Reference repository: 41 commits reachable from HEAD, 42 across all refs, stated GitHub origin; credential-free/advisory workflow.

## Corrections required

1. **HEAD vs working tree (audit P0-3).** `git show HEAD:.../main.blade.php` references external CDNs, not `public/vendor`. The incomplete working-tree self-hosting change would break only if committed without its assets. Treat as a release-completeness blocker, not proof the current baseline frontend is broken.
2. **CV ZIPs already ignored (audit P0-4).** `.gitignore:50` (`*.zip`) covers the existing temp archives; `check-ignore` proves it. Directory-wide protection remains worthwhile for other extensions. Also, `public/vendor` is one untracked status entry, not "two" missing-asset items.
3. **Picture counts.** 1,234 tracked files including 880 cache files, not 1,232/878. Verified with NUL-delimited `ls-tree -rz`. Pictures ~103.2 MiB.
4. **Reference PR count.** 16 merge commits across all refs, but only 14 distinct PR numbers in merge subjects; "16 merged PRs" is unsupported.
5. **CI wording.** CI is demonstrably misconfigured, but "three independent blockers" conflates failure modes with false-green behavior. `|| true` makes deployment verification ineffective; it does not prevent CI passing.
6. **Portable DB fix.** `database_path('testing.sqlite')` is PHP, not an executable expression in `phpunit.xml`. Specify a real portable mechanism, such as a CI env var, or `:memory:` with schema initialization.
7. **Rhetorical absolutes.** One commit is a history; `main` is a branch; unset `core.hooksPath` alone does not prove no hooks. Use observed facts.
8. **Units.** Use MiB consistently; directory totals include non-media artifacts, so "97% binary media" is stronger than the measurement.

## Missing findings added

- **P0:** `UserSeeder.php` embeds fixed privileged credentials and `updateOrCreate` resets existing account passwords; `DatabaseSeeder` invokes it.
- **P0:** `company59_export.sql` also contains bcrypt hashes. The clean dump contains contact and recruitment records, including email/phone/CV-path fields. Sanitize all dumps, not only `oc_user`.
- **P1:** Tests query existing users/categories and CI has no explicit schema/fixture initialization. Fixing the SQLite path alone does not establish clean-run success.
- **P1:** No remote does not prove no collaborators, copies, backups, or prior disclosure. It lowers coordination risk; it does not establish safe deletion or guaranteed erasure.
- **Fairness:** commit counts and PR-shaped history do not prove review quality or passing hosted CI. The reference also excludes DB tests and uses an unpinned setup action; P1-5 is not uniquely a Web 59 deficiency.

## Phase 1 recommendation

Prefer **Option B** before first publication, but not the proposed sequence verbatim. Preserve a verified, access-restricted backup of the entire repository and dirty/untracked work first; construct and validate the sanitized baseline separately. Do not delete `.git` in the only working copy.

Option A is less disruptive, but a normal cleanup commit leaves dumps/media in ancestor history. A local tag is not an independent backup.

For either option: avoid broad `git add .`, deletion of externally unstored originals, and thumbnail/media removal before a tested restore/regeneration/deployment path exists. Keeping required assets in Git temporarily is safer than an incomplete migration.

## Residual uncertainty

No application, CI, or browser execution was performed under the read-only constraint. Live-account exposure, hosted checks/protection, complete secret coverage, and media regeneration remain unverified. The DB-dump finding is justified as a publication hold, not as a confirmed credential breach.
