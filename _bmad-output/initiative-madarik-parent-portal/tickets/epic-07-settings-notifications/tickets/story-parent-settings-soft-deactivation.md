---
id: 1
type: story
title: "Parent Account Settings & Soft Deactivation with Child Snapshot (P-31)"
parent: "epic-07-settings-notifications"
covers: ["R7.1"]
after: ["1.3", "3.2"]
refined: true
risk: medium
---

# Story 7.1: Parent Account Settings & Soft Deactivation with Child Snapshot (P-31)

## Description
Implements `PATCH /api/v1/account/password` and `POST /api/v1/account/deactivate` (`UC-09` / `P-31`, `AC-12`, `AD-5`) with exact `BR-ACC-07` warning modal, per-child `pre_parent_deactivation_status` snapshot (`BR-ACC-NEW1`), data preservation (`BR-ACC-02`/`03`), and token revocation.

## Requirements
1. **Password Update (`PATCH`)** (R7.1 / P-31, AD-2)
   **Given** an authenticated user on `/settings`
   **When** `PATCH /api/v1/account/password` is submitted with valid `current_password` and `password` (min 8)
   **Then** the password updates (`bcrypt`) and `PUT` is rejected (`405`).
2. **Soft Account Deactivation & Child Snapshot** (R7.1 / UC-09, BR-ACC-01..07, BR-ACC-NEW1..NEW3)
   **Given** a parent confirming the `BR-ACC-07` deactivation modal on `P-31`
   **When** `POST /api/v1/account/deactivate` runs
   **Then** each child's current status is saved in `pre_parent_deactivation_status`, parent and all children become `deactivated` (zero rows deleted), Sanctum tokens are revoked, and the user is redirected to `/login`.

## Technical & Verification Targets
- **API:** `PATCH /api/v1/account/password`, `POST /api/v1/account/deactivate`
- **Frontend Route:** `/settings` (`P-31`)
- **Tests:** Pest (`AccountDeactivationTest.php` verifying `BR-ACC-NEW1`/`NEW2`/`NEW3` round-trip); Playwright (`e2e/settings-deactivate.spec.ts`).
