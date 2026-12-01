---
id: 2
type: story
title: "Story Details, Contabo S3 Download-Only PDFs & Reading Activity Tracking"
parent: "epic-04-story-library-reading"
covers: ["R4.2"]
after: [1]
refined: true
risk: medium
---

# Story 4.2: Story Details, Contabo S3 Download-Only PDFs & Reading Activity Tracking

## Description
Creates `reading_activities` migration and implements `GET /api/v1/stories/{story}`, `POST /api/v1/stories/{story}/start-reading`, and `GET /api/v1/stories/{story}/pdf` (`UC-24`, `P-21`, `AD-7`, `BR-READ-01`..`03`, `BR-STORY-11`..`13`, `AC-07`).

## Requirements
1. **Explicit "بدء القراءة" Logging** (R4.2 / UC-24, BR-READ-01..03)
   **Given** an authorized user opening `/stories/[id]` (`P-21`)
   **When** `GET /api/v1/stories/{story}` loads Cover Photo, Thumbnail, and text/image blocks
   **Then** zero rows are inserted into `reading_activities`; only clicking "بدء القراءة" (`POST /api/v1/stories/{story}/start-reading`) inserts a `reading_activities` row for the active child/student.
2. **Contabo S3 Download-Only PDF & No Copy/Print Block** (R4.2 / BR-STORY-11, AC-07, AD-7)
   **Given** a story with `pdf_key`
   **When** `GET /api/v1/stories/{story}/pdf` is called
   **Then** a short-lived Contabo S3 signed URL with `Content-Disposition: attachment` is returned, with no inline PDF viewer and no JS copy/paste/print blocking on `P-21`.

## Technical & Verification Targets
- **DB Migration:** `reading_activities`
- **API:** `GET /api/v1/stories/{story}`, `POST /api/v1/stories/{story}/start-reading`, `GET /api/v1/stories/{story}/pdf`
- **Frontend Route:** `/stories/[id]` (`P-21`)
- **Tests:** Pest (`StoryReadingPdfTest.php` verifying `StoryPolicy@view`, no log on `GET`, log on `POST start-reading`, S3 signed attachment URL); Playwright (`e2e/story-reading.spec.ts`).
