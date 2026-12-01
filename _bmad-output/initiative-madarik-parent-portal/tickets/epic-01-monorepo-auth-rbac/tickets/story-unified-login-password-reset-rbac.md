---
id: 3
type: story
title: "Unified Login, OTP Password Reset, Logout & 5-Role RBAC Middleware"
parent: "epic-01-monorepo-auth-rbac"
covers: ["R1.3"]
after: [2]
refined: true
risk: high
---

# Story 1.3: Unified Login, OTP Password Reset, Logout & 5-Role RBAC Middleware

## Description
Implements unified phone+password login (`UC-06`), OTP password reset (`UC-07`), logout (`UC-08`), auto-reactivation of `deactivated` accounts (rejecting `suspended`), 5-role RBAC middleware, and `EnsureActiveChildOwnership` (`X-Active-Child-Id`, `AD-1`).

## Requirements
1. **Unified Login & Role Routing** (R1.3 / UC-06)
   **Given** valid phone + password credentials
   **When** `POST /api/v1/auth/login` is called
   **Then** `free_client` routes to `/packages`, `parent` with 0 children to `/children/new`, `parent` with 1 child to `/dashboard`, `parent` with >1 children to `/select-child` (`P-18`), and `school_student` to `/stories`.
2. **Deactivated vs. Suspended Handling** (R1.3 / UC-06, AC-03, AD-5)
   **Given** a `deactivated` account logging in
   **When** credentials succeed
   **Then** the account (and previously `active` children) auto-reactivate; whereas a `suspended` account is rejected with `"الحساب موقوف — تواصل مع الدعم"`.
3. **OTP Password Reset & Logout** (R1.3 / UC-07, UC-08)
   **Given** a registered phone
   **When** `POST /api/v1/auth/forgot-password` and `POST /api/v1/auth/reset-password` succeed
   **Then** the password updates (`bcrypt`) and redirects to `/login`; `POST /api/v1/auth/logout` revokes the Sanctum token.
4. **5-Role RBAC & `X-Active-Child-Id` Isolation** (R1.3 / AD-1, INV-4)
   **Given** an authenticated user with `X-Active-Child-Id`
   **When** accessing another parent's child or unauthorized role route
   **Then** `EnsureActiveChildOwnership` / `RoleMiddleware` returns HTTP `403`.

## Technical & Verification Targets
- **API:** `POST /api/v1/auth/login`, `POST /api/v1/auth/forgot-password`, `POST /api/v1/auth/reset-password`, `POST /api/v1/auth/logout`
- **Frontend Routes:** `/login`, `/forgot-password`
- **Tests:** Pest (`LoginRbacTest.php` covering 5 roles, `403` cross-parent isolation, `deactivated` vs `suspended`); Playwright (`e2e/login-reset.spec.ts`).
