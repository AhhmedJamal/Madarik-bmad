---
id: 2
type: story
title: "Registration, One-Time OTP Verification & +972 Geofencing"
parent: "epic-01-monorepo-auth-rbac"
covers: ["R1.2"]
after: [1]
refined: true
risk: medium
---

# Story 1.2: Registration, One-Time OTP Verification & +972 Geofencing

## Description
Implements parent/free-client registration (`AC-02`, `AC-15`, `BD-04`) with unique `username`, `+972` phone geofencing in both Laravel `FormRequest` and Next.js `Zod`, `bcrypt` min-8 password hashing, one-time OTP verification, and Redis rate limiting (`AD-8`).

## Requirements
1. **+972 Geofencing Block** (R1.2 / AC-02, AC-15)
   **Given** a registration payload with a phone starting with `+972`
   **When** submitted to `/register` or `POST /api/v1/auth/register`
   **Then** both frontend Zod and backend FormRequest reject it with HTTP `422` and do not send an OTP.
2. **Unique Username & Registration OTP** (R1.2 / AC-02, BD-04)
   **Given** a unique `username`, valid non-`+972` `phone`, and `password` (min 8)
   **When** `POST /api/v1/auth/register` is called
   **Then** a hashed OTP is stored in `otp_verifications` with expiry, and `POST /api/v1/auth/verify-otp` activates the `free_client` account and issues a Sanctum token.
3. **Progressive OTP Rate Limiting** (R1.2 / AC-15, AD-8)
   **Given** repeated OTP requests for the same phone/IP
   **When** the rate limit threshold is exceeded
   **Then** Redis `RateLimiter` returns HTTP `429` with retry-after cooldown.

## Technical & Verification Targets
- **API:** `POST /api/v1/auth/register`, `POST /api/v1/auth/verify-otp`
- **Frontend Route:** `/register`
- **Tests:** Pest (`RegisterOtpTest.php` covering `+972` block, unique username, OTP expiry/cooldown); Playwright (`e2e/register.spec.ts`).
