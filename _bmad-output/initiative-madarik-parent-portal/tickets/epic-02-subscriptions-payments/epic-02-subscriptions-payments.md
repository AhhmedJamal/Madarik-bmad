---
type: epic
title: "Subscription Packages, Moyasar/StreamPay Webhooks & Expiry Reminders"
parent: "initiative-madarik-parent-portal"
covers: ["R2"]
after: ["epic-01-monorepo-auth-rbac"]
refined: true
risk: high
---

# Epic 2: Subscription Packages, Moyasar/StreamPay Webhooks & Expiry Reminders

## Description
Implements package browsing (`UC-18`), Moyasar & StreamPay checkout/webhook activation with idempotency & signature verification (`AD-3`), manual & early renewal (`UC-19`, `UC-20`), subscription status (`P-29` / `UC-21`), package history (`P-30` / `UC-22`), and daily 08:00 AM expiry reminder/expiration jobs (`UC-54` at 7d/3d, `UC-55`, `OQ-2`).

## Requirements
- **R2.1:** `packages`, `subscriptions`, `payments` migrations; Individual vs. School info tabs; checkout initiation (`UC-18`).
- **R2.2:** Signed & idempotent webhooks (`moyasar` / `streampay`), manual/early renewal (`UC-19`, `UC-20`), `P-29` status (hide renew for `lifetime` & `school_student`), `P-30` history.
- **R2.3:** Daily 08:00 AM (`Asia/Riyadh`) Laravel Scheduler + Supervisor queue jobs for 7d/3d reminders (`UC-54`) and day-0 expiration (`UC-55`).

## Done when
- 100% of verified webhooks activate subscriptions atomically without duplicates; `P-29`/`P-30` render all SRS states; daily 08:00 AM job passes Pest time-travel tests.
