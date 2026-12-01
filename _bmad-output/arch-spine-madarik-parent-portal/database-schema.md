# Database Schema (MySQL 8) — Madarik Al-Qira'a Parent Portal

All tables use `ENGINE=InnoDB`, `utf8mb4_unicode_ci`, `BIGINT UNSIGNED AUTO_INCREMENT` primary keys, and UTC timestamps.

## 1. `accounts`
Primary user accounts (`parent`, `free_client`, `school_student`, `admin`).
- `id` (PK)
- `username` `VARCHAR(50)` NOT NULL **UNIQUE** (`AC-02`)
- `phone` `VARCHAR(20)` NOT NULL **UNIQUE** (E.164; `+972` rejected at validation)
- `password` `VARCHAR(255)` NOT NULL (`bcrypt`)
- `role` `ENUM('parent','free_client','school_student','admin')` NOT NULL
- `status` `ENUM('active','deactivated','suspended')` NOT NULL DEFAULT `'active'`
- `phone_verified_at` `TIMESTAMP NULL`
- `last_active_child_id` `BIGINT UNSIGNED NULL` (FK -> `children.id` ON DELETE SET NULL, `BR-ACC-NEW4`)
- `school_age_group` `ENUM('5-9','10-12','13-15') NULL` (for `school_student` per `BR-SCHOOL-NEW3`)
- `badges_count` `INT UNSIGNED NOT NULL DEFAULT 0` (`AC-17`)
- `created_at`, `updated_at`
- **Indexes:** `idx_accounts_role_status (role, status)`

## 2. `otp_verifications`
One-time OTP codes for registration and password reset (`BD-04`, `AC-15`).
- `id` (PK)
- `phone` `VARCHAR(20)` NOT NULL
- `purpose` `ENUM('register','password_reset')` NOT NULL
- `code_hash` `VARCHAR(255)` NOT NULL
- `attempts` `TINYINT UNSIGNED NOT NULL DEFAULT 0`
- `expires_at` `TIMESTAMP NOT NULL`
- `verified_at` `TIMESTAMP NULL`
- `created_at`, `updated_at`
- **Indexes:** `idx_otp_phone_purpose (phone, purpose, expires_at)`

## 3. `children`
Unlimited child sub-accounts under a Parent (`BD-11`, `UC-12`–`UC-15`).
- `id` (PK)
- `account_id` `BIGINT UNSIGNED NOT NULL` (FK -> `accounts.id` ON DELETE CASCADE)
- `name` `VARCHAR(50)` NOT NULL
- `date_of_birth` `DATE NOT NULL` (`BR-CHILD-03`; age/group computed dynamically per `BR-CHILD-06`)
- `gender` `ENUM('male','female') NOT NULL`
- `status` `ENUM('active','deactivated')` NOT NULL DEFAULT `'active'`
- `pre_parent_deactivation_status` `ENUM('active','deactivated') NULL` (`BR-ACC-NEW1`, `BR-ACC-NEW2`)
- `badges_count` `INT UNSIGNED NOT NULL DEFAULT 0`
- `last_activity_at` `TIMESTAMP NULL` (for `P-24` sorting per `UC-17`)
- `created_at`, `updated_at`
- **Constraints & Indexes:** `UNIQUE uq_child_account_name (account_id, name)` (`AC-04`), `idx_children_account_status (account_id, status)`

## 4. `packages`
Subscription plans (`BD-09`, `BD-12`).
- `id` (PK)
- `name` `VARCHAR(120)` NOT NULL
- `description` `TEXT NULL`
- `audience` `ENUM('individual','school')` NOT NULL DEFAULT `'individual'` (`UC-18`)
- `duration_type` `ENUM('days','months','years','lifetime','custom')` NOT NULL
- `duration_value` `INT UNSIGNED NULL` (`NULL` for `lifetime`)
- `age_groups` `JSON NOT NULL` (e.g. `["5-9"]`, `["10-12"]`, `["13-15"]`)
- `price` `DECIMAL(10,2) NOT NULL`
- `currency` `CHAR(3) NOT NULL DEFAULT 'SAR'`
- `is_active` `BOOLEAN NOT NULL DEFAULT TRUE`
- `created_at`, `updated_at`

## 5. `subscriptions`
Parent subscription history and active state (`UC-18`–`UC-22`).
- `id` (PK)
- `account_id` `BIGINT UNSIGNED NOT NULL` (FK -> `accounts.id`)
- `package_id` `BIGINT UNSIGNED NOT NULL` (FK -> `packages.id`)
- `status` `ENUM('pending','active','expired','cancelled_renewal','lifetime')` NOT NULL
- `starts_at` `TIMESTAMP NULL`
- `ends_at` `TIMESTAMP NULL` (`NULL` for `lifetime`)
- `cancelled_reason` `VARCHAR(255) NULL` (`"ملغاة بسبب تجديد باقة جديدة"` per `UC-22`)
- `reminded_7d_at` `TIMESTAMP NULL` (`UC-54` / `OQ-2`)
- `reminded_3d_at` `TIMESTAMP NULL` (`UC-54` / `OQ-2`)
- `expired_notified_at` `TIMESTAMP NULL` (`UC-55`)
- `created_at`, `updated_at`
- **Indexes:** `idx_sub_account_status (account_id, status)`, `idx_sub_ends_at (status, ends_at)`

## 6. `payments`
Payment gateway transactions & idempotency (`AD-3`, `UC-18`, `UC-22`).
- `id` (PK)
- `account_id` `BIGINT UNSIGNED NOT NULL` (FK -> `accounts.id`)
- `subscription_id` `BIGINT UNSIGNED NOT NULL` (FK -> `subscriptions.id`)
- `gateway` `ENUM('moyasar','streampay')` NOT NULL DEFAULT `'moyasar'`
- `gateway_transaction_id` `VARCHAR(120) NULL`
- `idempotency_key` `VARCHAR(64) NOT NULL` **UNIQUE**
- `amount` `DECIMAL(10,2) NOT NULL`
- `currency` `CHAR(3) NOT NULL DEFAULT 'SAR'`
- `status` `ENUM('pending','paid','failed','cancelled','timed_out')` NOT NULL DEFAULT `'pending'`
- `raw_payload` `JSON NULL`
- `paid_at` `TIMESTAMP NULL`
- `created_at`, `updated_at`
- **Constraints & Indexes:** `UNIQUE uq_gateway_tx (gateway, gateway_transaction_id)`

## 7. `stories` & `story_blocks`
Stories (`BD-28`–`BD-30`, `BR-STORY-01`..`13`).
- **`stories`**:
  - `id` (PK)
  - `code` `VARCHAR(20)` NOT NULL **UNIQUE** (`STORY-XXXX`)
  - `title` `VARCHAR(200)` NOT NULL
  - `thumbnail_key` `VARCHAR(255)` NOT NULL (S3 key)
  - `cover_photo_key` `VARCHAR(255)` NOT NULL (S3 key)
  - `pdf_key` `VARCHAR(255) NULL` (S3 key, download-only)
  - `access_type` `ENUM('free','paid')` NOT NULL
  - `age_group` `ENUM('5-9','10-12','13-15')` NOT NULL
  - `level_name` `VARCHAR(100)` NOT NULL
  - `outcome_name` `VARCHAR(150)` NOT NULL
  - `indicator_name` `VARCHAR(150)` NOT NULL
  - `is_active` `BOOLEAN NOT NULL DEFAULT TRUE`
  - `sort_order` `INT UNSIGNED NOT NULL DEFAULT 0`
  - `created_at`, `updated_at`
  - **Indexes:** `idx_stories_visibility (is_active, access_type, age_group)`
- **`story_blocks`** (`BR-STORY-12`, `BR-STORY-13`):
  - `id` (PK), `story_id` (FK -> `stories.id` ON DELETE CASCADE), `block_type` `ENUM('text','image')`, `content` `LONGTEXT NULL`, `media_key` `VARCHAR(255) NULL`, `sort_order` `INT UNSIGNED`

## 8. `reading_activities`
Logs created only when clicking "بدء القراءة" (`BR-READ-01`..`03`).
- `id` (PK)
- `account_id` `BIGINT UNSIGNED NOT NULL` (FK -> `accounts.id`)
- `child_id` `BIGINT UNSIGNED NULL` (FK -> `children.id`)
- `story_id` `BIGINT UNSIGNED NOT NULL` (FK -> `stories.id`)
- `started_at` `TIMESTAMP NOT NULL`
- **Indexes:** `idx_read_actor (account_id, child_id, story_id)`

## 9. `quizzes`, `quiz_questions`, `quiz_attempts`
Quizzes (`MCQ` 4 options + `T&F` only, `UC-25`, `UC-26`, `AC-08`).
- **`quizzes`**: `id` (PK), `story_id` (FK -> `stories.id`, UNIQUE), `is_active` `BOOLEAN`, `max_score` `INT UNSIGNED`
- **`quiz_questions`**: `id` (PK), `quiz_id` (FK), `question_type` `ENUM('mcq','tf')`, `question_text` `TEXT`, `options` `JSON` (4 strings for MCQ, 2 for T&F), `correct_answer` `VARCHAR(100)`, `sort_order` `INT UNSIGNED`
- **`quiz_attempts`**:
  - `id` (PK)
  - `account_id` `BIGINT UNSIGNED NOT NULL` (FK -> `accounts.id`)
  - `child_id` `BIGINT UNSIGNED NULL` (FK -> `children.id`)
  - `quiz_id` `BIGINT UNSIGNED NOT NULL` (FK -> `quizzes.id`)
  - `story_id` `BIGINT UNSIGNED NOT NULL` (FK -> `stories.id`)
  - `attempt_number` `INT UNSIGNED NOT NULL`
  - `score` `INT UNSIGNED NOT NULL`
  - `max_score` `INT UNSIGNED NOT NULL`
  - `percentage` `DECIMAL(5,2) NOT NULL`
  - `status` `ENUM('started','completed')` NOT NULL
  - `started_at` `TIMESTAMP NOT NULL`
  - `completed_at` `TIMESTAMP NULL`
  - **Indexes:** `idx_attempts_actor_quiz (account_id, child_id, quiz_id, percentage)`

## 10. `badges` & `user_badges`
Automatic badges (`UC-25.1`, `AC-17`, `BD-37`).
- **`badges`**: `id` (PK), `name` `VARCHAR(100)`, `icon_key` `VARCHAR(255)`, `required_quizzes_count` `INT UNSIGNED`, `is_active` `BOOLEAN`
- **`user_badges`**:
  - `id` (PK)
  - `account_id` `BIGINT UNSIGNED NOT NULL` (FK -> `accounts.id`)
  - `child_id` `BIGINT UNSIGNED NULL` (FK -> `children.id`)
  - `badge_id` `BIGINT UNSIGNED NOT NULL` (FK -> `badges.id`)
  - `awarded_at` `TIMESTAMP NOT NULL`
  - **Constraints:** `UNIQUE uq_user_badge (account_id, child_id, badge_id)` (prevents duplicates per `AC-17`)

## 11. `notifications`
In-app notifications (`UC-53`–`UC-55`).
- `id` (PK)
- `account_id` `BIGINT UNSIGNED NOT NULL` (FK -> `accounts.id`)
- `child_id` `BIGINT UNSIGNED NULL` (FK -> `children.id`)
- `type` `ENUM('badge_awarded','subscription_reminder','subscription_expired','system')` NOT NULL
- `title` `VARCHAR(150)` NOT NULL
- `body` `TEXT NOT NULL`
- `read_at` `TIMESTAMP NULL`
- `created_at`, `updated_at`
- **Indexes:** `idx_notif_account_read (account_id, read_at, created_at)`
