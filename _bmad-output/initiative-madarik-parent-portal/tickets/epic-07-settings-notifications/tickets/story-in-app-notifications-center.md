---
id: 2
type: story
title: "In-App Notification Center, Topbar Bell & Mark-as-Read (P-32)"
parent: "epic-07-settings-notifications"
covers: ["R7.2"]
after: ["1.3"]
refined: true
risk: low
---

# Story 7.2: In-App Notification Center, Topbar Bell & Mark-as-Read (P-32)

## Description
Creates `notifications` migration and implements `GET /api/v1/notifications`, `PATCH /api/v1/notifications/{notification}/read` (`UC-53` / `P-32`), Topbar Bell unread count badge, dropdown list, and `/notifications` page.

## Requirements
1. **Notification List & Unread Count** (R7.2 / UC-53, P-32)
   **Given** an authenticated user (`Parent`, `Free Client`, `School Student`, `Admin`)
   **When** `GET /api/v1/notifications` is called
   **Then** paginated in-app notifications and `unread_count` are returned for the Topbar Bell and `/notifications`.
2. **Mark Notification as Read (`PATCH`)** (R7.2 / UC-53)
   **Given** an unread notification owned by the user
   **When** clicked (`PATCH /api/v1/notifications/{notification}/read`)
   **Then** `read_at` is stamped, `unread_count` decrements, and `NotificationPolicy@update` blocks cross-user access (`403`).

## Technical & Verification Targets
- **DB Migration:** `notifications`
- **API:** `GET /api/v1/notifications`, `PATCH /api/v1/notifications/{notification}/read`
- **Frontend Route:** `/notifications` (`P-32`) + Topbar Bell
- **Tests:** Pest (`NotificationsTest.php`); Playwright (`e2e/notifications.spec.ts`).
