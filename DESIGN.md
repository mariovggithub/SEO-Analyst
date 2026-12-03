---
name: SEO Analyst
description: Editorial Crawl Instrument — internal SEO audit workbench and username-authenticated workspace
colors:
  mineral-emerald: "#0F5C4D"
  mineral-emerald-deep: "#0B4A3E"
  emerald-signal: "#10B981"
  emerald-mint: "#5EEAD4"
  obsidian-instrument: "#0E221D"
  obsidian-deep: "#070C0B"
  stone-canvas: "#F5F6F3"
  stone-muted: "#ECEFE9"
  ink-primary: "#111715"
  ink-muted: "#52605B"
  hairline-border: "#D4DBD6"
  dark-canvas: "#0B100F"
  dark-surface: "#121A18"
  dark-ink: "#ECF1EE"
typography:
  display:
    fontFamily: "Manrope, Instrument Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "2.25rem"
    fontWeight: 600
    lineHeight: 1.18
    letterSpacing: "-0.025em"
  headline:
    fontFamily: "Manrope, Instrument Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.625rem"
    fontWeight: 600
    lineHeight: 1.25
    letterSpacing: "-0.02em"
  body:
    fontFamily: "Manrope, Instrument Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 400
    lineHeight: 1.5
    letterSpacing: "0em"
  mono:
    fontFamily: "JetBrains Mono, ui-monospace, SFMono-Regular, monospace"
    fontSize: "0.75rem"
    fontWeight: 500
    lineHeight: 1.4
    letterSpacing: "0em"
rounded:
  sm: "8px"
  md: "12px"
  full: "9999px"
spacing:
  sm: "8px"
  md: "16px"
  lg: "24px"
  xl: "40px"
components:
  button-primary:
    backgroundColor: "{colors.mineral-emerald}"
    textColor: "#FFFFFF"
    rounded: "{rounded.md}"
    height: "44px"
    padding: "0 16px"
  button-primary-hover:
    backgroundColor: "{colors.mineral-emerald-deep}"
  input-field:
    backgroundColor: "#FFFFFF"
    textColor: "{colors.ink-primary}"
    rounded: "{rounded.md}"
    height: "44px"
    padding: "0 14px 0 40px"
---

# Design System: SEO Analyst

## Overview

**Creative North Star: "The Editorial Crawl Instrument"**

SEO Analyst pairs a daylight stone-ivory operating surface with a deep mineral-obsidian telemetry rail. Built for internal SEO analysts evaluating competitor and prospect sites, the interface replaces ornamental SaaS chrome with hairline dividers, tabular measurement readouts, and direct operational clarity across light and dark ambient conditions.

**Key Characteristics:**
- Asymmetrical two-zone authentication architecture separating operational context from focused credential entry.
- Zero decorative gradients, zero one-sided border accents, and zero eyebrow kickers above headings.
- Strict separation between UI prose (`Manrope`) and tabular telemetry/countdown values (`JetBrains Mono`).

## Colors

A restrained daylight neutral palette anchored by a single committed Mineral Emerald signal accent and paired with a deep obsidian instrument rail.

### Primary
- **Mineral Emerald** (`#0F5C4D`): Primary authentication submit CTA, active focus rings, caret color, and security indicator icon in light mode; shifts to **Emerald Signal** (`#10B981`) in dark mode for crisp contrast.
- **Mineral Emerald Deep** (`#0B4A3E`): Hover and active state on primary actions in light mode.
- **Emerald Mint** (`#5EEAD4`): Instrument telemetry highlights, icon accents, and scan-rule beam inside the dark obsidian telemetry rail.

### Neutral
- **Stone Canvas** (`#F5F6F3`): Primary light-mode background field for the credential surface.
- **Stone Muted** (`#ECEFE9`): Calm security-notice container fill at rest.
- **Obsidian Instrument** (`#0E221D`): Desktop left telemetry rail field in light mode (`#070C0B` in dark mode).
- **Ink Primary** (`#111715`): Primary headings and input text in light mode (`#ECF1EE` in dark mode).
- **Ink Muted** (`#52605B`): Helper text and descriptive body copy (`#96A8A2` in dark mode).
- **Hairline Border** (`#D4DBD6`): Full 1px structural borders on inputs and controls (`#24322E` in dark mode).

### Named Rules
**The Committed Field Rule.** Color commits at region scale (`#0E221D` instrument rail vs. `#F5F6F3` credential canvas) rather than scattering accent pills across a grey backdrop.

## Typography

**Display & Body Font:** `Manrope` (with `Instrument Sans`, system sans fallback)
**Label/Mono Font:** `JetBrains Mono` (with `ui-monospace` fallback)

**Character:** Clean geometric precision with open apertures for high-legibility form labels, paired with `JetBrains Mono` strictly reserved for real measurements, scores, and countdown timers.

### Hierarchy
- **Display** (`600`, `1.875rem`–`2.25rem`, `line-height: 1.18`, `letter-spacing: -0.025em`): Left-panel operational thesis statement.
- **Headline** (`600`, `1.5rem`–`1.625rem`, `line-height: 1.25`, `letter-spacing: -0.02em`): Credential form `<h1>` heading.
- **Body** (`400`, `0.875rem`–`0.9375rem`, `line-height: 1.5`): Form instructions, alerts, and module descriptions.
- **Mono** (`500`, `0.75rem`, `font-variant-numeric: tabular-nums`): Session timeout badges (`15:00`), cooldown countdowns (`00:59`), and audit scores (`94 / 100`).

### Named Rules
**The Honest Mono Rule.** Monospace typography appears only on numeric telemetry, timers, and security tokens—never as decorative eyebrow labels.

## Layout

Desktop (`>= 1024px`) divides the full `100dvh` viewport into an asymmetrical `1.12fr / 0.88fr` grid: the left rail presents the brand mark, operational thesis, and four-row audit telemetry ledger, while the right column centers a `390px` max-width credential panel. On mobile (`< 1024px`), the telemetry rail collapses cleanly so the compact brand header, theme switch, and login form fit directly in the first viewport.

## Elevation & Depth

Surfaces are flat by default; depth comes from background contrast between the `#0E221D` instrument rail and `#F5F6F3` workspace canvas plus crisp `1px` full-perimeter borders (`#D4DBD6` / `#22453C`). No ambient drop shadows or hard offset shadows are used at rest.

### Named Rules
**The Full-Border Rule.** Containers declare elevation once via a continuous `1px` perimeter border; one-sided accent bars and ghost-card double shadows are omitted.

## Shapes

Controls and inputs share a disciplined `12px` (`0.75rem`) radius for tactile form fields and primary buttons, `8px` (`0.5rem`) for compact icon badges and theme toggles, and `9999px` pill geometry strictly for small status indicators (`Idle Timeout 15:00`).

## Components

### Buttons
- **Shape:** `12px` radius (`rounded-xl`), `44px` (`h-11`) touch-friendly height.
- **Primary:** Full-width `#0F5C4D` background with white `600`-weight label (`#10B981` with `#051B14` ink in dark mode).
- **Hover / Focus:** Transitions smoothly to `#0B4A3E` (`#34D399` in dark mode) with a `3px` emerald focus ring (`focus-visible:ring-3`).

### Inputs / Fields
- **Style:** `44px` height, `1px` border (`#D4DBD6`), crisp white surface (`#121A18` in dark mode), `12px` radius, leading `16px` Lucide icon at `left-3.5`.
- **Focus:** Border shifts to `#0F5C4D` with `3px` translucent emerald ring and matched `caret-color`.
- **Error / Disabled:** Validation errors render directly below the field via `InputError`; disabled inputs drop to `60%` opacity during rate-limit cooldown or submission.

### Telemetry Ledger (Signature Component)
A `1px`-bordered `12px`-radius four-row operational table (`#112721` fill, `#22453C` hairline dividers) displaying SEO Analyst's four core modules with tabular readouts and a hairline horizontal scan-rule (`prefers-reduced-motion` compliant).

## Do's and Don'ts

### Do:
- **Do** keep `tabular-nums` on every countdown timer (`00:59`, `15:00`) and telemetry metric (`94 / 100`).
- **Do** pair every light-mode surface token with an explicit `.dark` counterpart.
- **Do** let `<h1>` headings stand directly without eyebrow kickers above them.

### Don't:
- **Don't** add eyebrow/kicker labels above headings, gradient text, or one-sided border stripes.
- **Don't** reintroduce Laravel starter-kit logos, social/Google login buttons, Passkeys, or Remember Me toggles on the login gate.
- **Don't** render untrusted HTML with `v-html`; rely on Vue template escaping.
