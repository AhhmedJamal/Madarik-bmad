---
name: "Madarik Al-Qira'a — Parent Portal Design System"
description: "Tailwind CSS delta design system for the Arabic RTL reading platform Madarik Al-Qira'a (مدارك القراءة)."
status: final
updated: "2026-12-01"
colors:
  primary: "#1D4ED8"
  primary-hover: "#1E40AF"
  secondary: "#0F766E"
  accent-badge: "#D97706"
  surface-base: "#F8FAFC"
  surface-card: "#FFFFFF"
  surface-subtle: "#F1F5F9"
  text-primary: "#0F172A"
  text-secondary: "#475569"
  text-muted: "#64748B"
  border-default: "#E2E8F0"
  status-success: "#16A34A"
  status-warning: "#D97706"
  status-danger: "#DC2626"
  status-info: "#0284C7"
typography:
  heading-lg:
    fontFamily: "Cairo, Tajawal, sans-serif"
    fontSize: "1.5rem"
    fontWeight: "700"
    lineHeight: "1.4"
  heading-md:
    fontFamily: "Cairo, Tajawal, sans-serif"
    fontSize: "1.25rem"
    fontWeight: "700"
    lineHeight: "1.45"
  body:
    fontFamily: "Tajawal, Cairo, sans-serif"
    fontSize: "1rem"
    fontWeight: "400"
    lineHeight: "1.7"
  story-prose:
    fontFamily: "Tajawal, Amiri, sans-serif"
    fontSize: "1.125rem"
    fontWeight: "400"
    lineHeight: "1.9"
  caption:
    fontFamily: "Tajawal, sans-serif"
    fontSize: "0.875rem"
    fontWeight: "500"
    lineHeight: "1.5"
rounded:
  sm: "0.375rem"
  md: "0.5rem"
  lg: "0.75rem"
  xl: "1rem"
  full: "9999px"
spacing:
  "1": "0.25rem"
  "2": "0.5rem"
  "3": "0.75rem"
  "4": "1rem"
  "6": "1.5rem"
  "8": "2rem"
  sidebar-width: "16rem"
  topbar-height: "4rem"
components:
  button-primary:
    bg: "{colors.primary}"
    bgHover: "{colors.primary-hover}"
    text: "{colors.surface-card}"
    radius: "{rounded.md}"
  button-danger:
    bg: "{colors.status-danger}"
    text: "{colors.surface-card}"
    radius: "{rounded.md}"
  card:
    bg: "{colors.surface-card}"
    border: "{colors.border-default}"
    radius: "{rounded.lg}"
    padding: "{spacing.6}"
  badge-active:
    bg: "{colors.status-success}"
    text: "{colors.surface-card}"
    radius: "{rounded.full}"
  badge-expired:
    bg: "{colors.status-danger}"
    text: "{colors.surface-card}"
    radius: "{rounded.full}"
---

# DESIGN.md — Madarik Al-Qira'a (مدارك القراءة)

## Brand & Style
Tailwind CSS delta posture tailored for an Arabic-first (`dir="rtl"`) educational reading platform. Clean, calm, high-legibility reading surfaces paired with clear status badges for parents and welcoming, distraction-free story cards for children (`5-9`, `10-12`, `13-15`).

## Colors
- **Primary (`{colors.primary}`):** Primary actions ("بدء القراءة", "تسجيل الدخول", "حفظ", "اشترك الآن").
- **Secondary (`{colors.secondary}`):** Educational progress accents and Level/Outcome/Indicator breadcrumbs.
- **Badge Accent (`{colors.accent-badge}`):** Earned badges counter (`badges_count`) below the Topbar avatar and early-renewal warning modal (`UC-20`).
- **Status (`{colors.status-success}`, `{colors.status-warning}`, `{colors.status-danger}`):** Subscription status badges (`نشط` green, `منتهي` red per `UC-21`), danger modals (`UC-09`, `UC-14`), and inline form validation.

## Typography
- Arabic-first sans-serif pairing (`Cairo` for headings, `Tajawal` for UI and body).
- `{typography.story-prose}` increases font size (`1.125rem`) and line height (`1.9`) for comfortable Arabic story reading (`P-21`).

## Layout & Spacing
- Default `dir="rtl"` and `lang="ar"`.
- Desktop shell: Right-side fixed Sidebar (`{spacing.sidebar-width}`), top sticky Topbar (`{spacing.topbar-height}`), scrollable main content area on `{colors.surface-base}`.
- Mobile (< 768px): Sidebar collapses to a right-side drawer triggered from the Topbar.

## Shapes & Components
- Cards use `{rounded.lg}` with `{colors.border-default}` 1px borders; interactive buttons use `{rounded.md}`; status/age-group/story-code (`STORY-XXXX`) badges use `{rounded.full}`.

## Do's and Don'ts
- **Do:** Keep Arabic RTL alignment (`text-right`, `ms-*`/`me-*` logical properties) across all components, tables, and modals.
- **Do:** Show the earned badges count (`badges_count`) clearly beneath the Topbar account avatar (`AC-17`).
- **Don't:** Render an inline PDF viewer or copy/print-blocking overlays on story pages (`BR-STORY-11`, `AC-07`).
- **Don't:** Show the "تجديد" (Renew) button for Lifetime or School Student subscriptions (`BR-SUB-NEW`, `BR-SUB-NEW2`).
