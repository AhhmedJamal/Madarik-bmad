---
id: 1
type: story
title: "Child Results KPIs & All-Children Supervisory Dashboard (P-23 & P-24)"
parent: "epic-06-parent-analytics-excel"
covers: ["R6.1"]
after: ["3.2", "4.2", "5.2"]
refined: true
risk: low
---

# Story 6.1: Child Results KPIs & All-Children Supervisory Dashboard (P-23 & P-24)

## Description
Implements `GET /api/v1/results/child` (`UC-16` / `P-23` / `OQ-1`) with 4 summary KPIs and detailed records table, plus `GET /api/v1/results/children` (`UC-17` / `P-24`) sorted by `last_activity_at`.

## Requirements
1. **Child Results KPIs & Records Table** (R6.1 / UC-16, OQ-1, AC-11)
   **Given** an authenticated parent with `X-Active-Child-Id`
   **When** `GET /api/v1/results/child` is called (with optional Level/Outcome/Indicator filters)
   **Then** `P-23` renders 4 KPIs (stories read, quizzes completed, average score, earned badges) and the detailed records table (story title, level, score %, completion date, status).
2. **All-Children Summary Cards** (R6.1 / UC-17, P-24)
   **Given** a parent with multiple children on `/results/children`
   **When** `GET /api/v1/results/children` returns summary cards
   **Then** cards are sorted by `last_activity_at` descending and clicking "عرض التفاصيل" switches to that child on `P-23`.

## Technical & Verification Targets
- **API:** `GET /api/v1/results/child`, `GET /api/v1/results/children`
- **Frontend Routes:** `/results` (`P-23`), `/results/children` (`P-24`)
- **Tests:** Pest (`ParentResultsTest.php`); Playwright (`e2e/results-dashboard.spec.ts`).
