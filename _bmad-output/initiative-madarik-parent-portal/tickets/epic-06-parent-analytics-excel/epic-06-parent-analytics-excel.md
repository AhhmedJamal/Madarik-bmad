---
type: epic
title: "Parent Supervisory Analytics & Streaming Excel Report Export"
parent: "initiative-madarik-parent-portal"
covers: ["R6"]
after: ["epic-03-child-sub-accounts", "epic-04-story-library-reading", "epic-05-quizzes-badges"]
refined: true
risk: low
---

# Epic 6: Parent Supervisory Analytics & Streaming Excel Report Export

## Description
Implements single-child results (`P-23` / `UC-16` / `OQ-1`), all-children summary cards (`P-24` / `UC-17`), Level/Outcome/Indicator filtering, and streaming `.xlsx` Excel report export (`AC-11`).

## Requirements
- **R6.1:** `GET /api/v1/results/child` (4 KPIs + detailed records table + filters) (`P-23`) and `GET /api/v1/results/children` (cards sorted by `last_activity_at` with drill-down) (`P-24`).
- **R6.2:** `GET /api/v1/results/child/export` streaming `.xlsx` export for active child (`AC-11`, `OQ-1`).

## Done when
- `P-23` and `P-24` match `OQ-1` and `UC-17`; `.xlsx` export streams accurate filtered rows with strict `ReportPolicy` isolation.
