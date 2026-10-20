# Directive: Build Production Deployment Package

## Goal
Build a clean, production-ready `.zip` package of `company59-cms` for cPanel deployment without leaking credentials or temporary test files.

## Execution Tool
Run `python execution/build_cpanel_package.py`

## Rules & Exclusions
- Exclude: `.env`, `.env.production`, `*.sql`, `.git`, `.gemini`, `node_modules`, `storage/logs`, `tests`, `.tmp`, `company59_cpanel_deploy.zip`
- Deliverable output is saved to `.tmp/company59_cpanel_deploy.zip`.
