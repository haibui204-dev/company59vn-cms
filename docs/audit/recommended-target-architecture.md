# Recommended Target Enterprise Architecture & Modernization Roadmap

> **HISTORICAL BLUEPRINT (2026-08-18) — PARTLY IMPLEMENTED, NOT A CURRENT PLAN.**
> Phases 2–5 below are not the current execution plan; B-01..B-18 superseded this
> roadmap. Current state: [`../CURRENT-STATUS.md`](../CURRENT-STATUS.md).

**Project:** CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG  
**Document:** Target Architecture Blueprint & Migration Strategy  
**Audit Date:** August 18, 2026  
**Author:** Lead Enterprise Architect & Systems Strategist  

---

## 1. Target Architecture Vision

The target architecture transitions Company 59 from a legacy-constrained monolithic web application into a **High-Performance, Secure, Service-Oriented Enterprise Portal** with clear separation of concerns, robust security boundaries, and headless API capabilities.

```mermaid
graph TD
    subgraph Client Tier
        Browser[Desktop & Mobile Web Users]
        AdminClient[CMS Administrators & Editors]
        ThirdParty[Future Mobile App / Partner Systems]
    end

    subgraph Edge & Security Tier
        CDN[Cloudflare / cPanel CDN + WAF]
        RateLimiter[Rate Limiting & DDoS Shield]
        SSL[SSL / TLS 1.3 Termination]
    end

    subgraph Application Tier - Laravel 12.70.1 / PHP 8.2 (target 8.3)
        Router[HTTP & API Gateway]
        SecMW[Security & Audit Middleware]
        
        subgraph Modular Monolith Domain Services
            ProjDomain[Projects Domain: Service + Repository]
            NewsDomain[News & Media Domain]
            CareerDomain[Careers & Recruitment Domain]
            CompanyDomain[Company Profile & Subsidiaries Domain]
            SecurityDomain[Auth, RBAC & Audit Domain]
        end
    end

    subgraph Data & Storage Tier
        PrimaryDB[(MySQL 8.0 Primary Database)]
        RedisCache[(Redis Cache & Session Store)]
        QueueWorker[Laravel Queue Worker / Horizon]
        PublicStorage[Public Media Asset Storage]
        PrivateStorage[Encrypted Private Document Storage]
    end

    Client --> CDN
    AdminClient --> CDN
    ThirdParty --> CDN
    
    CDN --> RateLimiter --> SSL --> Router
    Router --> SecMW
    SecMW --> ProjDomain
    SecMW --> NewsDomain
    SecMW --> CareerDomain
    SecMW --> CompanyDomain
    SecMW --> SecurityDomain
    
    ProjDomain --> PrimaryDB
    NewsDomain --> PrimaryDB
    CareerDomain --> PrimaryDB
    CompanyDomain --> PrimaryDB
    SecurityDomain --> PrimaryDB
    
    ProjDomain --> RedisCache
    NewsDomain --> RedisCache
    
    CareerDomain --> PrivateStorage
    NewsDomain --> PublicStorage
    CareerDomain --> QueueWorker
```

---

## 2. Target Architectural Principles

1. **Defense-in-Depth (Bảo mật Đa tầng):** Every HTTP endpoint must enforce authentication, authorization, rate limiting, and strict input validation before executing business logic.
2. **Deterministic Data Integrity (Bảo toàn Dữ liệu):** All mutating operations must execute inside database transactions (`DB::transaction`).
3. **Dual-Channel Accessibility (SSR + REST API):** High SEO equity for public search engines through Server-Side Rendering while maintaining feature parity across REST API v1 for potential headless/mobile clients.
4. **Zero Downtime Migration (Chuyển đổi Không Gián đoạn):** Seamless legacy URL redirection with 301 rules ensuring no broken links for historical traffic.

---

## 3. Phased Implementation Roadmap

### Phase 1: Security Hardening & Defect Baseline (historical baseline)
- [x] CSRF Protection activation on all web routes.
- [x] Private disk isolation for candidate CV documents.
- [x] Rate limiting on public forms and admin login.
- [x] Security headers injection (CSP report-only from B-04b; enforcement pending).
- [x] Bilingual form validation and defensive Elvis fallbacks.
- [x] Multi-stage slug and numeric ID resolution on news and projects.
- [x] 98 automated feature and unit tests (579 assertions) at the audit date; current baseline is 542 / 4,107.

### Phase 2: Code Quality & FormRequest Normalization (RECOMMENDED NEXT)
- [ ] Extract dedicated `FormRequest` validation classes for all remaining admin modules (`InvestmentStoreRequest`, `RecruitmentStoreRequest`, `EquipmentStoreRequest`, `LeadershipStoreRequest`, etc.).
- [ ] Standardize JSON envelopes for web AJAX bulk delete endpoints to match `ApiResponse` format.
- [ ] Vendor static CDN libraries locally into `public/vendor/` with subresource integrity.

### Phase 3: Headless API Parity & OpenAPI Specification
- [ ] Register `GET /api/v1/search` endpoint in `routes/api.php`.
- [ ] Generate comprehensive OpenAPI 3.0 specification (`docs/api/openapi.yaml`).
- [ ] Implement Swagger UI documentation viewer at `/api/documentation`.

### Phase 4: Production Deployment & MySQL Migration Verification
- [ ] Perform staging dry-run against MySQL 5.7+ / 8.0 on target cPanel server.
- [ ] Verify file permissions on `storage/` and `bootstrap/cache/` (775/755).
- [ ] Run `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`.

### Phase 5: Performance & Infrastructure Scaling
- [ ] Configure Redis for session and dictionary cache storage.
- [ ] Enable database/Redis queue worker for background processing.
- [ ] Introduce dedicated `audit_logs` database table for administrative compliance reporting.

---

## 4. Prioritized Module Change Sequence

1. **`app/Http/Requests/Admin/`** — Standardize FormRequest classes across all admin modules.
2. **`app/Services/BulkActionService.php`** — Harmonize web AJAX responses with `ApiResponse` schema.
3. **`resources/views/frontend/layouts/main.blade.php`** — Vendor local CDN scripts and add SRI hashes.
4. **`routes/api.php` & `app/Http/Controllers/Api/v1/`** — Add public search API endpoint.
5. **`docs/api/`** — Publish OpenAPI 3.0 specification.
