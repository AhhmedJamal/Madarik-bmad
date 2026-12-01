---
id: 2
type: story
title: "Streaming Excel Report Export for Active Child (AC-11)"
parent: "epic-06-parent-analytics-excel"
covers: ["R6.2"]
after: [1]
refined: true
risk: low
---

# Story 6.2: Streaming Excel Report Export for Active Child (AC-11)

## Description
Implements `GET /api/v1/results/child/export` (`AC-11`, `OQ-1`) streaming an `.xlsx` file of the active child's reading and quiz results filtered by Level/Outcome/Indicator, protected by `ReportPolicy`.

## Requirements
1. **Streaming Excel Export** (R6.2 / AC-11, OQ-1)
   **Given** a subscribed parent on `P-23`
   **When** clicking "تصدير Excel" (`GET /api/v1/results/child/export`)
   **Then** a valid `.xlsx` file streams with Arabic headers matching the active child's filtered records, and cross-parent export attempts return `403`.

## Technical & Verification Targets
- **API:** `GET /api/v1/results/child/export`
- **Frontend Route:** `/results` (`P-23` export action)
- **Tests:** Pest (`ExcelExportTest.php` verifying `.xlsx` MIME/content and `403` cross-parent isolation); Playwright (`e2e/excel-export.spec.ts`).
