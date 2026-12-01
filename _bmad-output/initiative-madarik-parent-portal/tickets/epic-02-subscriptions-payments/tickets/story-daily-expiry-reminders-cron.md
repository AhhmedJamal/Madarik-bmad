---
id: 3
type: story
title: "Daily 08:00 AM Subscription Expiry Reminders (7d/3d) & Expiration Job"
parent: "epic-02-subscriptions-payments"
covers: ["R2.3"]
after: [2]
refined: true
risk: medium
---

# Story 2.3: Daily 08:00 AM Subscription Expiry Reminders (7d/3d) & Expiration Job

## Description
Implements the daily 08:00 AM (`Asia/Riyadh`) Artisan command and Supervisor-managed queue jobs for `UC-54` (7-day and 3-day expiry reminders per `OQ-2`) and `UC-55` (expiring subscriptions on day 0, excluding `lifetime`, per `BR-NOTIF-NEW1`).

## Requirements
1. **7-Day & 3-Day Near-Expiry Reminders** (R2.3 / UC-54, OQ-2, BR-NOTIF-NEW1)
   **Given** an active non-lifetime subscription ending in 7 days (with `reminded_7d_at IS NULL`) or 3 days (with `reminded_3d_at IS NULL`)
   **When** the 08:00 AM scheduler runs
   **Then** a queued job creates an in-app `subscription_reminder` notification and stamps `reminded_7d_at` / `reminded_3d_at` to prevent duplicates.
2. **Day-0 Expiration & Paid Access Revocation** (R2.3 / UC-55, BR-NOTIF-NEW1)
   **Given** an active non-lifetime subscription where `ends_at <= now()`
   **When** the 08:00 AM scheduler runs
   **Then** status updates to `expired`, `expired_notified_at` is stamped, an in-app `subscription_expired` notification is created, and `lifetime` subscriptions are excluded.

## Technical & Verification Targets
- **Console & Jobs:** `DailySubscriptionExpiryCommand` (scheduled `08:00` `Asia/Riyadh`), `SendExpiryRemindersJob`
- **Tests:** Pest (`SubscriptionExpiryJobTest.php` using `Carbon::setTestNow()` for 7d, 3d, 0d, and `lifetime` exclusion).
