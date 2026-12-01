---
type: epic
title: "Unlimited Child Sub-Accounts, Dynamic Age & Soft Deactivation Snapshot"
parent: "initiative-madarik-parent-portal"
covers: ["R3"]
after: ["epic-01-monorepo-auth-rbac", "epic-02-subscriptions-payments"]
refined: true
risk: medium
---

# Epic 3: Unlimited Child Sub-Accounts, Dynamic Age & Soft Deactivation Snapshot

## Description
Implements unlimited child sub-account creation (`P-27` / `UC-12`), editing (`P-28` / `UC-13`), activation/deactivation (`P-26` / `UC-14`), and instant child switching (`P-18` / `UC-15`, Topbar switcher), with dynamic DOB age/group computation (`AD-4`, `BR-CHILD-06`) and soft-deactivation state snapshot (`AD-5`).

## Requirements
- **R3.1:** `children` migration (`UNIQUE(account_id, name)`), `POST /api/v1/children`, `PATCH /api/v1/children/{child}` (`P-27`, `P-28`), dynamic age (`5–15`) & group (`5-9`, `10-12`, `13-15`), package-mismatch warning.
- **R3.2:** `GET /api/v1/children`, `PATCH /api/v1/children/{child}/status` (`UC-14`), `POST /api/v1/children/{child}/switch` (`UC-15`, `last_active_child_id`), `P-18` skip if 1 child, Topbar Child Switcher.

## Done when
- Parents create/edit/toggle/switch unlimited children; dynamic age progression works; cross-parent `ChildPolicy` isolation passes Pest & Playwright tests.
