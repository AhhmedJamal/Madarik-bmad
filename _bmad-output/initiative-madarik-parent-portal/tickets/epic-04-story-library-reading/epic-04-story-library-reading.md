---
type: epic
title: "Leveled Story Library, Contabo S3 Download-Only PDFs & Reading Tracking"
parent: "initiative-madarik-parent-portal"
covers: ["R4"]
after: ["epic-01-monorepo-auth-rbac", "epic-02-subscriptions-payments", "epic-03-child-sub-accounts"]
refined: true
risk: medium
---

# Epic 4: Leveled Story Library, Contabo S3 Download-Only PDFs & Reading Tracking

## Description
Implements role- and package-filtered story browsing (`P-19`, `P-20` / `UC-23`), story details with Cover Photo + Thumbnail + unlimited text/image blocks (`P-21` / `UC-24`), Contabo S3 download-only PDFs (`AD-7`, `BR-STORY-11`), and explicit `reading_activities` logging on "بدء القراءة" (`BR-READ-01`–`03`).

## Requirements
- **R4.1:** `stories` & `story_blocks` migrations; `GET /api/v1/stories` filtering strictly by role & paid package `age_groups` (`BD-10`, `BR-STORY-01`..`08`, `BR-SCHOOL-NEW3`); `P-19` & `P-20` tabs.
- **R4.2:** `reading_activities` migration; `GET /api/v1/stories/{story}` (no log on view), `POST /api/v1/stories/{story}/start-reading`, `GET /api/v1/stories/{story}/pdf` (S3 signed `attachment` URL, no inline viewer, no copy/print block) (`P-21`).

## Done when
- Visitors/free clients see free active stories only; subscribers see package-matched paid stories (never child's actual age); reading logs only on "بدء القراءة"; PDFs download via Contabo S3 signed URL.
