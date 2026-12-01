---
id: 1
type: story
title: "Create & Edit Child Sub-Accounts with Dynamic DOB Age/Group"
parent: "epic-03-child-sub-accounts"
covers: ["R3.1"]
after: ["1.3", "2.2"]
refined: true
risk: medium
---

# Story 3.1: Create & Edit Child Sub-Accounts with Dynamic DOB Age/Group

## Description
Creates `children` migration (`UNIQUE(account_id, name)`), implements `POST /api/v1/children` (`UC-12` / `P-27`) and `PATCH /api/v1/children/{child}` (`UC-13` / `P-28`) with dynamic age (`5–15`) and age-group (`5-9`, `10-12`, `13-15`) calculation (`AD-4`, `BR-CHILD-06`), active subscription guard (`BR-CHILD-01`), and package-mismatch confirmation.

## Requirements
1. **Subscription Guard & Unlimited Child Creation** (R3.1 / UC-12, BD-11)
   **Given** an unsubscribed `free_client` vs. a subscribed `parent`
   **When** `POST /api/v1/children` is called
   **Then** `free_client` receives `403` (`"يرجى الاشتراك في باقة أولاً قبل إضافة الأطفال"`), while a subscribed `parent` can create unlimited children with unique names (max 50 chars) inside their account.
2. **Dynamic DOB Validation & Package Mismatch Warning** (R3.1 / UC-12, UC-13, AD-4)
   **Given** a `date_of_birth` in the future or yielding age `< 5` or `> 15`
   **When** creating or updating (`PATCH`) a child
   **Then** HTTP `422` returns `"تاريخ الميلاد غير صالح"` or `"العمر يجب أن يكون بين 5 و 15 سنة"`; valid DOBs compute `age` and `age_group` dynamically on read, and show the package-mismatch confirmation when the child's age group differs from the paid package.

## Technical & Verification Targets
- **DB Migration:** `children`
- **API:** `POST /api/v1/children`, `PATCH /api/v1/children/{child}`
- **Frontend Routes:** `/children/new` (`P-27`), `/children/[id]/edit` (`P-28`)
- **Tests:** Pest (`ChildCrudTest.php` covering `BR-CHILD-01`..`07`, `AD-4` birthday progression); Playwright (`e2e/children-crud.spec.ts`).
