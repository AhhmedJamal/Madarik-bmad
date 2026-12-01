---
title: "Madarik Al-Qira'a (مدارك القراءة) — Sprint Plan"
initiative: "initiative-madarik-parent-portal"
updated: "2026-12-01"
total_epics: 7
total_stories: 16
done_stories: 13
todo_stories: 3
---

# Sprint Plan — Madarik Al-Qira'a (Parent Portal B2C)

Organized by technical dependency order from `tickets.toml` across Epics 1–7.

## Sprint 1 — Foundation, Auth & RBAC (`Epic 1`)
Goal: Stand up the Laravel 13 + Next.js RTL monorepo, Docker Compose, registration/OTP with `+972` geofencing, unified login, and 5-role RBAC + `X-Active-Child-Id` isolation.

| Story ID | Title | Dependencies (`after`) | Epic | Status |
|---|---|---|---|---|
| `1.1` | [Scaffold Monorepo, Docker Compose, RTL Shell & Core Auth Migrations](tickets/epic-01-monorepo-auth-rbac/tickets/story-monorepo-docker-scaffold.md) | — | Epic 1 | `done` |
| `1.2` | [Registration, One-Time OTP Verification & +972 Geofencing](tickets/epic-01-monorepo-auth-rbac/tickets/story-register-otp-geofencing.md) | `1.1` | Epic 1 | `done` |
| `1.3` | [Unified Login, OTP Password Reset, Logout & 5-Role RBAC Middleware](tickets/epic-01-monorepo-auth-rbac/tickets/story-unified-login-password-reset-rbac.md) | `1.2` | Epic 1 | `done` |

---

## Sprint 2 — Subscriptions, Payments & Expiry Jobs (`Epic 2`)
Goal: Enable package browsing, idempotent/signed Moyasar & StreamPay webhooks, manual/early renewal (`P-29`, `P-30`), and daily 08:00 AM expiry reminders (`7d`/`3d`/`0d`).

| Story ID | Title | Dependencies (`after`) | Epic | Status |
|---|---|---|---|---|
| `2.1` | [Subscription Packages & Moyasar/StreamPay Checkout Initiation](tickets/epic-02-subscriptions-payments/tickets/story-packages-moyasar-checkout.md) | `1.3` | Epic 2 | `done` |
| `2.2` | [Idempotent Payment Webhooks, Manual/Early Renewal & Package History](tickets/epic-02-subscriptions-payments/tickets/story-payment-webhooks-manual-renewal.md) | `2.1` | Epic 2 | `done` |
| `2.3` | [Daily 08:00 AM Subscription Expiry Reminders (7d/3d) & Expiration Job](tickets/epic-02-subscriptions-payments/tickets/story-daily-expiry-reminders-cron.md) | `2.2` | Epic 2 | `done` |

---

## Sprint 3 — Child Sub-Accounts & Story Reading (`Epic 3` + `Epic 4`)
Goal: Deliver unlimited child management (`P-18`, `P-26`–`P-28`) with dynamic DOB age/group calculation, package-filtered story library (`P-19`, `P-20`), Contabo S3 download-only PDFs, and `reading_activities` tracking (`P-21`).

| Story ID | Title | Dependencies (`after`) | Epic | Status |
|---|---|---|---|---|
| `3.1` | [Create & Edit Child Sub-Accounts with Dynamic DOB Age/Group](tickets/epic-03-child-sub-accounts/tickets/story-create-edit-child-dynamic-age.md) | `1.3`, `2.2` | Epic 3 | `done` |
| `3.2` | [Toggle Child Status, Instant Child Switcher & Soft Snapshot](tickets/epic-03-child-sub-accounts/tickets/story-toggle-switch-child-soft-snapshot.md) | `3.1` | Epic 3 | `done` |
| `4.1` | [Leveled Story Library & Package-Driven Visibility Rules](tickets/epic-04-story-library-reading/tickets/story-leveled-story-library-visibility.md) | `1.3`, `2.2`, `3.2` | Epic 4 | `done` |
| `4.2` | [Story Details, Contabo S3 Download-Only PDFs & Reading Activity Tracking](tickets/epic-04-story-library-reading/tickets/story-reading-details-s3-pdf-tracking.md) | `4.1` | Epic 4 | `done` |

---

## Sprint 4 — Quizzes, Badges, Analytics & Account/Notifications (`Epic 5` + `Epic 6` + `Epic 7`)
Goal: Complete MCQ/T&F quizzes (`P-22`, `P-25`), automatic milestone badges (`user_badges`), parent results + streaming Excel export (`P-23`, `P-24`), account deactivation (`P-31`), and in-app notifications (`P-32`).

| Story ID | Title | Dependencies (`after`) | Epic | Status |
|---|---|---|---|---|
| `5.1` | [Comprehension Quizzes (MCQ & T&F), Attempts & Highest Score Tracking](tickets/epic-05-quizzes-badges/tickets/story-comprehension-quizzes-attempts.md) | `4.2` | Epic 5 | `done` |
| `5.2` | [Automatic Milestone Badges (user_badges) & Retroactive Award Job](tickets/epic-05-quizzes-badges/tickets/story-automatic-milestone-badges.md) | `5.1` | Epic 5 | `done` |
| `6.1` | [Child Results KPIs & All-Children Supervisory Dashboard (P-23 & P-24)](tickets/epic-06-parent-analytics-excel/tickets/story-child-all-children-results-dashboard.md) | `3.2`, `4.2`, `5.2` | Epic 6 | `done` |
| `6.2` | [Streaming Excel Report Export for Active Child (AC-11)](tickets/epic-06-parent-analytics-excel/tickets/story-streaming-excel-report-export.md) | `6.1` | Epic 6 | `todo` |
| `7.1` | [Parent Account Settings & Soft Deactivation with Child Snapshot (P-31)](tickets/epic-07-settings-notifications/tickets/story-parent-settings-soft-deactivation.md) | `1.3`, `3.2` | Epic 7 | `todo` |
| `7.2` | [In-App Notification Center, Topbar Bell & Mark-as-Read (P-32)](tickets/epic-07-settings-notifications/tickets/story-in-app-notifications-center.md) | `1.3` | Epic 7 | `todo` |
