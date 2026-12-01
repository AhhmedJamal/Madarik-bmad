---
id: 2
type: story
title: "Toggle Child Status, Instant Child Switcher & Soft Snapshot"
parent: "epic-03-child-sub-accounts"
covers: ["R3.2"]
after: [1]
refined: true
risk: medium
---

# Story 3.2: Toggle Child Status, Instant Child Switcher & Soft Snapshot

## Description
Implements `GET /api/v1/children` (`P-18`, `P-26`), `PATCH /api/v1/children/{child}/status` (`UC-14` with confirmation modal and `BR-ACC-NEW3` parent-deactivated guard), and `POST /api/v1/children/{child}/switch` (`UC-15`, `BR-ACC-NEW4` updating `last_active_child_id`, Topbar Child Switcher).

## Requirements
1. **Toggle Child Active/Deactivated** (R3.2 / UC-14, BR-ACC-NEW3)
   **Given** a parent on `P-26` clicking "تعطيل" or "تفعيل"
   **When** deactivation is confirmed via modal and `PATCH /api/v1/children/{child}/status` is called
   **Then** child status updates (`active`/`deactivated`), deactivated children cannot be switched to, and activating a child while the parent account is `deactivated` is blocked (`403`).
2. **Instant Child Switcher & `P-18` Routing** (R3.2 / UC-15, BR-ACC-NEW4)
   **Given** a parent with >1 active child vs. 1 active child
   **When** logging in or selecting a child from `/select-child` (`P-18`) or Topbar dropdown
   **Then** 1 active child skips `P-18` straight to `/dashboard`, and switching calls `POST /api/v1/children/{child}/switch`, updates `last_active_child_id`, and reloads dashboard/stories without re-login.

## Technical & Verification Targets
- **API:** `GET /api/v1/children`, `PATCH /api/v1/children/{child}/status`, `POST /api/v1/children/{child}/switch`
- **Frontend Routes:** `/select-child` (`P-18`), `/children` (`P-26`), Topbar Child Switcher
- **Tests:** Pest (`ChildToggleSwitchTest.php`); Playwright (`e2e/child-switch.spec.ts`).
