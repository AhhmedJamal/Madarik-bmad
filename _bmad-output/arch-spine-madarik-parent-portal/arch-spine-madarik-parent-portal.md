---
title: "Madarik Al-Qira'a (مدارك القراءة) — Parent Portal Architecture Spine"
template: arch-spine
label: "Architecture Spine"
version: 1.0.0
status: final
created: "2026-12-01"
updated: "2026-12-01"
sources:
  - "docs/مدارك القراءة SRS امل .md"
  - "_bmad-output/prd-madarik-parent-portal/prd-madarik-parent-portal.md"
  - "_bmad-output/ux-system-madarik-parent-portal/ux-system-madarik-parent-portal.md"
---

# Madarik Al-Qira'a (مدارك القراءة) — Parent Portal Architecture Spine

## Table of Contents

- [Context and inherited invariants](#context-and-inherited-invariants)
- [Coupling radar](#coupling-radar)
- [Design paradigm and boundaries](#design-paradigm-and-boundaries)
- [Invariants and decisions](#invariants-and-decisions)
- [Consistency conventions](#consistency-conventions)
- [Stack](#stack)
- [Structural seed and operations](#structural-seed-and-operations)
- [Contract index](#contract-index)
- [Capability map](#capability-map)
- [Explicitly deferred decisions](#explicitly-deferred-decisions)

## Context and inherited invariants

Derived strictly from [prd-madarik-parent-portal.md](../prd-madarik-parent-portal/prd-madarik-parent-portal.md), [ux-system-madarik-parent-portal.md](../ux-system-madarik-parent-portal/ux-system-madarik-parent-portal.md), and [مدارك القراءة SRS امل .md](../../docs/مدارك%20القراءة%20SRS%20امل%20.md).

- **OKRs:** `OKR-1` (100% Moyasar webhook activation `Passable`, ≥99.5% <5s `Good`), `OKR-2` (0 unauthorized data/story leaks `Passable`, 100% RBAC test coverage `Good`), `OKR-3` (100% reading/quiz persistence `Passable`, 0 duplicate badge grants `Good`).
- **Inherited PRD Invariants:** `INV-1` (SRS single source of truth), `INV-2` (phone+pw auth, 1-time OTP, `+972` block, `bcrypt`), `INV-3` (soft deactivation preserving child states), `INV-4` (strict role & parent-child isolation), `INV-5` (Moyasar-only manual renewal, early renewal cancels remaining), `INV-6` (package-driven story visibility), `INV-7` (log on "بدء القراءة" only, download-only PDF), `INV-8` (MCQ/T&F only, attempt + highest score, duplicate-free auto-badges), `INV-9` (in-app notifications + daily 08:00 AM Cron).

## Coupling radar

Swept all `Saved for this epic` notes (`E01`–`E07`) in the PRD:
- **Unified Auth & Active Child Context (`E01` + `E02` + `E04`–`E06`):** Laravel Sanctum token identifies the authenticated `Account`, while an `X-Active-Child-Id` header (validated by middleware against `children.account_id` and `status = active`) scopes `E04`–`E06` queries and updates `accounts.last_active_child_id`.
- **Payment Webhook -> Subscription Activation (`E03` + `E04` + `E02`):** Payment gateway webhooks atomically transition `subscriptions` inside a DB transaction with idempotency keys, unlocking `E02` (child creation) and `E04` (paid stories).
- **Quiz Submission -> Badge Queue & Notifications (`E05` + `E07`):** Quiz completion dispatches a queued job (`AwardEligibleBadgesJob`) that inserts `user_badges` (unique constraint `(account_id, child_id, badge_id)`), increments `badges_count`, and writes an in-app notification.
- **S3 Media Presigned URLs (`E04`):** Story Thumbnails, Cover Photos, block images, and downloadable PDFs live on Contabo S3 (`Content-Disposition: attachment` for PDFs per `BR-STORY-11`).

## Design paradigm and boundaries

Modular Monolith REST API (`apps/backend`, Laravel 13) + SSR/CSR Web Client (`apps/frontend`, Next.js App Router, `dir="rtl"`).

```mermaid
flowchart LR
  FE["apps/frontend (Next.js App Router · RTL)"] -->|HTTPS REST + Sanctum Bearer| API["apps/backend (Laravel 13 API)"]
  API --> DB[("MySQL 8")]
  API --> REDIS[("Redis (Cache / Rate Limit / Queue)")]
  REDIS --> QUEUE["Laravel Queue Workers (Supervisor)"]
  QUEUE --> DB
  API --> S3["Contabo S3 (Media & PDFs)"]
  PAY["Moyasar / StreamPay"] -->|Signed Webhook| API
  SMS["OTP / SMS Provider"] <-- API
```

## Invariants and decisions

### AD-1 — Laravel Sanctum + Scoped Active-Child Header `[ADOPTED]`
- **Binds:** `all` (`E01`–`E07`)
- **Prevents:** Separate login tokens per child or unverified child IDs in request bodies.
- **Rule:** Authenticate primary accounts (`Parent`, `Free Client`, `School Student`, `Admin`) via Laravel Sanctum personal access tokens (with configurable expiration matching `AC-15`). Parents pass `X-Active-Child-Id` (or use `accounts.last_active_child_id`), verified by `EnsureActiveChildOwnership` middleware (`child.account_id === auth.id` and `child.status === 'active'`).
- **Why:** Enables instant child switching (`UC-15`) without re-login while guaranteeing strict tenant/parent isolation (`INV-4`).

### AD-2 — Strict `PATCH`-Only Updates & Uniform JSON Envelope `[ADOPTED]`
- **Binds:** `all`
- **Prevents:** Mixed `PUT`/`PATCH` semantics and inconsistent frontend error parsing.
- **Rule:** All resource updates use `PATCH` (never `PUT`). Every response uses `{ success, data, message, meta? }`; validation failures return HTTP `422` with `{ success: false, message, errors: { field: [...] } }`.

### AD-3 — Idempotent, Signature-Verified Payment Gateway Seam `[ADOPTED]`
- **Binds:** `E03`
- **Prevents:** Double-activation on webhook retries or spoofed payment callbacks.
- **Rule:** Abstract checkout/webhook behind `PaymentGatewayInterface` (`MoyasarGateway` primary per `BD-25`, `StreamPayGateway` supported). Webhooks require HMAC/signature verification and a unique `(gateway, gateway_transaction_id)` idempotency record before activating subscriptions inside a DB transaction.

### AD-4 — Dynamic Age & Age-Group Computation (`BR-CHILD-06`)
- **Binds:** `E02`, `E04`
- **Prevents:** Stale cached `age_group` values when a child's birthday passes.
- **Rule:** Persist `date_of_birth` on `children` and compute `age` and `age_group` (`5-9`, `10-12`, `13-15`) dynamically on read/DTO serialization; paid story filtering always queries the active subscription's `package.age_groups` (`BD-10`, `BR-STORY-08`).

### AD-5 — Soft Deactivation with Prior-State Snapshot (`UC-09`, `BR-ACC-NEW1`..`NEW3`)
- **Binds:** `E01`, `E02`
- **Prevents:** Losing which children were intentionally deactivated before parent deactivation.
- **Rule:** Store `pre_parent_deactivation_status` on `children` when a parent deactivates (`UC-09`). On parent auto-reactivation (`UC-06`), restore only children whose snapshot was `active`. Never hard-delete `accounts` or `children`.

### AD-6 — Queued Side Effects & Daily 08:00 AM Scheduler (`UC-25.1`, `UC-54`, `UC-55`)
- **Binds:** `E05`, `E06`, `E07`
- **Prevents:** Slow quiz submissions or missed expiry reminders.
- **Rule:** Dispatch `AwardEligibleBadgesJob` and `GenerateChildReportExportJob` to Redis queues managed by Supervisor; run Laravel Scheduler daily at `08:00` (`Asia/Riyadh`) for 7-day (`UC-54`), 3-day (`UC-54`), and 0-day expiry (`UC-55`) jobs excluding `lifetime` packages.

### AD-7 — Contabo S3 Media & Download-Only PDFs (`BR-STORY-11`)
- **Binds:** `E04`
- **Prevents:** Local disk media drift or inline PDF rendering.
- **Rule:** Store story Thumbnails, Cover Photos, content images, and PDFs on Contabo S3; serve PDFs via short-lived signed URLs with `ResponseContentDisposition=attachment`.

### AD-8 — Rate Limiting on Auth, OTP, and Payment Routes
- **Binds:** `E01`, `E03`
- **Prevents:** Brute-force logins, OTP flooding, and checkout abuse.
- **Rule:** Redis-backed Laravel `RateLimiter`: Login (5 attempts/min per phone+IP), OTP send/verify (progressive cooldown per `AC-15` & `UC-07`), Payment initiation (10 req/min per account).

## Consistency conventions

| Concern | Convention |
|---|---|
| **HTTP Update Verb** | `PATCH` only (never `PUT`) |
| **Phone Format** | E.164 normalized; reject any `+972` prefix in `FormRequest` & `Zod` |
| **Passwords** | `bcrypt` via Laravel `Hash::make` (`AC-15`), min 8 chars |
| **RBAC Enforcement** | Laravel `Policy` + Route Middleware (`role:*`, `EnsureActiveChildOwnership`, `EnsureActiveSubscription`) |
| **Frontend Direction** | `dir="rtl"` and `lang="ar"` at root `<html>` in `apps/frontend/src/app/layout.tsx` |
| **Validation** | Laravel `FormRequest` (`apps/backend`) + `Zod` schemas (`apps/frontend`) |
| **Database** | MySQL 8 `utf8mb4_unicode_ci`, `BIGINT UNSIGNED` PKs, timestamps in UTC |

## Stack

| Component | Technology / Version |
|---|---|
| **Backend Runtime & Framework** | PHP 8.3 / 8.4, Laravel 13 REST API, Laravel Sanctum, Laravel Queues, Laravel Reverb (optional real-time notifications) |
| **Database & Cache** | MySQL 8.x, Redis 7.x (cache, sessions, rate-limiting, queue broker) |
| **Object Storage** | Contabo S3 (S3-compatible via `league/flysystem-aws-s3-v3`) |
| **Frontend** | Next.js (App Router), React, TypeScript, Tailwind CSS, pnpm |
| **Local Infra** | Docker / Docker Compose (Nginx, PHP-FPM, MySQL, Redis, Queue Worker) |
| **Production Infra** | Ubuntu Linux VPS, Nginx reverse proxy + SSL/HTTPS, Supervisor (Queue + Reverb), isolated `.env` per app |

## Structural seed and operations

### Monorepo Folder Structure
```text
maddarik/
├── apps/
│   ├── backend/                     # Laravel 13 REST API
│   │   ├── app/
│   │   │   ├── Http/
│   │   │   │   ├── Controllers/Api/V1/
│   │   │   │   ├── Middleware/      # RoleMiddleware, EnsureActiveChildOwnership, EnsureActiveSubscription
│   │   │   │   └── Requests/        # FormRequests (including +972 phone rule)
│   │   │   ├── Models/
│   │   │   ├── Policies/            # ChildPolicy, SubscriptionPolicy, NotificationPolicy, ReportPolicy
│   │   │   ├── Services/
│   │   │   │   ├── Auth/
│   │   │   │   ├── Payment/         # PaymentGatewayInterface, MoyasarGateway, StreamPayGateway
│   │   │   │   └── Reading/
│   │   │   ├── Jobs/                # AwardEligibleBadgesJob, SendExpiryRemindersJob, ExportReportJob
│   │   │   └── Console/Commands/    # Daily 08:00 AM subscription check
│   │   ├── database/migrations/
│   │   ├── routes/api.php
│   │   └── .env.example
│   └── frontend/                    # Next.js App Router (Arabic RTL)
│       ├── src/
│       │   ├── app/                 # (auth), (portal)/select-child, dashboard, stories, results, children, subscription, settings, notifications
│       │   ├── components/          # Topbar, Sidebar, StoryCard, QuizRunner, Modals
│       │   ├── lib/                 # api-client.ts, schemas/ (Zod), auth/
│       │   └── styles/
│       └── .env.example
├── docker/
│   ├── nginx/
│   ├── php/
│   └── supervisor/
├── docker-compose.yml
├── docs/مدارك القراءة SRS امل .md     # Protected single source of truth
└── _bmad-output/
```

## Contract index

| Contract | Status | Owning Epic | Canonical Path |
|---|---|---|---|
| **Complete Database Schema (MySQL 8)** | Final | `all` (`E01`–`E07`) | [database-schema.md](database-schema.md) |
| **REST API Endpoints & RBAC Matrix** | Final | `all` (`E01`–`E07`) | [api-contracts.md](api-contracts.md) |

## Capability map

| Epic | Backend Module / Service | Governing ADs |
|---|---|---|
| **E01 — Unified Auth & Lifecycle** | `AuthController`, `OtpService`, `AccountDeactivationService` | `AD-1`, `AD-2`, `AD-5`, `AD-8` |
| **E02 — Child Sub-Accounts** | `ChildController`, `ChildPolicy`, `EnsureActiveSubscription` | `AD-1`, `AD-2`, `AD-4`, `AD-5` |
| **E03 — Subscriptions & Payments** | `PackageController`, `SubscriptionController`, `WebhookController`, `PaymentGatewayInterface` | `AD-2`, `AD-3`, `AD-8` |
| **E04 — Stories & Reading** | `StoryController`, `ReadingActivityController`, `S3MediaService` | `AD-1`, `AD-4`, `AD-7` |
| **E05 — Quizzes & Auto-Badges** | `QuizController`, `AwardEligibleBadgesJob` | `AD-1`, `AD-6` |
| **E06 — Results & Excel Export** | `ResultController`, `ExportReportJob` | `AD-1`, `AD-6` |
| **E07 — Notifications & Expiry Jobs** | `NotificationController`, `DailySubscriptionExpiryCommand` | `AD-1`, `AD-6` |

## Explicitly deferred decisions

- Exact Excel column formatting and styling for `AC-11` export (`E06` `arch-epic` / implementation).
- Whether Laravel Reverb WebSockets are enabled in v1 for live badge/notification push vs. polling Topbar unread count (`E07`, optional per user constraint).
