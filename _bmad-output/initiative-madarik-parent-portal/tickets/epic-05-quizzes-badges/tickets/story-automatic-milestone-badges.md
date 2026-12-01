---
id: 2
type: story
title: "Automatic Milestone Badges (user_badges) & Retroactive Award Job"
parent: "epic-05-quizzes-badges"
covers: ["R5.2"]
after: [1]
refined: true
risk: medium
---

# Story 5.2: Automatic Milestone Badges (user_badges) & Retroactive Award Job

## Description
Creates `badges` and `user_badges` (`UNIQUE(account_id, child_id, badge_id)`) migrations, implements `AwardEligibleBadgesJob` (`UC-25.1`, `BR-BADGE-03`), retroactive Artisan command (`BR-BADGE-04`), Topbar `badges_count` display (`AC-17`), and instant in-app notification.

## Requirements
1. **Duplicate-Free Automatic Badge Award** (R5.2 / UC-25.1, AC-17, BR-BADGE-03)
   **Given** a child or school student completes a quiz reaching an active badge's `required_quizzes_count`
   **When** `AwardEligibleBadgesJob` runs
   **Then** `user_badges` inserts the badge idempotently (unique constraint prevents duplicates), increments `badges_count`, and creates an in-app notification (`"مبروك! حصلت على وسام [اسم الوسام]"`).
2. **Retroactive Badge Cron/Command & Topbar Counter** (R5.2 / BR-BADGE-04, AC-17)
   **Given** an admin adds a new badge retroactively
   **When** `php artisan badges:award-retroactive` runs
   **Then** all eligible users receive the badge once without duplicates, and the Topbar avatar displays the updated `badges_count`.

## Technical & Verification Targets
- **DB Migrations:** `badges`, `user_badges`
- **Jobs & Console:** `AwardEligibleBadgesJob`, `badges:award-retroactive`
- **Frontend:** Topbar Avatar `badges_count` badge
- **Tests:** Pest (`BadgeAwardTest.php` verifying threshold, duplicate prevention, and retroactive command); Playwright (`e2e/badges-topbar.spec.ts`).
