---
id: 1
type: story
title: "Scaffold Monorepo, Docker Compose, RTL Shell & Core Auth Migrations"
parent: "epic-01-monorepo-auth-rbac"
covers: ["R1.1"]
after: []
refined: true
risk: medium
---

# Story 1.1: Scaffold Monorepo, Docker Compose, RTL Shell & Core Auth Migrations

## Description
Sets up `apps/backend` (Laravel 13 + Sanctum + Pest) and `apps/frontend` (Next.js App Router + TypeScript + Tailwind CSS with `dir="rtl"` `lang="ar"`), Docker Compose (`nginx`, `php-fpm`, `mysql`, `redis`, `queue`), uniform JSON/422 API envelope (`AD-2`), and `accounts` + `otp_verifications` MySQL migrations.

## Requirements
1. **Monorepo & Docker Compose Boot** (R1.1)
   **Given** a clean workspace
   **When** `docker compose up -d` is run
   **Then** `nginx`, `php-fpm`, `mysql`, `redis`, and `queue` start healthy with isolated `.env` files per app.
2. **Standard JSON & 422 Envelope** (R1.1 / AD-2)
   **Given** any API endpoint in `/api/v1`
   **When** a request succeeds or fails validation
   **Then** responses follow `{ success, data, message, meta? }` and validation errors return HTTP `422` with `{ success: false, message, errors }`.
3. **Arabic RTL Root Layout** (R1.1 / DESIGN.md)
   **Given** `apps/frontend/src/app/layout.tsx`
   **When** any route renders
   **Then** `<html lang="ar" dir="rtl">` and `Cairo`/`Tajawal` + `DESIGN.md` Tailwind tokens are active.

## Technical & Verification Targets
- **DB Migrations:** `accounts`, `otp_verifications`
- **Tests:** Pest health/envelope test (`tests/Feature/HealthEnvelopeTest.php`); Playwright RTL `dir="rtl"` smoke test (`e2e/rtl-shell.spec.ts`).
