---
id: 1
type: story
title: "Leveled Story Library & Package-Driven Visibility Rules"
parent: "epic-04-story-library-reading"
covers: ["R4.1"]
after: ["1.3", "2.2", "3.2"]
refined: true
risk: medium
---

# Story 4.1: Leveled Story Library & Package-Driven Visibility Rules

## Description
Creates `stories` and `story_blocks` migrations and implements `GET /api/v1/stories` (`UC-23`, `P-19`, `P-20`) enforcing exact visibility rules (`BR-STORY-01`..`08`, `BD-10`, `BD-28`, `BD-29`, `BD-30`, `BR-SCHOOL-NEW3`) and Level/Outcome/Indicator ordering.

## Requirements
1. **Role & Package Age-Group Filtering** (R4.1 / UC-23, BD-10, BR-STORY-01..08)
   **Given** stories in `stories` (active/inactive, free/paid, age groups)
   **When** `GET /api/v1/stories` is requested by Visitor, Free Client, Subscribed Parent, or School Student
   **Then** inactive stories are never returned (`BR-STORY-04`), Visitor/Free Client receive active free stories only, Subscribed Parent receives free + paid stories matching the **paid package's** `age_groups` (never child's actual age), and School Student receives stories matching `accounts.school_age_group`.
2. **Library Tabs & Story Cards** (R4.1 / UC-23, P-19, P-20)
   **Given** `/dashboard` (`P-19`) and `/stories` (`P-20`)
   **When** filtering by tabs (`الكل`, `حسب المستوى`, `حسب الفئة العمرية`)
   **Then** cards display Thumbnail, Title, `STORY-XXXX` badge, Free/Paid badge, and Level/Outcome/Indicator breadcrumbs.

## Technical & Verification Targets
- **DB Migrations:** `stories`, `story_blocks`
- **API:** `GET /api/v1/stories`
- **Frontend Routes:** `/dashboard` (`P-19`), `/stories` (`P-20`)
- **Tests:** Pest (`StoryVisibilityTest.php` covering all 5 roles + `BD-10` age conflict); Playwright (`e2e/stories-library.spec.ts`).
