---
title: "EXPERIENCE.md — Madarik Al-Qira'a (مدارك القراءة) Parent Portal UX"
status: final
updated: "2026-12-01"
sources:
  - "docs/مدارك القراءة SRS امل .md"
  - "_bmad-output/prd-madarik-parent-portal/prd-madarik-parent-portal.md"
---

# EXPERIENCE.md — Madarik Al-Qira'a (مدارك القراءة)

## Information Architecture

### Role-Based Navigation & Sitemap

| Route | Screen / UC | Visitor | Free Client | Parent (Subscribed) | Child (Active) | School Student |
|---|---|---|---|---|---|---|
| `/login` | Unified Login (`UC-06`) | Public | Redirects | Redirects | Redirects | Redirects |
| `/register` | Registration (`AC-02`) | Public | Redirects | Redirects | Denied | Denied |
| `/forgot-password` | OTP Password Reset (`UC-07`) | Public | Public | Public | Public | Public |
| `/packages` | Packages & Moyasar Checkout (`UC-18`) | Preview only | Allowed | Allowed (Renew) | Denied | Denied |
| `/select-child` | `P-18` اختيار الطفل (`UC-06`, `UC-15`) | Denied | Redirect `/packages` | Allowed (if >1 child) | Denied | Denied |
| `/dashboard` | `P-19` لوحة التحكم (`UC-23`) | Denied | Redirect `/packages` | Allowed | Allowed | Redirect `/stories` |
| `/stories` | `P-20` مكتبة القصص (`UC-23`) | Free stories only | Free stories only | Free + Package Paid | Free + Package Paid | School Batch Age Group |
| `/stories/[id]` | `P-21` تفاصيل القصة (`UC-24`) | Free stories only | Free stories only | Allowed (if in scope) | Allowed (if in scope) | Allowed (if in scope) |
| `/stories/[id]/quiz` | `P-22` الاختبار (`UC-25`) | Denied (Login prompt) | Denied (Subscribe prompt) | Allowed | Allowed | Allowed |
| `/results` | `P-23` نتائج الطفل (`UC-16`) | Denied | Denied | Allowed (active child) | Own results | Redirect `/attempts` |
| `/results/children` | `P-24` نتائج جميع الأطفال (`UC-17`) | Denied | Denied | Allowed (if >1 child) | Denied | Denied |
| `/attempts` | `P-25` سجل المحاولات (`UC-26`) | Denied | Denied | Allowed (active child) | Own attempts | Own attempts (`BR-QUIZ-11`) |
| `/children` | `P-26` إدارة الأطفال (`UC-12`..`14`) | Denied | Denied (Subscribe CTA) | Allowed | Denied | Denied |
| `/children/new` | `P-27` إضافة طفل (`UC-12`) | Denied | Denied (Subscribe CTA) | Allowed | Denied | Denied |
| `/children/[id]/edit` | `P-28` تعديل طفل (`UC-13`) | Denied | Denied | Allowed (own child only) | Denied | Denied |
| `/subscription` | `P-29` الاشتراك (`UC-21`) | Denied | Redirect `/packages` | Allowed | Denied | View only (No Renew) |
| `/subscription/history` | `P-30` تاريخ الباقات (`UC-22`) | Denied | Allowed (empty) | Allowed | Denied | Denied |
| `/settings` | `P-31` الإعدادات (`UC-08`, `UC-09`) | Denied | Allowed | Allowed | Password/Logout only | Logout (`UC-08`) |
| `/notifications` | `P-32` الإشعارات (`UC-53`..`55`) | Denied | Allowed | Allowed | Allowed | Allowed |

### Arabic RTL Global Shell (`dir="rtl"`)
- **Topbar (Sticky, Left-to-Right visually = End-to-Start in RTL):**
  - Right (Start): Mobile menu toggle + Platform Logo ("مدارك القراءة").
  - Left (End):
    1. **Child Switcher Dropdown (`UC-15`)** — Current child avatar + name + "نشط" badge (Parent with >1 child only).
    2. **Notifications Bell (`P-32` / `UC-53`)** — Bell icon + unread count badge -> dropdown list -> click marks as read.
    3. **Account Avatar (`UC-08`, `AC-17`)** — Avatar + **earned `badges_count` badge directly below avatar** + menu (`الإعدادات P-31`, `تسجيل الخروج UC-08`).
- **Sidebar (Right-aligned in RTL, collapsible drawer on <768px):**
  - `لوحة التحكم` (`P-19`)
  - `مكتبة القصص` (`P-20`)
  - `نتائج الطفل` (`P-23`) / `نتائج جميع الأطفال` (`P-24`) / `سجل المحاولات` (`P-25`)
  - `إدارة الأطفال` (`P-26`)
  - `الاشتراك` (`P-29`)
- **Modal Stacking Limit:** Max 1 modal open at a time (e.g., `UC-20` Early Renewal Warning, `UC-14` Child Deactivation Confirm, `UC-09` Account Deactivation Confirm).

---

## Screen-by-Screen Wireframes (`dir="rtl"`)

### Auth & Public Screens (`UC-06`, `AC-02`, `UC-07`, `UC-18`)

```text
+-------------------------------------------------------------------+
|  مدارك القراءة                                          [RTL]     |
+-------------------------------------------------------------------+
|                   [ تسجيل الدخول الموحد - UC-06 ]                 |
|  رقم الهاتف:  [ +966 5X XXX XXXX        ]  (إلزامي، يمنع +972)     |
|  الرقم السري: [ ••••••••                ]  (إلزامي)               |
|               [       تسجيل الدخول       ]                         |
|  نسيت الرقم السري؟ (UC-07)    |    إنشاء حساب جديد (AC-02)        |
+-------------------------------------------------------------------+
```
- **Register (`AC-02`):** `اسم المستخدم` (unique, required), `رقم الهاتف` (required, block `+972`), `الرقم السري` (min 8, required), `تأكيد الرقم السري` -> triggers one-time OTP verification (`BD-04`).
- **Forgot Password (`UC-07`):** Step 1: `رقم الهاتف` -> `إرسال OTP`; Step 2: `رمز OTP` + `الرقم السري الجديد` (min 8) + `تأكيد الرقم السري` -> `إعادة تعيين` -> redirects to `/login`.
- **Packages & Moyasar (`UC-18`):** Sub-tabs: `[ اشتراك أفراد | باقات مدارس (للتواصل مع الإدارة) ]`. Cards grid: Package Name, Description, Price (highlighted), Duration badge (`أيام/شهور/سنين/مدى الحياة/مخصصة`), Age-Group tags (`5-9`, `10-12`, `13-15`), `اختيار` button -> Order Summary + `اشترك الآن` (redirects to Moyasar).

### `P-18` — اختيار الطفل (`UC-06`, `UC-15`)
```text
+-------------------------------------------------------------------+
| Topbar: [مدارك القراءة]            [جرس الإشعارات] [أفاتار + أوسمة] |
+-------------------------------------------------------------------+
|                     اختر الطفل للمتابعة                           |
|  +-------------------+  +-------------------+  +---------------+  |
|  | [Avatar]          |  | [Avatar]          |  | [Avatar]      |  |
|  | أحمد (8 سنوات)    |  | سارة (11 سنة)     |  | + إضافة طفل   |  |
|  | الفئة: 5-9        |  | الفئة: 10-12      |  |   (P-27)      |  |
|  | [ دخول ]          |  | [ دخول ]          |  |               |  |
|  +-------------------+  +-------------------+  +---------------+  |
+-------------------------------------------------------------------+
```
- Shown after login only if Parent has >1 active child; single child skips directly to `P-19` (`UC-15` Alt 1).

### `P-19` — لوحة التحكم (`UC-23`) & `P-20` — مكتبة القصص (`UC-23`)
```text
+--------------------------------------------------+----------------+
| Topbar: [الطفل النشط v] [إشعارات (2)] [أفاتار/أوسمة] |                |
+--------------------------------------------------+  Sidebar (RTL) |
|  تبويبات الفلترة: [ الكل | حسب المستوى | حسب الفئة العمرية ]        |  - لوحة التحكم |
|  +--------------------+  +--------------------+  |  - مكتبة القصص |
|  | [Thumbnail]        |  | [Thumbnail]        |  |  - نتائج الطفل |
|  | عنوان القصة        |  | عنوان القصة        |  |  - كل الأطفال  |
|  | STORY-0012  [مدفوعة]|  | STORY-0004  [مجانية]|  |  - المحاولات   |
|  | المستوى/الناتج/المؤشر|  | المستوى/الناتج/المؤشر|  |  - الأطفال     |
|  | الفئة: 5-9         |  | الفئة: 5-9         |  |  - الاشتراك    |
|  | [  ابدأ القراءة  ] |  | [  ابدأ القراءة  ] |  |                |
+--+--------------------+--+--------------------+--+----------------+
```
- `P-19` shows package-suggested stories for the active child; `P-20` shows full filterable library per role/package rules (`BD-28`, `BD-29`, `BR-STORY-01`..`08`).

### `P-21` — تفاصيل القصة (`UC-24`)
```text
+-------------------------------------------------------------------+
| [العودة للقائمة]   المستوى > الناتج > المؤشر   [STORY-0012] [مدفوعة]|
+-------------------------------------------------------------------+
|                  [ Cover Photo (صورة الغلاف الكبيرة) ]              |
|  عنوان القصة                                    [Thumbnail صغير]   |
|  [  ▶ بدء القراءة (Primary - يسجل reading_activities)  ]           |
+-------------------------------------------------------------------+
|  كتل المحتوى (نصوص + صور غير محدودة - Read-only):                 |
|  - فقرة نصية...                                                   |
|  - [ صورة توضيحية ]                                               |
|  ...                                                              |
|  [ ⬇ تحميل PDF ] (إن وُجد)        [ 📝 حل الاختبار ] (إن وُجد)    |
+-------------------------------------------------------------------+
```
- Clicking "بدء القراءة" logs `reading_activities` (`BR-READ-02`, not on page open `BR-READ-01`). PDF is download-only (`BR-STORY-11`), no copy/print blocking (`AC-07`).

### `P-22` — الاختبار (`UC-25`)
```text
+-------------------------------------------------------------------+
|  اختبار: عنوان القصة                     السؤال 1 من 5   [MCQ]    |
+-------------------------------------------------------------------+
|  نص السؤال (Read-only)...                                         |
|   ( ) الخيار الأول                                                |
|   (•) الخيار الثاني                                               |
|   ( ) الخيار الثالث                                               |
|   ( ) الخيار الرابع                                               |
|                                   [ التالي ] / [ إرسال الإجابات ]  |
+-------------------------------------------------------------------+
|  بطاقة النتيجة (بعد الإرسال):                                     |
|  الإجابات الصحيحة: 4/5 | النسبة: 80% | أعلى نتيجة سابقة: 100%     |
+-------------------------------------------------------------------+
```
- Supports `MCQ` (4 radio options) and `T&F` (صح / خطأ) only. All questions required before submission.

### `P-23` — نتائج الطفل (`UC-16`) & `P-24` — نتائج جميع الأطفال (`UC-17`)
- **`P-23` (Child Results, per `OQ-1` & `AC-11`):**
  - Top KPI Row: `القصص المقروءة` | `الاختبارات المكتملة` | `متوسط النتائج (%)` | `الأوسمة المكتسبة`.
  - Filters: `المستوى` / `الناتج` / `المؤشر` + `[ ⬇ تصدير Excel ]`.
  - Detailed Records Table: `عنوان القصة` | `المستوى` | `النسبة %` | `تاريخ الإكمال` | `الحالة`.
- **`P-24` (All Children Results, `UC-17`):**
  - Cards Grid sorted by last activity: `اسم الطفل + Avatar` | `العمر + الفئة العمرية` | `عدد القصص المقروءة` | `متوسط النتائج` | `آخر نشاط` | `[ عرض التفاصيل -> P-23 ]`.

### `P-25` — سجل المحاولات (`UC-26`)
- Filters: `المستوى` / `الناتج` / `المؤشر` DDLs.
- Data Table: `القصة` | `المستوى` | `الناتج` | `المؤشر` | `عدد المحاولات` | `آخر نتيجة` | `أعلى نتيجة` | `القيمة العظمى` | `التاريخ`.

### `P-26` — إدارة الأطفال, `P-27` — إضافة طفل, `P-28` — تعديل طفل (`UC-12`..`14`)
- **`P-26`:** `[ + إضافة طفل جديد -> P-27 ]` + Cards Grid of children with `تعديل -> P-28` and `تعطيل / تفعيل` toggle (deactivation opens confirmation modal).
- **`P-27` & `P-28` Form Fields:**
  - `اسم الطفل`: Text Input (required, max 50, unique within parent account).
  - `تاريخ الميلاد`: Date Picker (required, non-future; auto-calculates age `5-15` -> Read-only `العمر المحسوب` + `الفئة العمرية` badge `5-9` / `10-12` / `13-15`, dynamically recomputed from stored DOB as the child ages per `BR-CHILD-06`).
  - `النوع`: Radio (`ذكر` / `أنثى`, required).
  - Actions: `حفظ` / `إلغاء`. If child's age group differs from paid package, show confirmation warning (`UC-12` Step 8) before saving.

### `P-29` — الاشتراك (`UC-21`) & `P-30` — تاريخ الباقات (`UC-22`)
- **`P-29`:** Read-only Card showing `اسم الباقة`, `نوع الباقة`, `الفئة العمرية`, `تاريخ البدء`, `تاريخ الانتهاء` (or `مدى الحياة`), `حالة الاشتراك` (`نشط` green / `منتهي` red), `[ عرض تاريخ الباقات -> P-30 ]`, and `[ تجديد ]` button (hidden for `مدى الحياة` and `طالب مدرسة` per `BR-SUB-NEW`/`NEW2`). Clicking `تجديد` when active triggers `UC-20` Warning Modal.
- **`P-30`:** Status filter DDL (`الكل`, `نشطة`, `منتهية`, `ملغاة`) + Data Table (`الاسم`, `النوع`, `الفئة العمرية`, `السعر`, `تاريخ البدء`, `تاريخ الانتهاء`, `الحالة`, `طريقة الدفع`, `رقم العملية`).

### `P-31` — الإعدادات (`UC-08`, `UC-09`) & `P-32` — الإشعارات (`UC-53`..`55`)
- **`P-31`:** Account summary + Change Password + `[ تسجيل الخروج ]` + Danger Zone `[ تعطيل الحساب ]` (opens `UC-09` confirmation modal with exact `BR-ACC-07` warning text).
- **`P-32`:** Topbar Bell Icon + Unread Count Badge -> Dropdown / Full List (`عنوان الإشعار`, `الرسالة`, `التاريخ`, read/unread indicator). Clicking an item marks it as read.

---

## Global UI State Patterns (`5 States Per Screen`)

| State | Behavior Across All Screens (`P-18`–`P-32` & Auth) |
|---|---|
| **Empty** | Clear Arabic empty-state message matching SRS (`"لا توجد قصص متاحة حالياً"`, `"لا توجد قصص متاحة لفئتك العمرية"`, `"لم تقم بإضافة أطفال بعد"`, `"لم تقم بحل أي اختبار بعد"`, `"لا توجد باقات سابقة"`, `"لا توجد إشعارات"`) + primary CTA where applicable (e.g., `"اشترك الآن"` -> `/packages`). |
| **Loading** | Skeleton cards/rows matching target layout (Cards Grid for `P-18`/`P-19`/`P-20`/`P-24`/`P-26`; Table skeleton for `P-23`/`P-25`/`P-30`; disabled submit button with spinner during OTP/Moyasar/Form submits). |
| **Error** | Non-blocking alert banner or toast in Arabic with retry action (e.g., `"فشل تحميل الملف — حاول مرة أخرى"` on PDF download fail, `"فشلت عملية الدفع — حاول مرة أخرى"`, `"انتهت مهلة العملية"`, `"الرمز غير صحيح"`). |
| **Validation** | Inline field-level Arabic errors (Zod on Next.js, FormRequest on Laravel): `+972` phone rejected; password < 8 chars; child name > 50 or duplicate; DOB in future (`"تاريخ الميلاد غير صالح"`); age outside `5-15` (`"العمر يجب أن يكون بين 5 و 15 سنة"`); unanswered quiz questions (`"يرجى الإجابة على جميع الأسئلة"`). |
| **Unauthorized / Permission Denied** | Unauthenticated -> redirect `/login`. Free Client accessing child/paid/quiz routes -> `"يرجى الاشتراك في باقة أولاً"` + CTA to `/packages`. Suspended account (`موقوف`) -> `"الحساب موقوف — تواصل مع الدعم"`. Cross-account/role access -> HTTP 403 Arabic permission-denied state with safe return link. |

---

## Key System User Flows (Exact SRS Rules)

1. **Unified Login & Role Routing (`UC-06`, `BR-ACC-04`, `BR-ACC-NEW4`):**
   - Phone + Password -> if `Suspended` -> reject; if `Deactivated` -> auto-reactivate parent + restore previously active children (`BR-ACC-NEW2`) + show `"تم إعادة تفعيل حسابك"`.
   - Create JWT -> Route: Free Client -> `/packages`; Subscribed Parent with 0 children -> `/children/new`; Subscribed Parent with 1 child -> `/dashboard` (auto-active); Subscribed Parent with >1 child -> `/select-child` (`P-18`); School Student -> `/stories`.
2. **Moyasar Subscription & Early Renewal (`UC-18`, `UC-19`, `UC-20`):**
   - Select package -> if active subscription exists, show `UC-20` warning modal -> if the new package's age group differs from the current subscription, show age-group change confirmation (`"سيتم تغيير الفئة العمرية للاشتراك. سيتم عرض القصص حسب الفئة العمرية الجديدة."` per `UC-19` Step 6) -> confirm -> Moyasar checkout -> Webhook confirms -> activate package, cancel remaining time on old package (`BR-RENEW-03`), start immediately (`BR-RENEW-04`).
3. **Reading, Quiz & Auto-Badge Loop (`UC-24`, `UC-25`, `UC-25.1`):**
   - Open `P-21` -> click `"بدء القراءة"` (logs `reading_activities`) -> optional PDF download -> click `"حل الاختبار"` (logs quiz attempt start `BR-QUIZ-07`) -> answer all MCQ/T&F -> submit -> update attempt count, last score, highest score -> background job checks active badges (`UC-25.1`), inserts `user_badges` (no duplicates), increments `badges_count`, sends in-app notification.
4. **Expiry Reminders & Daily Job (`UC-54`, `UC-55`, `OQ-2`):**
   - Daily 08:00 AM Cron Job (`BR-NOTIF-NEW1`, excluding lifetime): sends reminder notifications at **7 days** and **3 days** before expiry (`UC-54`), and transitions expired subscriptions to `منتهي` with notification on expiry day (`UC-55`).
5. **Account Deactivation (`UC-09`, `BR-ACC-NEW1`..`NEW3`):**
   - Settings `P-31` -> `"تعطيل الحساب"` -> confirmation modal (`BR-ACC-07`) -> confirm -> save each child's current state, set parent + all children `Deactivated` (no hard delete), clear JWT, redirect `/login`.

---

## Accessibility & Microcopy Floor
- **RTL & Legibility:** `dir="rtl"`, `lang="ar"`, minimum 16px body, 18px story prose, clear keyboard focus rings, logical CSS properties (`ms-*`, `me-*`, `ps-*`, `pe-*`).
- **Tone of Voice:** Warm, clear, encouraging Arabic for children's reading/badges (`"مبروك! حصلت على وسام [اسم الوسام]"`), and precise, transparent Arabic for parent billing/deactivation warnings.
