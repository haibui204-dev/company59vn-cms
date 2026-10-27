# AGENTS.md — Company 59 (Hermes)

Hermes Agent instructions file for this repository. For the global persona, see
`~/.hermes/SOUL.md`.

## Operating Model

This project is operated through **Hermes Agent** using the Company59 functional-first
team (see `C:/Users/roman/Documents/Company59-AI-OS`):

- **CEO / owner interface:** Hermes `default` profile.
- **Planning & acceptance:** `c59-lead`.
- **Implementation:** `c59-worker-a` / `c59-worker-b`.
- **Review:** `c59-review` via native Kanban board `c59-functional`.
- **Task contract:** `C:/Users/roman/Documents/Company59-AI-OS/planning/C59-HERMES-FUNCTIONAL-FIRST/TASK-CONTRACT.md`.

## Source of Truth

1. Explicit user requirement for the current task.
2. `HERMES_PROJECT_GUIDE.md` and `Gemini.md` (operating rules, QA gates, skill routing).
3. `docs/architecture/hermes-workflow.md` (task lifecycle, skills catalog).
4. `docs/architecture/SYSTEM_ARCHITECTURE_2026.md`, `docs/architecture/backend.md`.
5. Active repository code and automated test suites.

## Verification

- Run `C:\xampp\php\php.exe artisan test --compact` (0 regressions) before claiming done.
- Browser QA for any user-visible change.

## Model Policy

Each role uses its configured profile default. Do not change models, providers,
permissions, or gates as a side effect of a task.

## Handoff

Status vocabulary: `complete | needs_work | blocked` with `result`, `verification`,
`remaining`, `next`.

## Agent skills

### Issue tracker

Issues live in this repo's GitHub Issues (uses the `gh` CLI). See `docs/agents/issue-tracker.md`.

### Triage labels

Default five canonical labels (needs-triage, needs-info, ready-for-agent, ready-for-human, wontfix), each equal to its role name. See `docs/agents/triage-labels.md`.

### Domain docs

Single-context layout: root `GLOSSARY.md` + `docs/adr/`. See `docs/agents/domain.md`.
