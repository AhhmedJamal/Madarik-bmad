---
type: initiative
title: "Madarik Al-Qira'a (مدارك القراءة) — Parent Portal (B2C)"
sources:
  - "docs/مدارك القراءة SRS امل .md"
  - "_bmad-output/prd-madarik-parent-portal/prd-madarik-parent-portal.md"
companions:
  - "_bmad-output/ux-system-madarik-parent-portal/ux-system-madarik-parent-portal.md"
  - "_bmad-output/ux-system-madarik-parent-portal/DESIGN.md"
  - "_bmad-output/ux-system-madarik-parent-portal/EXPERIENCE.md"
  - "_bmad-output/arch-spine-madarik-parent-portal/arch-spine-madarik-parent-portal.md"
  - "_bmad-output/arch-spine-madarik-parent-portal/database-schema.md"
  - "_bmad-output/arch-spine-madarik-parent-portal/api-contracts.md"
risk: medium
---

# Madarik Al-Qira'a (مدارك القراءة) — Parent Portal (B2C)

## Description

Delivers the complete Arabic RTL B2C Parent Portal (`apps/backend` Laravel 13 + `apps/frontend` Next.js App Router) derived strictly from the approved SRS v4.0, Initiative PRD, UX System, and Architecture Spine.

## Outcome

Parents register with phone + password + one-time OTP, subscribe via Moyasar/StreamPay, manage unlimited child sub-accounts, read package-matched stories, complete MCQ/T&F quizzes, earn automatic badges, track results/Excel exports, and manage account deactivation and in-app notifications with strict RBAC isolation.

## Requirements

- **R1 (E01 / AD-1, AD-2, AD-8):** Monorepo scaffold (`apps/backend` + `apps/frontend` RTL), Docker Compose, Sanctum auth (`UC-06`–`UC-08`, `AC-02`), `+972` geofencing, and 5-role RBAC + `X-Active-Child-Id` ownership middleware.
- **R2 (E03 / AD-3, AD-6):** Subscription packages (`P-29`–`P-30`), Moyasar & StreamPay idempotent/signed webhooks (`UC-18`–`UC-22`), and daily 08:00 AM expiry reminders (`UC-54` at 7d/3d, `UC-55`).
- **R3 (E02 / AD-4, AD-5):** Unlimited child sub-accounts (`P-18`, `P-26`–`P-28`), dynamic DOB age/group calculation (`5–15`), child switching (`UC-15`), and soft deactivation snapshot (`UC-14`, `BR-ACC-NEW1`–`NEW3`).
- **R4 (E04 / AD-7):** Leveled story library (`P-19`, `P-20`, `UC-23`), Contabo S3 download-only PDFs (`P-21`), and `reading_activities` logging on "بدء القراءة" (`UC-24`).
- **R5 (E05 / AD-6):** Comprehension quizzes (`P-22`, `P-25`, `UC-25`, `UC-26`) and automatic duplicate-free milestone badges (`UC-25.1`, `user_badges`).
- **R6 (E06):** Parent supervisory analytics (`P-23`, `P-24`, `UC-16`, `UC-17`) and streaming Excel export (`AC-11`).
- **R7 (E01, E07):** Parent account settings & soft deactivation (`P-31`, `UC-09`) and in-app notifications (`P-32`, `UC-53`).

## Constraints

- `INV-1`–`INV-9` from `prd-madarik-parent-portal.md` and `AD-1`–`AD-8` from `arch-spine-madarik-parent-portal.md`.
- `PATCH` only for updates; `+972` phone numbers rejected; `docs/مدارك القراءة SRS امل .md` never modified or deleted.

## Done when

- `OKR-1`: 100% of successful payment webhooks activate subscriptions atomically.
- `OKR-2`: 0 unauthorized data/story leaks across the 5-role RBAC matrix (verified by Pest & Playwright tests).
- `OKR-3`: 100% of reading activities, quiz attempts, highest scores, badges, and Excel exports match SRS rules.
