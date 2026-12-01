---
id: 1
type: story
title: "Subscription Packages & Moyasar/StreamPay Checkout Initiation"
parent: "epic-02-subscriptions-payments"
covers: ["R2.1"]
after: ["1.3"]
refined: true
risk: medium
---

# Story 2.1: Subscription Packages & Moyasar/StreamPay Checkout Initiation

## Description
Creates `packages`, `subscriptions`, and `payments` migrations, implements `GET /api/v1/packages` (Individual vs. School info tab), and `POST /api/v1/subscriptions/checkout` via `PaymentGatewayInterface` (`AD-3`, `UC-18`, `BR-PAY-NEW`).

## Requirements
1. **Individual vs. School Packages Display** (R2.1 / UC-18, BD-09, BD-12)
   **Given** a visitor, free client, or parent on `/packages`
   **When** switching between Individual and School tabs
   **Then** Individual shows active payable packages (`days`/`months`/`years`/`lifetime`/`custom`) with age groups; School tab displays contact-administration info only (no payment button).
2. **Checkout Initiation Before Adding Children** (R2.1 / UC-18, BR-PAY-NEW)
   **Given** an authenticated `free_client` or `parent` (even with 0 children)
   **When** `POST /api/v1/subscriptions/checkout` is called with `package_id`
   **Then** a `pending` subscription + `pending` payment (with unique `idempotency_key`) are created and a Moyasar checkout URL is returned.

## Technical & Verification Targets
- **DB Migrations:** `packages`, `subscriptions`, `payments`
- **API:** `GET /api/v1/packages`, `POST /api/v1/subscriptions/checkout`
- **Frontend Route:** `/packages`
- **Tests:** Pest (`PackagesCheckoutTest.php`); Playwright (`e2e/packages.spec.ts`).
