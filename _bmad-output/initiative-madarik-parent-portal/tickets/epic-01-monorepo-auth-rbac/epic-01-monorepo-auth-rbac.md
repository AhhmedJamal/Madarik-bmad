---
type: epic
title: "Monorepo Scaffold, Sanctum Auth, +972 Geofencing & 5-Role RBAC"
parent: "initiative-madarik-parent-portal"
covers: ["R1"]
sources:
  - "_bmad-output/prd-madarik-parent-portal/prd-madarik-parent-portal.md"
  - "_bmad-output/arch-spine-madarik-parent-portal/arch-spine-madarik-parent-portal.md"
  - "_bmad-output/ux-system-madarik-parent-portal/EXPERIENCE.md"
refined: true
risk: medium
---

# Epic 1: Monorepo Scaffold, Sanctum Auth, +972 Geofencing & 5-Role RBAC

## Description
Scaffolds the `apps/backend` (Laravel 13) and `apps/frontend` (Next.js App Router, Tailwind CSS RTL) monorepo with Docker Compose, implements Sanctum authentication (`UC-06`, `UC-07`, `UC-08`, `AC-02`), `+972` phone blocking, progressive OTP cooldown, and 5-role RBAC + `X-Active-Child-Id` ownership middleware (`AD-1`, `AD-2`, `AD-8`).

## Requirements
- **R1.1:** Monorepo scaffold + Docker Compose (`nginx`, `php-fpm`, `mysql`, `redis`, `queue`) + `accounts` & `otp_verifications` migrations + standard JSON/422 envelope.
- **R1.2:** Registration (`AC-02`) with unique `username`, `+972` phone geofencing, `bcrypt` min-8 password, 1-time OTP verification, and Redis rate limiting.
- **R1.3:** Unified login (`UC-06`) with role routing & auto-reactivation of `deactivated` accounts, OTP password reset (`UC-07`), logout (`UC-08`), and 5-role RBAC + `EnsureActiveChildOwnership` middleware.

## Done when
- Docker Compose boots all local services cleanly; `/login`, `/register`, `/forgot-password` render in Arabic RTL; Pest & Playwright tests verify `+972` rejection, OTP cooldown, Sanctum auth, and RBAC isolation.
