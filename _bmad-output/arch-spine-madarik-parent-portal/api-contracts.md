# REST API Contracts & RBAC Matrix (`/api/v1`)

## 1. Standard Conventions
- **Update Verb:** `PATCH` only (never `PUT`).
- **Active Child Context:** Parent requests for `P-19`–`P-25` send `X-Active-Child-Id: <id>` (validated by `EnsureActiveChildOwnership` middleware).
- **Success Envelope:** `{ "success": true, "data": ..., "message": "...", "meta": { "current_page": 1, "per_page": 15, "total": 42 } }`
- **Validation Error (`422`):** `{ "success": false, "message": "بيانات غير صالحة", "errors": { "phone": ["رقم الهاتف غير مسموح به"] } }`

---

## 2. API Endpoints Mapped to Screens (`P-xx`) & Use Cases (`UC-xx`)

### Auth & Account Lifecycle (`E01`)
| Method & Path | Screen / UC | Auth / Middleware | Request / Response Summary |
|---|---|---|---|
| `POST /api/v1/auth/register` | `AC-02` | Public + `throttle:otp` | `username` (unique), `phone` (reject `+972`), `password` (min 8) -> sends 1-time OTP |
| `POST /api/v1/auth/verify-otp` | `AC-02` | Public + `throttle:otp` | `phone`, `code`, `purpose` -> verifies account & issues Sanctum token |
| `POST /api/v1/auth/login` | `UC-06` | Public + `throttle:login` | `phone`, `password` -> rejects `suspended`; auto-reactivates `deactivated` (+ prior active children); returns token + `redirect_target` |
| `POST /api/v1/auth/forgot-password` | `UC-07` | Public + `throttle:otp` | `phone` -> sends OTP with progressive cooldown |
| `POST /api/v1/auth/reset-password` | `UC-07` | Public + `throttle:otp` | `phone`, `code`, `password`, `password_confirmation` |
| `POST /api/v1/auth/logout` | `UC-08` / `P-31` | `auth:sanctum` | Revokes current Sanctum token |
| `PATCH /api/v1/account/password` | `P-31` | `auth:sanctum` | `current_password`, `password`, `password_confirmation` |
| `POST /api/v1/account/deactivate` | `UC-09` / `P-31` | `auth:sanctum`, `role:parent` | Snapshots child states, sets parent + children `deactivated`, revokes tokens |

### Child Sub-Accounts (`E02`)
| Method & Path | Screen / UC | Auth / Middleware | Request / Response Summary |
|---|---|---|---|
| `GET /api/v1/children` | `P-18`, `P-26` | `auth:sanctum`, `role:parent` | Lists parent's children with dynamic `age` & `age_group` |
| `POST /api/v1/children` | `UC-12` / `P-27` | `auth:sanctum`, `role:parent`, `subscribed` | `name` (max 50, unique/account), `date_of_birth` (age 5–15), `gender`, `confirm_age_mismatch?` |
| `PATCH /api/v1/children/{child}` | `UC-13` / `P-28` | `auth:sanctum`, `ChildPolicy@update` | Updates `name`, `date_of_birth`, `gender`; returns updated dynamic age/group |
| `PATCH /api/v1/children/{child}/status` | `UC-14` / `P-26` | `auth:sanctum`, `ChildPolicy@toggle` | `status: active \| deactivated` (blocked if parent deactivated per `BR-ACC-NEW3`) |
| `POST /api/v1/children/{child}/switch` | `UC-15` / `P-18`, Topbar | `auth:sanctum`, `ChildPolicy@switch` | Updates `accounts.last_active_child_id` (`BR-ACC-NEW4`) |

### Subscriptions & Payments (`E03`)
| Method & Path | Screen / UC | Auth / Middleware | Request / Response Summary |
|---|---|---|---|
| `GET /api/v1/packages` | `UC-18` | Public / `auth:sanctum` | Query `audience=individual\|school`; returns active packages |
| `POST /api/v1/subscriptions/checkout` | `UC-18`, `UC-19` | `auth:sanctum`, `role:free_client,parent`, `throttle:payment` | `package_id`, `confirm_early_renewal?`, `confirm_age_group_change?` -> creates pending sub + payment, returns Moyasar checkout URL |
| `POST /api/v1/webhooks/payments/{gateway}` | `UC-18`, `UC-19` | Signed Webhook (`moyasar` / `streampay`) | Verifies signature + idempotency key; cancels prior active sub (`BR-RENEW-03`), activates new sub (`BR-PAY-01`) |
| `GET /api/v1/subscription` | `UC-21` / `P-29` | `auth:sanctum` | Current subscription + `can_renew` boolean (`false` for `lifetime` & `school_student`) |
| `GET /api/v1/subscription/history` | `UC-22` / `P-30` | `auth:sanctum`, `role:parent,free_client` | Paginated history, filterable by `status` |

### Stories & Reading (`E04`)
| Method & Path | Screen / UC | Auth / Middleware | Request / Response Summary |
|---|---|---|---|
| `GET /api/v1/stories` | `UC-23` / `P-19`, `P-20` | Optional `auth:sanctum` | Filters active stories by role & paid package `age_groups` (never child age); tabs: `all`, `level`, `age_group` |
| `GET /api/v1/stories/{story}` | `UC-24` / `P-21` | Optional `auth:sanctum`, `StoryPolicy@view` | Returns Cover Photo, Thumbnail, blocks (`text`/`image`), `has_pdf`, `has_quiz` (does **not** log reading) |
| `POST /api/v1/stories/{story}/start-reading` | `UC-24` / `P-21` | `auth:sanctum`, `StoryPolicy@view`, `EnsureActiveChild` | Inserts `reading_activities` (`BR-READ-02`) |
| `GET /api/v1/stories/{story}/pdf` | `UC-24` / `P-21` | Optional `auth:sanctum`, `StoryPolicy@view` | Returns short-lived S3 signed URL with `Content-Disposition: attachment` (`BR-STORY-11`) |

### Quizzes, Badges & Results (`E05`, `E06`)
| Method & Path | Screen / UC | Auth / Middleware | Request / Response Summary |
|---|---|---|---|
| `POST /api/v1/stories/{story}/quiz/start` | `UC-25` / `P-22` | `auth:sanctum`, `role:parent,school_student` | Creates `quiz_attempts` (`started`, `BR-QUIZ-07`) + returns MCQ/T&F questions |
| `POST /api/v1/stories/{story}/quiz/submit` | `UC-25`, `UC-25.1` / `P-22` | `auth:sanctum`, `role:parent,school_student` | Validates all questions answered; scores, saves `score`/`percentage`, dispatches `AwardEligibleBadgesJob` |
| `GET /api/v1/attempts` | `UC-26` / `P-25` | `auth:sanctum`, `role:parent,school_student` | Paginated attempt history + Level/Outcome/Indicator filters |
| `GET /api/v1/results/child` | `UC-16` / `P-23` (`OQ-1`) | `auth:sanctum`, `role:parent` | 4 KPIs + detailed records table + Level/Outcome/Indicator filters |
| `GET /api/v1/results/child/export` | `AC-11` / `P-23` | `auth:sanctum`, `role:parent` | Downloads Excel (`.xlsx`) report for active child |
| `GET /api/v1/results/children` | `UC-17` / `P-24` | `auth:sanctum`, `role:parent` | All children summary cards sorted by `last_activity_at` |

### Notifications (`E07`)
| Method & Path | Screen / UC | Auth / Middleware | Request / Response Summary |
|---|---|---|---|
| `GET /api/v1/notifications` | `UC-53` / `P-32`, Topbar | `auth:sanctum` | Paginated notifications + `unread_count` |
| `PATCH /api/v1/notifications/{notification}/read` | `UC-53` / `P-32` | `auth:sanctum`, `NotificationPolicy@update` | Marks notification read (`read_at = now()`) |

---

## 3. Auth & Permission (RBAC) Matrix

| Resource / Action | Visitor | Free Client | Parent (Subscribed) | School Student | Admin |
|---|---|---|---|---|---|
| Browse/Read Active **Free** Stories + PDF | ✅ | ✅ | ✅ | ✅ | ✅ |
| Browse/Read Active **Paid** Stories + PDF | ❌ | ❌ | ✅ (Package `age_groups` only) | ✅ (School `age_group` only) | ✅ |
| Checkout & Renew Subscriptions | ❌ | ✅ (Buy) | ✅ (Buy / Manual Renew) | ❌ (No Renew) | ❌ |
| Create / Edit / Toggle / Switch Children | ❌ | ❌ (`403`) | ✅ (Own children only) | ❌ | ❌ |
| Solve Quizzes & Earn Auto-Badges | ❌ | ❌ (`403`) | ✅ (Active child) | ✅ (Own account) | ❌ |
| View Child / All-Children Results + Excel | ❌ | ❌ (`403`) | ✅ (Own children only) | ❌ (Own `/attempts` only) | ❌ |
| Deactivate Account (`UC-09`) | ❌ | ✅ | ✅ (Deactivates children too) | ❌ | ❌ |
| In-App Notifications (`P-32`) | ❌ | ✅ | ✅ (Own only) | ✅ (Own only) | ✅ |
