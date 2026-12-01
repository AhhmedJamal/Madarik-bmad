<!-- bmad:context -->
<!-- Verified 2026-12-01 against no-git (greenfield). Managed by bmad-project-context; edits inside this block are replaced on refresh. Keep anything you want preserved outside the markers. -->

## maddarik

Madarik Al-Qira'a (مدارك القراءة) Arabic reading platform for parents/children (B2C), school students, and admins. Monorepo with `apps/backend` (PHP 8.3/8.4, Laravel 13 REST API, Sanctum, MySQL 8, Redis, Queue workers, Contabo S3, Composer, Pest) and `apps/frontend` (Next.js App Router, React, TypeScript, Tailwind CSS, pnpm, Playwright). Planning artifacts live in `_bmad-output/`; authoritative requirements live in `docs/مدارك القراءة SRS امل .md`.

## Policy

- Treat `docs/مدارك القراءة SRS امل .md` as the single source of truth; never skip, simplify, alter, or invent functional requirements, user roles, permissions, or business rules.
- Never delete or overwrite `docs/مدارك القراءة SRS امل .md`.
- Never commit `.env` files or secrets.
- Enforce strict RBAC middleware and policy checks on every backend endpoint and frontend route (`X-Active-Child-Id` ownership); isolate child and student records per parent account or school.
- Use `PATCH` (never `PUT`) for update endpoints, maintain consistent RESTful contracts and HTTP status codes, and validate all inputs (`FormRequest` in `apps/backend`, `Zod` in `apps/frontend`).
- After `/bmad-code-review` passes on every Story (`US-x.y`), update `docs/progress.md` as a mandatory final step: mark its checkbox `[x]`, set `**Status:** \`done\``, and recalculate both the Epic counter and the overall completion counter.

## Where things are

- Source SRS (Parent B2C v4.0): `docs/مدارك القراءة SRS امل .md`
- Implementation Progress Tracker: `docs/progress.md`
- Backend API: `apps/backend/` (Laravel 13)
- Frontend web app: `apps/frontend/` (Next.js App Router RTL)
- BMad planning, UX, architecture & tickets: `_bmad-output/`

## Running and verifying

- Local infrastructure (MySQL 8 on port `3307`, Redis on `6379`): `docker compose up -d`
- Backend (`apps/backend`): `php artisan test` (Pest), `php artisan migrate:fresh --force`
- Frontend (`apps/frontend`): `pnpm exec tsc --noEmit`, `pnpm build`, `pnpm exec playwright test`

## Conventions that differ from defaults

- Default UI layout is Arabic RTL (`dir="rtl"` `lang="ar"`); add localization only where specified in the SRS.
- Unified login uses phone or username + password; send OTP only for registration and password reset, and block `+972` / `00972` phone numbers.
- Account deletion is soft deactivation (never hard delete): deactivating a parent auto-deactivates sub-accounts while preserving prior per-child states (`pre_parent_deactivation_status`).
- Payments use Moyasar / StreamPay with idempotent signed webhooks and manual renewal (no auto-renew); early renewal cancels remaining duration and starts immediately, and paid stories filter by the paid package's `age_groups` (`5-9`, `10-12`, `13-15`) rather than the child's actual age.
- Record reading activity in `reading_activities` only on clicking "بدء القراءة" (not on page open); PDFs are download-only via Contabo S3 signed URLs (`Content-Disposition: attachment`) without an inline viewer or copy/print blocking; quizzes support MCQ and T&F only, track attempts and highest score, and trigger automatic duplicate-free badge awards (`user_badges`).

<!-- /bmad:context -->
