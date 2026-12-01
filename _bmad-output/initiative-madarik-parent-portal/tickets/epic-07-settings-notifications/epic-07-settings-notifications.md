---
type: epic
title: "Parent Account Settings & In-App Notifications"
parent: "initiative-madarik-parent-portal"
covers: ["R7"]
after: ["epic-01-monorepo-auth-rbac", "epic-03-child-sub-accounts"]
refined: true
risk: medium
---

# Epic 7: Parent Account Settings & In-App Notifications

## Description
Implements parent account settings (`P-31` / `UC-08`, `UC-09`, `PATCH /api/v1/account/password`, `POST /api/v1/account/deactivate` with soft-deactivation snapshot `AD-5`) and the in-app notification center (`P-32` / `UC-53`, Topbar Bell + unread count + mark-as-read).

## Requirements
- **R7.1:** `PATCH /api/v1/account/password` and `POST /api/v1/account/deactivate` (`UC-09`, `BR-ACC-01`..`07`, `BR-ACC-NEW1`..`NEW3`, `AD-5`) on `/settings` (`P-31`).
- **R7.2:** `notifications` migration, `GET /api/v1/notifications`, `PATCH /api/v1/notifications/{notification}/read` (`UC-53`, `P-32`, Topbar Bell).

## Done when
- Account deactivation snapshots child states, preserves all data, and restores only previously active children on re-login; notifications list, unread badge, and mark-as-read pass Pest & Playwright tests.
