---
type: epic
title: "Comprehension Quizzes & Automatic Milestone Badges"
parent: "initiative-madarik-parent-portal"
covers: ["R5"]
after: ["epic-04-story-library-reading"]
refined: true
risk: medium
---

# Epic 5: Comprehension Quizzes & Automatic Milestone Badges

## Description
Implements story quizzes (`P-22` / `UC-25`) supporting MCQ (4 options) & T&F only, attempt & highest-score persistence (`P-25` / `UC-26`), and automatic duplicate-free milestone badge awards (`UC-25.1`, `AC-17`, `BD-37`) via queued jobs and retroactive Artisan command (`BR-BADGE-04`).

## Requirements
- **R5.1:** `quizzes`, `quiz_questions`, `quiz_attempts` migrations; `POST /api/v1/stories/{story}/quiz/start`, `POST /api/v1/stories/{story}/quiz/submit`, `GET /api/v1/attempts` (`P-22`, `P-25`).
- **R5.2:** `badges`, `user_badges` (`UNIQUE(account_id, child_id, badge_id)`) migrations; `AwardEligibleBadgesJob`, retroactive Artisan command (`BR-BADGE-04`), Topbar `badges_count`, instant in-app notification.

## Done when
- Quizzes require all answers, retain highest score, and trigger duplicate-free automatic badge awards + notifications verified by Pest & Playwright tests.
