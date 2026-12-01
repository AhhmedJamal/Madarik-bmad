---
title: "Madarik Al-Qira'a (مدارك القراءة) — Parent Portal (B2C) Initiative PRD"
template: prd
label: "Initiative PRD"
version: 1.4.0
status: final
created: "2026-12-01"
updated: "2026-12-01"
sources:
  - "docs/مدارك القراءة SRS امل .md"
---

# Madarik Al-Qira'a (مدارك القراءة) — Parent Portal (B2C) Initiative PRD

## Table of Contents

- [Problem and users](#problem-and-users)
- [OKRs](#okrs)
- [Scope and non-goals](#scope-and-non-goals)
- [Invariants](#invariants)
- [Shared nouns and seams](#shared-nouns-and-seams)
- [Journeys](#journeys)
- [Epic map](#epic-map)
- [Deferred decisions and risks](#deferred-decisions-and-risks)

## Problem and users

This PRD translates the approved Software Requirements Specification (`docs/مدارك القراءة SRS امل .md`, v4.0, July 2026, Client: أمل) into an initiative-level product contract for engineering, UX design, and QA.

Madarik Al-Qira'a (مدارك القراءة) is an Arabic reading platform enabling parents (B2C) to subscribe to age-banded reading packages, create and manage unlimited child sub-accounts, read stories, complete quizzes, earn automatic badges, and track reading and quiz performance across children.

| Role / Actor | Capabilities & Access Boundary (per SRS) |
|---|---|
| **ولي الأمر (Parent)** | Registered via phone + username + password + one-time OTP; holds a paid Moyasar subscription; creates/edits/activates/deactivates unlimited child sub-accounts; switches active child; reads free + package-matched paid stories; solves quizzes; views child/all-children results and Excel exports; renews manually; deactivates account. Cannot access other students' reports, manage schools/admin, read paid stories outside paid package, or reset other accounts' passwords. |
| **الطفل (Child)** | Sub-account under a Parent (`5-9`, `10-12`, `13-15`); independent reading activity and quiz attempt history; earns automatic badges; cannot log in if deactivated. |
| **العميل المجاني (Free Client)** | Registered user without an active paid subscription; reads active free stories only; directed to packages (`UC-18`) on login; cannot create children, renew, or view results. |
| **الزائر (Visitor)** | Unauthenticated user; browses and reads active free stories only. |
| **طالب المدرسة (School Student)** | B2B student using unified login (`UC-06`); directed to stories (`UC-49`); views stories matching the age group set on school account batch creation (`BR-SCHOOL-NEW3`); solves quizzes (`UC-25` / `UC-50`); views own attempt history and highest score (`BR-QUIZ-11`); receives badges and in-app notifications; cannot renew school subscription (`BR-SUB-NEW2`). |
| **الأدمن (Admin)** | Referenced in SRS for logout (`UC-08`), adding unlimited text/image content blocks to stories (`BR-STORY-13`), arranging school packages offline (`UC-18`), and triggering retroactive badge award Cron Jobs (`BR-BADGE-04`). |
| **النظام (System / Background Jobs)** | Executes automatic post-quiz badge awards (`UC-25.1`) and daily 08:00 AM subscription expiry checks/notifications (`UC-55`, `BR-NOTIF-NEW1`). |

## OKRs

| ID | Objective / Key Result | Current | Passable (Ship Floor) | Good (Target) | Excellent (Stretch) | Measurement & Timing | Epics |
|---|---|---|---|---|---|---|---|
| **OKR-1 — Reliable B2C Onboarding & Payment** | Registration-to-paid-subscription completion without payment webhook loss | N/A (Greenfield) | 100% of successful Moyasar webhooks activate subscription (`BR-PAY-01`) | ≥ 99.5% webhook activation within 5s | ≥ 99.9% activation with zero manual reconciliation | Payment & webhook logs at checkout | E01, E03 |
| **OKR-2 — Strict Role & Content Isolation** | Zero unauthorized access to paid stories or cross-account child/student data | N/A (Greenfield) | 0 unauthorized data/story leaks across roles | 0 leaks + 100% RBAC policy test coverage | Automated E2E + security regression gate on every PR | API/E2E RBAC suite on every build | E01, E02, E04 |
| **OKR-3 — Accurate Reading & Assessment Tracking** | Reading activities, quiz attempts, highest scores, and badges recorded per SRS rules | N/A (Greenfield) | 100% of "بدء القراءة" clicks and quiz submissions persisted accurately | Zero duplicate badge grants (`AC-17`) | Real-time dashboard & Excel export parity under load | DB audit & integration tests | E04, E05, E06 |

## Scope and non-goals

### In Scope (Now — Parent Portal B2C v4.0)
- Unified authentication: phone + password login (`UC-06`), registration with unique username + `+972` block (`AC-02`), one-time OTP for registration & password recovery (`UC-07`, `BD-04`), logout (`UC-08`), soft account deactivation & auto-reactivation (`UC-09`).
- Unlimited child sub-account management (`UC-12`..`UC-15`): DOB-based age calculation (`5-9`, `10-12`, `13-15`), unique child names per parent, toggle active/deactivated, instant child switching (`last_active_child_id`).
- Subscriptions & Moyasar payments (`UC-18`..`UC-22`): individual packages (`days`, `months`, `years`, `lifetime`, `custom`), manual renewal, early renewal warning & remaining-time cancellation, status & package history.
- Stories & reading (`UC-23`, `UC-24`): active free/paid story filtering by package age group, Thumbnail + Cover Photo, text + image blocks, explicit "بدء القراءة" activity logging, download-only PDFs.
- Quizzes & automatic badges (`UC-25`, `UC-25.1`, `UC-26`): MCQ (4 options) + T&F only, attempt tracking, highest score retention, automatic `user_badges` award + `badges_count` + notification.
- Child & all-children results (`UC-16`, `UC-17`, `AC-11`): stats by Level/Outcome/Indicator and Excel export.
- In-app notifications (`UC-53`, `UC-54`, `UC-55`): unread badge/dropdown, mark-as-read, daily 08:00 AM expiry job.
- All 15 Parent Portal screens (`P-18` through `P-32`).

### Later / Out of Scope for This Initiative (Referenced in SRS)
- Full Admin Portal CRUD screens and School B2B management portal (only their touchpoints with Parent/Student flows — `BR-STORY-13`, `BR-BADGE-04`, `BR-SCHOOL-NEW3`, `UC-49`, `UC-50` — are respected here).
- Auto-renewal or payment gateways other than Moyasar (`BD-13`, `BD-25`).
- Inline PDF viewer or copy/print blocking (`BR-STORY-11`, `AC-07`).

### Non-Goals (Never)
- Hard-deleting parent or child accounts or erasing reading/quiz history (`BD-22`, `BR-ACC-02`, `BR-ACC-03`).
- Allowing `+972` phone numbers (`AC-02`, `AC-15`).
- Displaying paid stories based on child's actual age instead of the paid package's age group (`BD-10`, `BR-STORY-08`).

## Invariants

- **INV-1 — Single Source of Truth:** `docs/مدارك القراءة SRS امل .md` governs all functional requirements, roles, permissions, and business rules; nothing is skipped, simplified, altered, or invented.
- **INV-2 — Phone & Password Auth + OTP Scope:** All users log in via phone + password (`BD-05`); OTP is used only for account creation and password recovery (`BD-04`), with expiration and progressive cooldown/rate-limiting (`AC-15`). Passwords are encrypted with `bcrypt` (`AC-15`), sessions use JWT with timeout (`AC-15`), and `+972` phone numbers are always rejected (`AC-02`, `AC-15`).
- **INV-3 — Soft Account Deactivation:** Account deletion is always `Deactivated` (`BD-22`, `BR-ACC-01`), never hard-deleted (`BR-ACC-02`), preserving all logs and reports (`BR-ACC-03`). Deactivating a parent auto-deactivates all children while saving each child's prior state (`BR-ACC-NEW1`); logging back in auto-reactivates the parent (`BR-ACC-04`) and restores only children that were active prior to deactivation (`BR-ACC-NEW2`). Suspended (`موقوف`) accounts are never auto-reactivated (`UC-06`, `AC-03`). A child cannot be activated while the parent is deactivated (`BR-ACC-NEW3`).
- **INV-4 — Data & Role Isolation:** Parents cannot access other students' reports, manage schools/admin, or reset other accounts' passwords; child data is strictly isolated per parent account (`AC-15`).
- **INV-5 — Moyasar-Only Manual Subscriptions:** Moyasar is the sole payment gateway (`BD-25`). A free client becomes a subscriber only after payment webhook confirmation (`BR-PAY-01`). Renewal is manual only (`BD-13`); renewing while active cancels remaining duration and starts the new package immediately (`BD-14`, `BR-RENEW-03`, `BR-RENEW-04`). Renewal button is hidden for lifetime and school-student subscriptions (`BR-SUB-NEW`, `BR-SUB-NEW2`).
- **INV-6 — Package-Driven Story Visibility:** Inactive stories never appear to any user (`BR-STORY-04`). Free active stories appear to visitors, free clients, and subscribers (`BD-28`, `BR-STORY-01`). Paid active stories appear only to subscribers (`BD-29`, `BR-STORY-02`) and strictly match the **paid package's** age group (`BR-STORY-06`, `BR-STORY-07`, `BR-STORY-08`), regardless of child's actual age (`BD-10`). School students see stories by their school batch age group (`BR-SCHOOL-NEW3`).
- **INV-7 — Reading & PDF Rules:** Reading activity is recorded in `reading_activities` only when clicking "بدء القراءة" (`BR-READ-01`, `BR-READ-02`). Stories contain text + image blocks only (`BR-STORY-12`) plus Thumbnail & Cover Photo (`BR-STORY-NEW4`). PDFs are download-only with no inline viewer (`BR-STORY-11`, `AC-07`) and no copy/paste/print blocking (`AC-07`).
- **INV-8 — Quiz & Badge Integrity:** Quizzes support only MCQ (4 options) and T&F (`UC-25`, `AC-08`), record every attempt on quiz start (`BR-QUIZ-07`), and retain highest score (`BR-QUIZ-09`). Badges are awarded automatically post-quiz (`BR-BADGE-03`) without duplicates (`AC-17`).
- **INV-9 — In-App Notifications & Schedule:** Notifications are in-app only, stored in DB (`UC-53`). Automated subscription notifications run daily at 08:00 AM via Cron Job (`UC-55`, `BR-NOTIF-NEW1`), excluding lifetime subscriptions.

## Shared nouns and seams

| Noun | Definition & Major States | System of Record |
|---|---|---|
| **Account (`accounts`)** | Primary user record (Parent, Free Client, School Student, Admin); holds `last_active_child_id` (`BR-ACC-NEW4`), `badges_count`. States: `Active`, `Deactivated`, `Suspended (موقوف)`. | Backend DB (MySQL) |
| **Child (`children`)** | Sub-account under a Parent; name (unique per parent, max 50 chars), DOB, gender, auto-calculated age (`5-15`) & age group (`5-9`, `10-12`, `13-15`), saved pre-deactivation state. States: `Active`, `Deactivated`. | Backend DB (MySQL) |
| **Package & Subscription** | Age-banded plan (`days`, `months`, `years`, `lifetime`, `custom`). States: `Pending Payment`, `Active`, `Expired (منتهي)`, `Cancelled due to renewal`, `Lifetime`. | Backend DB (MySQL) |
| **Story (`stories`)** | `STORY-XXXX`, Title, Thumbnail, Cover Photo, Level/Outcome/Indicator hierarchy, Free/Paid flag, Age Group, unlimited text/image blocks, optional PDF. States: `Active`, `Inactive`. | Backend DB + S3 |
| **Reading Activity (`reading_activities`)** | Timestamped log per Child/School Student created on "بدء القراءة". | Backend DB (MySQL) |
| **Quiz & Attempt** | Story-linked assessment (MCQ 4-opt, T&F); tracks attempt count, last score, highest score, max score, timestamp. | Backend DB (MySQL) |
| **Badge (`user_badges`)** | Achievement unlocked at configured completed-quiz threshold; awarded once per user. | Backend DB (MySQL) |
| **Notification** | In-app DB record with title, message, timestamp, read/unread state. | Backend DB (MySQL) |

### External Seams
- **Moyasar Payment Gateway:** Checkout redirect + Webhook callback (`UC-18`, `UC-19`) owned by Moyasar; backend verifies webhook before activating subscription (`BR-PAY-01`).
- **OTP / SMS Provider:** Delivers time-limited OTP codes with progressive cooldown (`UC-07`, `AC-15`).
- **S3-Compatible Object Storage:** Stores Story Thumbnails, Cover Photos, content block images, and downloadable PDFs.

## Journeys

- **UJ-1 — Parent Onboarding & First Subscription:** Visitor/Free Client registers (`AC-02`) -> verifies phone via one-time OTP -> logs in (`UC-06`) -> lands on Packages (`UC-18`) -> pays via Moyasar -> webhook activates subscription -> creates first Child (`UC-12`) -> enters Dashboard (`P-19`).
- **UJ-2 — Returning Parent Reading & Quiz Loop:** Parent logs in (`UC-06`) -> selects Child (`P-18` if >1 child, or auto-loads single/last active child `UC-15`) -> browses Story Library (`UC-23` / `P-20`) -> opens Story Details (`P-21`) -> clicks "بدء القراءة" (`UC-24`, logs `reading_activities`) -> optionally downloads PDF -> clicks "حل الاختبار" (`UC-25` / `P-22`) -> submits MCQ/T&F -> System awards eligible badges (`UC-25.1`) & sends notification (`UC-53`).
- **UJ-3 — Progress Tracking & Manual Renewal:** Parent views Child Results (`UC-16` / `P-23`), All Children Results (`UC-17` / `P-24`), or Attempt History (`UC-26` / `P-25`) and exports Excel (`AC-11`) -> checks Subscription (`UC-21` / `P-29`) & History (`UC-22` / `P-30`) -> renews manually (`UC-19`) with early-renewal warning (`UC-20`).
- **UJ-4 — Account Deactivation & Reactivation:** Parent deactivates account (`UC-09` / `P-31`) -> parent + all children become `Deactivated` (prior child states saved) -> Parent later logs in (`UC-06`) -> parent + previously active children auto-reactivate.

## Epic map

### E01 — Unified Auth, Account Lifecycle & Security
Delivers unified phone+password login, registration, OTP password recovery, logout, and soft deactivation/reactivation for Parents, Free Clients, School Students, and Admins.
**Outcome:** Users authenticate via JWT/bcrypt with `+972` blocked, OTP rate-limited, and deactivation/reactivation preserving child states.
**OKRs:** OKR-1, OKR-2 | **Depends on:** None
`Saved for this epic:`
- `UC-06` (Unified Login + `last_active_child_id` update per `BR-ACC-NEW4`, role-based post-login routing), `UC-07` (Password Recovery via OTP, min 8 chars), `UC-08` (Logout), `UC-09` (Account Deactivation modal & `BR-ACC-01`..`07`, `BR-ACC-NEW1`..`NEW3`).
- `AC-02` (unique username, phone, password, block `+972`), `AC-03`, `AC-12`, `AC-15` (bcrypt, JWT timeout, OTP expiry/cooldown).
- Screen: `P-31` (Settings).

### E02 — Child Sub-Account Management
Delivers unlimited child sub-account creation, editing, activation/deactivation, and instant switching for subscribed Parents.
**Outcome:** Parents manage unlimited children with automatic age (`5-15`) and age-group (`5-9`, `10-12`, `13-15`) calculation and package-mismatch warnings.
**OKRs:** OKR-2 | **Depends on:** E01, E03 (requires active paid subscription per `BR-CHILD-01`)
`Saved for this epic:`
- `UC-12` (Create Child: name max 50 unique per parent, non-future DOB, gender radio, auto age & age group, package mismatch warning), `UC-13` (Edit Child), `UC-14` (Deactivate/Activate Child with confirmation modal), `UC-15` (Switch Child via Topbar dropdown, skip screen if 1 child).
- `AC-04`, `BD-11`, `BR-CHILD-01`..`08`.
- Screens: `P-18` (Child Selection), `P-26` (Child Management), `P-27` (Add Child), `P-28` (Edit Child).

### E03 — Subscriptions & Moyasar Payments
Delivers package browsing (individual vs. school info tab), Moyasar checkout & webhook activation, manual/early renewal with warning modal, subscription status, and package history.
**Outcome:** Payments via Moyasar atomically activate subscriptions; early renewals cancel remaining time and start immediately.
**OKRs:** OKR-1 | **Depends on:** E01
`Saved for this epic:`
- `UC-18` (Select Package & Pay via Moyasar; school packages tab informational only; purchase allowed before adding children `BR-PAY-NEW`), `UC-19` (Manual Renewal; age-group change warning; `BR-RENEW-01`..`05`), `UC-20` (Early Renewal Warning Modal), `UC-21` (Subscription Status; hide Renew for lifetime & school students `BR-SUB-NEW`, `BR-SUB-NEW2`), `UC-22` (Package History table & status filter).
- `AC-05`, `BD-09`, `BD-12`, `BD-13`, `BD-14`, `BD-25`.
- Screens: `P-29` (Subscription), `P-30` (Package History).

### E04 — Story Library & Reading Experience
Delivers role- and package-filtered story browsing (`P-19`, `P-20`) and story reading (`P-21`) with explicit activity logging and PDF download.
**Outcome:** Visitors, free clients, subscribers, and school students see only authorized active stories; clicking "بدء القراءة" logs `reading_activities`.
**OKRs:** OKR-2, OKR-3 | **Depends on:** E01, E03
`Saved for this epic:`
- `UC-23` (Browse Stories: tabs All/Level/Age Group, Thumbnail + Title + `STORY-XXXX` + Free/Paid badge + Level/Outcome/Indicator breadcrumbs; `BR-STORY-01`..`08`, `BR-SCHOOL-NEW3`), `UC-24` (Read Story: Cover Photo + Thumbnail + unlimited text/image blocks `BR-STORY-12`/`13` + "بدء القراءة" logging `BR-READ-01`..`03` + download-only PDF `BR-STORY-11` + "حل الاختبار" button).
- `AC-07`, `BD-10`, `BD-28`, `BD-29`, `BD-30`.
- Screens: `P-19` (Dashboard), `P-20` (Story Library), `P-21` (Story Details).

### E05 — Quizzes & Automatic Badge System
Delivers story quizzes (MCQ 4-option & T&F), attempt/highest-score persistence, automatic post-quiz badge awards, and attempt history.
**Outcome:** Every quiz start logs an attempt, retains highest score, and triggers duplicate-free automatic badge awards + notifications.
**OKRs:** OKR-3 | **Depends on:** E01, E04
`Saved for this epic:`
- `UC-25` (Solve Quiz: MCQ 4 options + T&F, require all answered, record attempt count, last score, highest score, max score, date, story, Level/Outcome/Indicator; `BR-QUIZ-07`..`11`), `UC-25.1` (Background automatic badge check & `user_badges` insert + `badges_count` update + notification; retroactive Cron Job `BR-BADGE-04`), `UC-26` (Attempt History table + Level/Outcome/Indicator filters).
- `AC-08`, `AC-17`, `BD-37`.
- Screens: `P-22` (Quiz), `P-25` (Attempt History).

### E06 — Child Results, Reports & Excel Export
Delivers single-child and multi-child performance dashboards, Level/Outcome/Indicator breakdowns, and Excel export.
**Outcome:** Parents view per-child and cross-child reading/quiz analytics and export accurate Excel reports.
**OKRs:** OKR-2, OKR-3 | **Depends on:** E02, E04, E05
`Saved for this epic:`
- `UC-16` / `P-23` (View Child Results): Summary KPIs (stories read, quizzes completed, average score, earned badges) + detailed records table (story title, level, score %, completion date, status) + Excel export (`AC-11`).
- `UC-17` / `P-24` (View All Children Results cards sorted by last activity: name, avatar, age/group, stories read, avg score, last activity, drill-down to `UC-16`).
- `AC-11` (reports by Level/Outcome/Indicator + Excel export).

### E07 — In-App Notifications & Subscription Expiry Jobs
Delivers Topbar notification bell, unread count badge, mark-as-read dropdown, and daily 08:00 AM subscription expiry/near-expiry jobs.
**Outcome:** Users receive and read in-app notifications; expired non-lifetime subscriptions transition to `Expired` at 08:00 AM daily, with reminders at 7 days and 3 days before expiration.
**OKRs:** OKR-1, OKR-3 | **Depends on:** E01, E03
`Saved for this epic:`
- `UC-53` (In-App Notification bell, unread count badge, dropdown list, mark-as-read), `UC-54` (Near-Expiry Notification sent 7 days before expiration and final reminder 3 days before expiration), `UC-55` (Daily 08:00 AM Cron Job updating expired subscriptions excluding lifetime and sending in-app notification per `BR-NOTIF-NEW1`).
- Screen: `P-32` (Notifications).

**Suggested First Epic:** `E01` (Unified Auth, Account Lifecycle & Security), as all other epics depend on authenticated roles, JWT sessions, and account-state invariants.

## Deferred decisions and risks

| ID | Decision / Resolution | Owner / Epic | Status |
|---|---|---|---|
| **OQ-1 — `UC-16` / `P-23` Child Results** | Display selected child's reading & quiz results with summary KPIs (stories read, quizzes completed, average score, earned badges), detailed records table (story title, level, score %, completion date, status), and Excel export (`AC-11`). | Client / E06 | **Resolved (2026-12-01)** |
| **OQ-2 — `UC-54` Expiry Reminder Timing** | Send subscription expiry reminder notifications **7 days** before expiration and a final reminder **3 days** before expiration (at 08:00 AM per `BR-NOTIF-NEW1`). | Client / E07 | **Resolved (2026-12-01)** |
| **OQ-3 — Cross-Referenced UCs (`UC-04`, `UC-05`, `UC-49`, `UC-50`)** | No sibling SRS files are being added right now; treat `AC-02` and `AC-15` as sufficient for this scope. | Client / E01 | **Resolved (2026-12-01)** |
| **OQ-4 — OKR Quantitative Thresholds** | `OKR-1`–`OKR-3` thresholds approved as proposed. | Product / E01 | **Resolved (2026-12-01)** |
