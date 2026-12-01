---
id: 2
type: story
title: "Idempotent Payment Webhooks, Manual/Early Renewal & Package History"
parent: "epic-02-subscriptions-payments"
covers: ["R2.2"]
after: [1]
refined: true
risk: high
---

# Story 2.2: Idempotent Payment Webhooks, Manual/Early Renewal & Package History

## Description
Implements signature-verified & idempotent `POST /api/v1/webhooks/payments/{gateway}` (`moyasar` & `streampay`), manual/early renewal (`UC-19`, `UC-20`), `GET /api/v1/subscription` (`P-29` / `UC-21`), and `GET /api/v1/subscription/history` (`P-30` / `UC-22`).

## Requirements
1. **Signed & Idempotent Webhook Activation** (R2.2 / AD-3, BR-PAY-01)
   **Given** a valid signed webhook from Moyasar/StreamPay
   **When** `POST /api/v1/webhooks/payments/{gateway}` arrives (even twice with the same `gateway_transaction_id`)
   **Then** invalid signatures return `401/403`, duplicate webhooks are ignored idempotently, and first-time success atomically marks payment `paid`, promotes `free_client` to `parent`, cancels any prior active subscription (`"ملغاة بسبب تجديد باقة جديدة"` per `BR-RENEW-03`), and activates the new subscription immediately (`BR-RENEW-04`).
2. **Early Renewal & Age-Group Change Warnings** (R2.2 / UC-19, UC-20)
   **Given** a parent with an active subscription on `P-29`
   **When** clicking "تجديد" and choosing a package (optionally with a different age group)
   **Then** `UC-20` warning modal and `UC-19` Step 6 age-group change confirmation appear before checkout; `can_renew` is `false` for `lifetime` and `school_student` (`BR-SUB-NEW`, `BR-SUB-NEW2`).
3. **Package History & Status Filter** (R2.2 / UC-22, P-30)
   **Given** a parent on `/subscription/history`
   **When** filtering by `status` (`الكل`, `نشطة`, `منتهية`, `ملغاة`)
   **Then** `GET /api/v1/subscription/history` returns paginated rows with transaction IDs.

## Technical & Verification Targets
- **API:** `POST /api/v1/webhooks/payments/{gateway}`, `GET /api/v1/subscription`, `GET /api/v1/subscription/history`
- **Frontend Routes:** `/subscription` (`P-29`), `/subscription/history` (`P-30`)
- **Tests:** Pest (`PaymentWebhookRenewalTest.php` covering HMAC signature, duplicate webhook idempotency, early-renewal cancellation, lifetime/school `can_renew=false`); Playwright (`e2e/subscription.spec.ts`).
