# Nexus Lite — Design System

Version: 2.1
Scope: Light mode only. Student-built Laravel PM app (assignment sections A–G).
Rule: no color, spacing, radius, or shadow outside this file.

## 1.1 Color tokens

### Neutrals
| Token           | Hex     | Use                            |
|-----------------|---------|--------------------------------|
| bg-page         | #F9FAFB | page background                |
| surface         | #FFFFFF | cards, modals, inputs          |
| surface-subtle  | #F3F4F6 | secondary containers, chips    |
| border          | #E5E7EB | card and input borders         |
| border-strong   | #D1D5DB | hover borders, dashed borders  |
| text-primary    | #111827 | headings, body                 |
| text-secondary  | #6B7280 | labels, helper text            |
| text-muted      | #9CA3AF | placeholders, disabled text    |

### Brand
| Token            | Hex     | Use                              |
|------------------|---------|----------------------------------|
| primary          | #2563EB | primary actions, active nav      |
| primary-hover    | #1D4ED8 | primary hover                    |
| primary-subtle   | #EFF6FF | primary tint bg                  |
| teal             | #0284C7 | secondary accent (Lite, Story)   |
| teal-subtle      | #E0F2FE | teal tint bg                     |

### Semantic
| Token           | Hex     | Subtle bg | Use                     |
|-----------------|---------|-----------|-------------------------|
| success         | #15803D | #DCFCE7   | Active, pass, saved     |
| warning         | #CA8A04 | #FEF9C3   | at-limit, S2, medium    |
| danger          | #DC2626 | #FEE2E2   | S1, over-limit, blocked |

## 1.2 Derived text-on-subtle tokens

Base tokens above are for fills and borders. For 12–14px text on subtle
backgrounds, four derivations are added to reach WCAG AA (4.5:1):

| Derived token  | Hex     | On subtle bg | Ratio |
|----------------|---------|--------------|-------|
| warning-text   | #854D0E | #FEF9C3      | 6.3   |
| danger-text    | #B91C1C | #FEE2E2      | 5.3   |
| teal-text      | #0369A1 | #E0F2FE      | 5.1   |
| neutral-text   | #4B5563 | #F3F4F6      | 6.8   |

Pass at base: primary #2563EB on #EFF6FF (4.7) · success #15803D on #DCFCE7 (4.5).

## 1.3 Solid surfaces — text color rules

| Solid fill       | Text      | Ratio | Note                          |
|------------------|-----------|-------|-------------------------------|
| primary #2563EB  | #FFFFFF   | 5.1   | buttons, links                |
| teal #0284C7     | #FFFFFF   | 4.0   | AA large only — use #0369A1 solid (5.8) for labels < 18px |
| success #15803D  | #FFFFFF   | 4.9   |                               |
| warning #CA8A04  | #111827   | 6.3   | NEVER white text (2.8)        |
| danger  #DC2626  | #FFFFFF   | 4.9   |                               |

## 1.4 Pill mappings

### Profile
| Profile  | bg        | text        | border  |
|----------|-----------|-------------|---------|
| Formal   | #EFF6FF   | #2563EB     | #BFDBFE |
| Lite     | #E0F2FE   | #0369A1     | #BAE6FD |
| Standard | #F3F4F6   | #4B5563     | #E5E7EB |

### Status
| Status    | bg      | text    |
|-----------|---------|---------|
| Draft     | #F3F4F6 | #4B5563 |
| Active    | #DCFCE7 | #15803D |
| Completed | #F3F4F6 | #4B5563 (muted, read-only) |

### Criticality
| Level  | bg      | text    |
|--------|---------|---------|
| low    | #F3F4F6 | #4B5563 |
| medium | #FEF9C3 | #854D0E |
| high   | #FEE2E2 | #B91C1C |

### Severity
| Severity | bg      | text    | note                  |
|----------|---------|---------|-----------------------|
| S1       | #DC2626 | #FFFFFF | solid, highest        |
| S2       | #FEF9C3 | #854D0E |                       |
| S3       | #F3F4F6 | #4B5563 |                       |
| S4       | #F3F4F6 | #4B5563 |                       |

### Type
| Type  | bg      | text    |
|-------|---------|---------|
| Epic  | #EFF6FF | #2563EB |
| Story | #E0F2FE | #0369A1 |
| Task  | #F3F4F6 | #4B5563 |
| Bug   | #FEE2E2 | #B91C1C |
| Needs triage | #F3F4F6 | #4B5563, dashed 1px #D1D5DB |

### Board state chips
| Chip           | bg      | text    | border  |
|----------------|---------|---------|---------|
| WIP under      | #F3F4F6 | #4B5563 | —       |
| WIP at limit   | #FEF9C3 | #854D0E | —       |
| WIP over limit | #DC2626 | #FFFFFF | — (label "OVER LIMIT") |
| Blocked pill   | #FEE2E2 | #B91C1C | #FECACA |
| Reopened chip  | #FEF9C3 | #854D0E | —       |

### Toasts
| Type    | bg      | text    |
|---------|---------|---------|
| success | #15803D | #FFFFFF |
| warning | #CA8A04 | #111827 |
| danger  | #DC2626 | #FFFFFF |
| info    | #2563EB | #FFFFFF |

### Risk heatmap bands (extension G1)
| Band   | Score | bg      | text    |
|--------|-------|---------|---------|
| Low    | 1–6   | #F3F4F6 | #4B5563 |
| Medium | 7–14  | #FEF9C3 | #854D0E |
| High   | 15–25 | #FEE2E2 | #B91C1C |

## 1.5 Typography

Font: Inter (fallback system-ui). No other font.

| Role             | Size | Weight | Color           |
|------------------|------|--------|-----------------|
| Page title       | 24   | 600    | text-primary    |
| Section heading  | 16   | 600    | text-primary    |
| Body             | 14   | 400    | text-primary    |
| Body secondary   | 14   | 400    | text-secondary  |
| Metadata         | 12   | 500    | text-secondary, uppercase, 0.04em tracking |
| Task key         | 12   | 500    | text-secondary, monospace (JetBrains Mono / ui-monospace) |
| Helper           | 12   | 400    | text-secondary  |

## 1.6 Spacing

8px grid: 4, 8, 12, 16, 20, 24, 32, 40, 48.
Page margin 32 · section gap 24 · card padding 20 · field gap 12.

## 1.7 Radius

| Token | Value | Use              |
|-------|-------|------------------|
| sm    | 4px   | chips, badges    |
| md    | 6px   | inputs, buttons  |
| lg    | 8px   | cards, modals    |
| full  | 999px | avatars, dots    |

## 1.8 Shadow

| Token | Value                             |
|-------|-----------------------------------|
| sm    | 0 1px 2px rgba(17,24,39,.06)      |
| md    | 0 4px 12px rgba(17,24,39,.08)     |
| lg    | 0 12px 32px rgba(17,24,39,.10)    |

## 1.9 Motion

Hover 150ms ease · modal enter 200ms ease · toast enter 180ms ease.
No decorative animation. Respect prefers-reduced-motion.

## 1.10 Focus

2px #2563EB solid, 2px offset, on all interactive controls.
On primary buttons: 2px #FFFFFF inner ring + 2px #1D4ED8 outer ring.

## 1.11 Disabled

Default: bg #F3F4F6, text #9CA3AF, border #E5E7EB, cursor not-allowed.
Primary: bg #93C5FD, text #FFFFFF.
Role-gated controls use the disabled style + tooltip
(bg #111827, text #FFFFFF, 6px radius, 12px Inter) naming the allowed role.

## 1.12 Selection

Text select and table row select: bg #EFF6FF, text #111827.

## 1.13 Density

Table row 48px · list row 40px · card min-height 24px + 20px padding.
No illustrations beyond 16px line icons. Empty states are text + one CTA.

## 1.14 Hard rules

- Light mode only. No dark mode.
- No color outside this file.
- No gradients except the profile-suggestion card
  (#EFF6FF → #E0F2FE at 6% opacity, top-left to bottom-right).
- No more than one primary button per screen region.
- Charts only where the extension requires them (G3).
- Primary #2563EB and teal #0284C7 sit next to each other on the blue
  ramp. Never place a Formal pill and a Lite pill adjacent without a text
  label or icon; never rely on hue alone to distinguish them.
- Profile pill rule: Lite and Standard MUST look different (teal text
  #0369A1 on #E0F2FE vs neutral #4B5563 on #F3F4F6). Never merge them.