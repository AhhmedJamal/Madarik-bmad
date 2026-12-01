---
title: "Madarik Al-Qira'a (مدارك القراءة) — Parent Portal UX System"
template: ux-system
label: "System UX Design"
version: 1.0.0
status: final
created: "2026-12-01"
updated: "2026-12-01"
companions:
  - DESIGN.md
  - EXPERIENCE.md
sources:
  - "docs/مدارك القراءة SRS امل .md"
  - "_bmad-output/prd-madarik-parent-portal/prd-madarik-parent-portal.md"
---

# Madarik Al-Qira'a (مدارك القراءة) — Parent Portal UX System

## Table of Contents

- [Design brief and foundation](#design-brief-and-foundation)
- [Visual identity and tokens](#visual-identity-and-tokens)
- [Information architecture](#information-architecture)
- [Component and state patterns](#component-and-state-patterns)
- [Interaction and accessibility](#interaction-and-accessibility)
- [Key system flows](#key-system-flows)
- [Artifacts and handoffs](#artifacts-and-handoffs)

## Design brief and foundation

System UX contract for the Madarik Al-Qira'a (مدارك القراءة) Arabic RTL web platform (`apps/frontend`, Next.js App Router + Tailwind CSS), derived strictly from [prd-madarik-parent-portal.md](../prd-madarik-parent-portal/prd-madarik-parent-portal.md) and [مدارك القراءة SRS امل .md](../../docs/مدارك%20القراءة%20SRS%20امل%20.md). Uses a Tailwind CSS delta posture.

- Visual tokens & component styling: [DESIGN.md](DESIGN.md)
- Information architecture, ASCII wireframes, 5-state patterns, & user flows: [EXPERIENCE.md](EXPERIENCE.md)

## Visual identity and tokens

Captured in [DESIGN.md](DESIGN.md): Arabic-first typography (`Cairo` headings, `Tajawal` UI/story prose), calm reading surfaces (`#F8FAFC` / `#FFFFFF`), primary `#1D4ED8`, badge accent `#D97706`, and semantic status tokens (`#16A34A` / `#D97706` / `#DC2626`).

## Information architecture

Captured in [EXPERIENCE.md#information-architecture](EXPERIENCE.md#information-architecture): Role-based route matrix for Visitor, Free Client, Parent, Child, and School Student; RTL Topbar (Child Switcher, Notifications Bell, Avatar + `badges_count`) and right-side collapsible Sidebar; max 1 stacked modal.

## Component and state patterns

Captured in [EXPERIENCE.md#screen-by-screen-wireframes-dirrtl](EXPERIENCE.md#screen-by-screen-wireframes-dirrtl) and [EXPERIENCE.md#global-ui-state-patterns-5-states-per-screen](EXPERIENCE.md#global-ui-state-patterns-5-states-per-screen): ASCII wireframes and field specs for all 15 Parent Portal screens (`P-18`–`P-32`) plus Auth/Public/Checkout screens, with explicit Empty, Loading, Error, Validation, and Unauthorized states.

## Interaction and accessibility

Captured in [EXPERIENCE.md#accessibility--microcopy-floor](EXPERIENCE.md#accessibility--microcopy-floor): `dir="rtl"` / `lang="ar"`, logical spacing properties, keyboard focus visibility, and exact SRS Arabic alert/toast microcopy.

## Key system flows

Captured in [EXPERIENCE.md#key-system-user-flows-exact-srs-rules](EXPERIENCE.md#key-system-user-flows-exact-srs-rules): Unified login & deactivation/reactivation (`UC-06`, `UC-09`), Moyasar checkout & early renewal (`UC-18`–`UC-20`), reading/quiz/auto-badge loop (`UC-24`, `UC-25`, `UC-25.1`), and 7-day/3-day/expiry 08:00 AM notifications (`UC-54`, `UC-55`).

## Artifacts and handoffs

No application code written. Ready for explicit user review and screen-by-screen approval before architecture (`bmad-agent-architect`) or slicing (`bmad-agent-po`).
