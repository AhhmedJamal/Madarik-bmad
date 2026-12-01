---
id: 1
type: story
title: "Comprehension Quizzes (MCQ & T&F), Attempts & Highest Score Tracking"
parent: "epic-05-quizzes-badges"
covers: ["R5.1"]
after: ["4.2"]
refined: true
risk: medium
---

# Story 5.1: Comprehension Quizzes (MCQ & T&F), Attempts & Highest Score Tracking

## Description
Creates `quizzes`, `quiz_questions`, and `quiz_attempts` migrations; implements `POST /api/v1/stories/{story}/quiz/start`, `POST /api/v1/stories/{story}/quiz/submit` (`UC-25` / `P-22`, `AC-08`), and `GET /api/v1/attempts` (`UC-26` / `P-25`, `BR-QUIZ-07`..`11`).

## Requirements
1. **Quiz Start & Submission Validation** (R5.1 / UC-25, AC-08, BR-QUIZ-07)
   **Given** a story with an active quiz
   **When** `POST /api/v1/stories/{story}/quiz/start` is called
   **Then** a `quiz_attempts` row (`status = started`) is created immediately and MCQ (4 options) + T&F questions are returned; submitting with missing answers returns `422` (`"يرجى الإجابة على جميع الأسئلة"`).
2. **Highest Score Retention & Attempt History** (R5.1 / UC-26, BR-QUIZ-08..11)
   **Given** multiple completed attempts for the same quiz
   **When** `GET /api/v1/attempts` is queried (with Level/Outcome/Indicator filters)
   **Then** `P-25` displays attempt count, last score, highest score, max score, and date for the active child or school student (`BR-QUIZ-11`).

## Technical & Verification Targets
- **DB Migrations:** `quizzes`, `quiz_questions`, `quiz_attempts`
- **API:** `POST /api/v1/stories/{story}/quiz/start`, `POST /api/v1/stories/{story}/quiz/submit`, `GET /api/v1/attempts`
- **Frontend Routes:** `/stories/[id]/quiz` (`P-22`), `/attempts` (`P-25`)
- **Tests:** Pest (`QuizAttemptTest.php`); Playwright (`e2e/quiz-attempts.spec.ts`).
