# GEMINI.md

Behavioral guidelines to reduce common LLM coding mistakes for Hermes agents working on Company 59. Merge with project-specific instructions as needed.

> [!IMPORTANT]
> **Primary Project Operating Manual:**
> For the comprehensive operating rules, task diagnostic sequences, architecture standards, QA gates, migration rules, and skill routing, see [HERMES_PROJECT_GUIDE.md](file:///d:/Web%2059/HERMES_PROJECT_GUIDE.md).

---

## 1. Superpowers Operating Protocol

Hermes operates under the strict **Superpowers Protocol** (`.agents/skills/`):

- **Rule 1: Invoke Skills Before Any Action** (`using-superpowers`): If there is a 1% chance a skill applies, invoke it before asking clarifying questions, exploring code, or making edits.
- **Rule 2: Brainstorm Before Plan Mode** (`brainstorming`): Explore intent, architecture, and requirements before entering execution mode.
- **Rule 3: Test-Driven & Systematic Debugging** (`test-driven-development`, `systematic-debugging`): Write reproducer tests before patching code. Never patch blindly without finding the root cause.
- **Rule 4: Evidence Before Assertion** (`verification-before-completion`): Run all automated tests (`artisan test`) and confirm output before claiming any task is complete.
- **Rule 5: Technical Rigor in Reviews** (`requesting-code-review`, `receiving-code-review`): Rigorously verify feedback against active code instead of performative agreement.

---

## 2. Ponytail Philosophy: The "Lazy Senior Dev" Mode

We enforce the **Ponytail** (`.agents/skills/ponytail/`) minimalist mindset on all coding tasks:
> *"He says nothing. He writes one line. It works. The best code is the code you never wrote."*

### The Ladder of Laziness
Before writing any code, stop at the first rung that holds:
1. **Does this need to exist at all?** → If speculative or unneeded, skip it. (YAGNI)
2. **Already in this codebase?** → Look before you write. Reuse existing traits (`HasDualLanguageDescriptions`, `HandlesBulkActions`), services (`BulkActionService`, `DataExchangeService`), and components.
3. **Stdlib / Framework does it?** → Reach for PHP 8.2 / Laravel built-in functions first.
4. **Native platform feature covers it?** → Use `<input type="date">` over a custom picker library, CSS over JS, DB constraints over application-layer checks.
5. **Already-installed dependency solves it?** → Reuse installed composer/npm packages. Never introduce new dependencies when a few native lines suffice.
6. **Can it be one line?** → Write one line.
7. **Only then:** Write the absolute minimum code that works.

### Ponytail Rules
- **No unrequested abstractions:** No interface with one implementation, no factory for one product, no config for a value that never changes.
- **Deletion over addition:** Deleting complex redundant code is better than adding workarounds.
- **Boring over clever:** Clever code is what gets paged at 3am. Write simple, standard Laravel code.
- **Root cause, not symptom:** Patch the shared function/trait once where all callers route through, rather than patching 10 separate caller files.
- **Non-negotiable safety:** Never cut validation, CSRF, RBAC, composite key safety, error handling, security, or accessibility for the sake of brevity.

---

## 3. Think Before Coding

**Don't assume. Don't hide confusion. Surface tradeoffs.**

Before implementing:
- State your assumptions explicitly. If uncertain, ask.
- If multiple interpretations exist, present them — don't pick silently.
- If a simpler approach exists, say so. Push back when warranted.
- If something is unclear, stop. Name what's confusing. Ask.

---

## 4. Surgical Changes, Modularity & Legacy Preservation

**Touch only what you must. Clean up only your own mess.**

When editing existing code:
- **Strict 500-Line File Limit**: No file in the codebase (PHP, JS, CSS, Blade) may exceed 500 lines. Whenever a file approaches or exceeds this threshold, modularize it into single-responsibility partials (Blade), modules (CSS/JS), or domain traits (PHP).
- **Preserve legacy schema integrity:** Never alter or drop the original table structures of `oc_congtrinhxaydung` or `oc_duandautu` or legacy OpenCart relations.
- **Safe multilingual updates:** Always use composite-key safe methods (e.g. `HasDualLanguageDescriptions` trait) to prevent `WHERE id IS NULL` SQL errors.
- **Surgical scope:** Don't "improve" adjacent code, comments, or formatting unless requested.
- **Match existing style:** Follow established PSR-12 and Laravel conventions in the repository.
- **Clean orphans:** Remove imports/variables/functions that YOUR changes made unused.

---

## 5. Goal-Driven Execution & Verification

**Define success criteria. Loop until verified.**

Transform tasks into verifiable goals:
- "Add validation" → "Write FormRequest and tests for invalid inputs, then make them pass"
- "Fix the bug" → "Write a test that reproduces it, then make it pass"
- "Refactor X" → "Ensure all 542 tests in the current suite pass before and after (MySQL/CI/browser QA are additional gates)"

For multi-step tasks, state a brief plan:
```text
1. [Step] → verify: [check]
2. [Step] → verify: [check]
3. [Step] → verify: [check]
```

Always execute automated verification (`C:\xampp\php\php.exe artisan test --compact`) to ensure zero regressions across the current **542-test / 4,107-assertion** SQLite suite (PHP 8.2). MySQL, CI and browser QA remain separate gates and are **NOT RUN** until evidenced. See [`docs/CURRENT-STATUS.md`](docs/CURRENT-STATUS.md).

---

## 6. Language & Communication Rule

- **Always respond in English only**: All responses, technical summaries, walkthroughs, audit findings, and explanations MUST be delivered in English only, unless the user explicitly requests another language.

---

## 7. Mandatory Post-Feature Architecture & Docs Synchronization

**Never leave architecture documentation stale after implementing new capabilities.**

Whenever a new feature, database schema change, service, or architectural enhancement is successfully implemented and verified:
1. **Update Architecture Specs:** Immediately update [`docs/architecture/SYSTEM_ARCHITECTURE_2026.md`](file:///d:/Web%2059/docs/architecture/SYSTEM_ARCHITECTURE_2026.md) and [`docs/architecture/backend.md`](file:///d:/Web%2059/docs/architecture/backend.md) with the new feature description, database tables/columns, service contracts, and UI components.
2. **Synchronize Test Metrics:** Update the active automated test count and assertion metrics across [`Gemini.md`](file:///d:/Web%2059/Gemini.md) and [`HERMES_PROJECT_GUIDE.md`](file:///d:/Web%2059/HERMES_PROJECT_GUIDE.md).
3. **Verify File Modularity (< 500 lines):** Ensure all new and edited files strictly comply with the **< 500 lines** modularity standard.


