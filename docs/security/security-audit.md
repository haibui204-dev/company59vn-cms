# Enterprise Security Audit Report

> **HISTORICAL AUDIT (undated; pre-B-01) — NOT CURRENT ASSURANCE.**
> The "REMEDIATED" statuses record the August 2026 remediation wave. They do not
> cover the later OpenCode audit findings, B-01..B-18 changes or external
> provider controls. Current state: [`../CURRENT-STATUS.md`](../CURRENT-STATUS.md).

## 1. Executive Summary
A comprehensive security review was conducted across the Company 59 web application covering Authentication, Authorization & RBAC, API Security, Database Integrity, File Upload Handling, Content Security, Secrets Management, and Legacy Architecture Risks.

---

## 2. Threat Vector & Vulnerability Classification Matrix

| ID | Domain | Vulnerability / Threat | Severity | Status |
|---|---|---|---|---|
| SEC-01 | Auth | Brute-force exposure on admin login (`/cpanellogin`) | High | **REMEDIATED** |
| SEC-02 | Auth | Legacy MD5/SHA1 weak password hashes in database | High | **REMEDIATED** |
| SEC-03 | Auth | Session fixation & missing session regeneration on login | Medium | **REMEDIATED** |
| SEC-04 | Authorization | Editor accounts able to modify global settings or escalate privileges | High | **REMEDIATED** |
| SEC-05 | File Upload | Unrestricted script execution risks in `/public/uploads/` | Critical | **REMEDIATED** |
| SEC-06 | File Upload | SVG upload enabling Stored XSS vectors | High | **REMEDIATED** |
| SEC-07 | File Upload | Candidate CVs accessible in public web root without authentication | Critical | **REMEDIATED** |
| SEC-08 | Content Security | Missing Security Headers (CSP, X-Frame-Options, X-Content-Type-Options) | Medium | **REMEDIATED** |
| SEC-09 | Content Security | Stored XSS risk in rich text content and unvalidated iframe inputs | High | **REMEDIATED** |
| SEC-10 | Secrets & Files | Direct access exposure to `.env`, `.git`, `composer.json`, `database.sqlite` | Critical | **REMEDIATED** |
| SEC-11 | API Security | Missing rate limiting on public form and API submission endpoints | Medium | **REMEDIATED** |
| SEC-12 | API Security | Uncontrolled error leakage / stack traces exposed in responses | Medium | **REMEDIATED** |

---

## 3. In-Depth Findings

### 3.1 Authentication & Session Security
- **Finding:** Lack of explicit brute-force rate limiting allowed attackers to launch dictionary attacks against administrative accounts.
- **Finding:** Legacy database accounts migrated from OpenCart contained outdated MD5 hashes (`md5($password)`).
- **Finding:** Sessions were not explicitly regenerated on login, creating potential session fixation attack vectors.

### 3.2 Authorization & RBAC
- **Finding:** Privilege escalation was possible because authorization policies were not enforcing role boundaries on user deletion, role elevation, and system settings modification.

### 3.3 File Uploads & Executable Prevention
- **Finding:** If an attacker bypassed extension validation, PHP scripts uploaded to `/public/uploads/` could be directly executed by Apache.
- **Finding:** Candidate CV uploads were originally saved into the public folder, exposing sensitive military and civilian applicant PII to unauthenticated web crawlers.

### 3.4 Content Security & Stored XSS
- **Finding:** Raw HTML strings and iframe tags were output without sanitization, exposing the site to potential XSS attacks via iframe hijacking or inline event handler injections.

### 3.5 Secrets & Server Hardening
- **Finding:** Apache rewrite rules in shared hosting lacked explicit deny rules for sensitive configuration and hidden files.
