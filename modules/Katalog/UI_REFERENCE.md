# Katalog UI Reference Guide

This document provides a visual reference for the Katalog module's user interface implementation.

## Main Catalogue Page Layout

### Overall Structure

```
┌─────────────────────────────────────────────────────────┐
│  KATALOG                                                │
│  Task & Program Catalogue                              │
├─────────────────────────────────────────────────────────┤
│                                                         │
│  [🔍 Search tasks and programs...]  [🔽 Filters] [Sort▾]│
│                                                         │
├─────────────────────────────────────────────────────────┤
│  LEARNING PATHS                    Featured Programs    │
├─────────────────────────────────────────────────────────┤
│  ┌──────────┐  ┌──────────┐  ┌──────────┐            │
│  │  [📚]    │  │  [📚]    │  │  [📚]    │            │
│  │ Program  │  │ Program  │  │ Program  │            │
│  │ Title    │  │ Title    │  │ Title    │            │
│  │ ⭐⭐⭐⭐⭐ │  │ ⭐⭐⭐⭐☆ │  │ ⭐⭐⭐⭐⭐ │            │
│  │ 4-6 wks  │  │ 2-3 wks  │  │ 8-10 wks │            │
│  │ 15 tasks │  │ 10 tasks │  │ 20 tasks │            │
│  │ [Open][▶]│  │ [Open][▶]│  │ [Open][▶]│            │
│  └──────────┘  └──────────┘  └──────────┘            │
│                                                         │
├─────────────────────────────────────────────────────────┤
│  MOST REFERENCED TASKS             Frequently Reused    │
├─────────────────────────────────────────────────────────┤
│  ┌────────┐ ┌────────┐ ┌────────┐ ┌────────┐         │
│  │ 🔥 ×47 │ │ 🔥 ×35 │ │ 🔥 ×28 │ │ 🔥 ×21 │         │
│  │ Task   │ │ Task   │ │ Task   │ │ Task   │         │
│  │ Title  │ │ Title  │ │ Title  │ │ Title  │         │
│  │ ⭐⭐⭐⭐ │ │ ⭐⭐⭐⭐ │ │ ⭐⭐⭐☆ │ │ ⭐⭐⭐⭐ │         │
│  │ 2-4 hrs│ │ 1-2 hrs│ │ 3-5 hrs│ │ 1 hr   │         │
│  │[Open][▶]│ │[Open][▶]│ │[Open][▶]│ │[Open][▶]│         │
│  └────────┘ └────────┘ └────────┘ └────────┘         │
│                                                         │
├─────────────────────────────────────────────────────────┤
│  ALL TASKS                         Complete Catalogue   │
├─────────────────────────────────────────────────────────┤
│  ┌─────┐ ┌─────┐ ┌─────┐ ┌─────┐ ┌─────┐            │
│  │Task │ │Task │ │Task │ │Task │ │Task │            │
│  │ ⭐⭐⭐│ │ ⭐⭐⭐│ │ ⭐⭐☆│ │ ⭐⭐⭐│ │ ⭐⭐⭐│            │
│  │1-2hr│ │2-3hr│ │1 hr │ │4-5hr│ │30min│            │
│  │[▶]  │ │[▶]  │ │[▶]  │ │[▶]  │ │[▶]  │            │
│  └─────┘ └─────┘ └─────┘ └─────┘ └─────┘            │
│                                                         │
└─────────────────────────────────────────────────────────┘
```

## Tier 1: Program Cards (Large)

### Desktop View (350x250px equivalent)

```
┌──────────────────────────────────────────┐
│                                    [☆]   │ ← Bookmark (top-right)
│   ┌──────┐                              │
│   │  📚  │  ← Icon (64x64px)            │
│   └──────┘                              │
│                                          │
│   Example Program Name                  │ ← Title (18px bold)
│   ━━━━━━━━━━━━━━━━━━                    │
│                                          │
│   A comprehensive learning path for     │
│   mastering essential dev skills.       │ ← Description (14px, 2 lines)
│                                          │
│   ⭐⭐⭐⭐⭐ 4.5 (127)                    │ ← Star rating
│                                          │
│   🕐 4-6 weeks • 15 tasks • ✓ 127 comp. │ ← Metadata
│                                          │
│   ┌────────┐  ┌────────┐               │
│   │  Open  │  │ ▶ Play │               │ ← Action buttons
│   └────────┘  └────────┘               │
└──────────────────────────────────────────┘
```

### Mobile View (Full width, stacked)

```
┌───────────────────────────┐
│                      [☆]  │
│  ┌────┐                   │
│  │ 📚 │                   │
│  └────┘                   │
│                           │
│  Example Program          │
│                           │
│  Learning path for        │
│  mastering dev skills.    │
│                           │
│  ⭐⭐⭐⭐⭐ 4.5 (127)       │
│                           │
│  🕐 4-6 weeks             │
│  15 tasks                 │
│  ✓ 127 completions        │
│                           │
│  ┌───────────────────┐   │
│  │       Open        │   │
│  └───────────────────┘   │
│  ┌───────────────────┐   │
│  │     ▶ Play        │   │
│  └───────────────────┘   │
└───────────────────────────┘
```

## Tier 2: High-Convergence Task Cards (Medium)

### Desktop View (280x200px equivalent)

```
┌────────────────────────────────┐
│               [☆]              │
│  ┌──────┐                      │
│  │ 🔥×47│  ← Convergence badge │
│  └──────┘                      │
│                                │
│  Example Task Title            │ ← Title (16px)
│  ━━━━━━━━━━━━━━                │
│                                │
│  Brief task context...         │ ← Context (12px)
│                                │
│  ⭐⭐⭐⭐☆ 4.2 (85)             │ ← Star rating
│                                │
│  2-4 hours • ✓ 85 runs         │ ← Metadata
│                                │
│  ┌──────┐                      │
│  │ Open │                      │ ← Actions
│  └──────┘                      │
│  ┌──────┐                      │
│  │ ▶Play│                      │
│  └──────┘                      │
└────────────────────────────────┘
```

### Mobile View

```
┌──────────────────────┐
│                 [☆]  │
│  🔥 ×47              │
│                      │
│  Task Title          │
│                      │
│  Brief context...    │
│                      │
│  ⭐⭐⭐⭐☆ 4.2 (85)   │
│                      │
│  2-4 hours           │
│  ✓ 85 runs           │
│                      │
│  ┌────────────────┐ │
│  │      Open      │ │
│  └────────────────┘ │
│  ┌────────────────┐ │
│  │    ▶ Play      │ │
│  └────────────────┘ │
└──────────────────────┘
```

## Tier 3: Compact Task Cards (Small)

### Desktop View (240x180px equivalent)

```
┌──────────────────────┐
│                 [☆]  │
│                      │
│  Compact Task Name   │ ← Title (14px)
│  ━━━━━━━━━━━━        │
│                      │
│  Brief context...    │ ← Context (12px, 1 line)
│                      │
│  ⭐⭐⭐☆☆             │ ← Stars only
│                      │
│  1-2 hours           │
│  ✓ 23 runs           │ ← Metadata
│                      │
│  ┌──────┐  ┌───┐    │
│  │ Open │  │ ▶ │    │ ← Minimal actions
│  └──────┘  └───┘    │
└──────────────────────┘
```

## Star Rating Component

### Full Display (size="md")

```
⭐⭐⭐⭐⭐ 4.5 (127)
└──────┘   │    └── Total ratings
   Stars   └── Numeric rating
```

### Half Star Example

```
⭐⭐⭐⭐🌟  ← Half-filled star via gradient
```

### Size Variants

```
size="sm":  ⭐⭐⭐⭐☆ 4.0 (50)   ← 16px stars
size="md":  ⭐⭐⭐⭐☆ 4.0 (50)   ← 20px stars
size="lg":  ⭐⭐⭐⭐☆ 4.0 (50)   ← 24px stars
```

### Without Count

```
showCount="false":  ⭐⭐⭐⭐☆
```

## Search & Filter Bar

### Desktop View

```
┌────────────────────────────────────────────────────────┐
│  [🔍 Search tasks and programs...]  [🔽Filters] [Sort▾]│
│  └─────────────────────────────┘                       │
│        Full-width search             Controls          │
└────────────────────────────────────────────────────────┘
```

### Mobile View (Stacked)

```
┌──────────────────────────┐
│  [🔍 Search...]          │
│  └─────────────────────┘ │
│                          │
│  ┌──────────────────┐   │
│  │  🔽 Filters      │   │
│  └──────────────────┘   │
│                          │
│  ┌──────────────────┐   │
│  │  Sort ▾          │   │
│  └──────────────────┘   │
└──────────────────────────┘
```

## Sort Dropdown Options

```
┌─────────────────────────────┐
│ Relevance (default)         │
│ Rating (High to Low)     ▾  │ ← Selected
│ Rating (Low to High)        │
│ Most Completed              │
│ Duration (Shortest First)   │
│ Duration (Longest First)    │
│ Alphabetical (A-Z)          │
└─────────────────────────────┘
```

## Color Reference

### Light Mode
```
Background:     #FFFFFF (white)
Border:         #E5E7EB (gray-200)
Text Primary:   #111827 (gray-900)
Text Secondary: #6B7280 (gray-600)
Stars (filled): #FBBF24 (yellow-400)
Stars (empty):  #D1D5DB (gray-300)
Success:        #10B981 (green-600)
Indigo:         #4F46E5 (indigo-600)
Orange:         #F97316 (orange-600)
```

### Dark Mode
```
Background:     #1F2937 (gray-800)
Border:         #374151 (gray-700)
Text Primary:   #FFFFFF (white)
Text Secondary: #9CA3AF (gray-400)
Success:        #34D399 (green-400)
Indigo:         #818CF8 (indigo-400)
```

## Badges

### Convergence Badge
```
┌──────────┐
│ 🔥 ×47   │ ← Orange background, dark text
└──────────┘
Colors: bg-orange-100, text-orange-800 (light mode)
```

### Completion Badge
```
┌──────────────┐
│ ✓ 127 runs   │ ← Green text
└──────────────┘
Color: text-green-600 (light mode)
```

### Duration Badge
```
┌───────────┐
│ 🕐 4-6 wks│ ← Neutral colors
└───────────┘
```

## Responsive Grid Breakpoints

### Tier 1 (Programs)
```
Mobile (< 640px):     1 column   [██████]
Tablet (640-1024px):  2 columns  [███][███]
Desktop (> 1024px):   3 columns  [██][██][██]
```

### Tier 2 (High-Convergence)
```
Mobile:     1 column   [████]
Tablet:     2 columns  [██][██]
Desktop:    4 columns  [█][█][█][█]
```

### Tier 3 (All Tasks)
```
Mobile:     1 column   [███]
Tablet:     2 columns  [█][█]
Desktop:    5 columns  [█][█][█][█][█]
```

## Interaction States

### Hover Effects (Desktop Only)

```
Card:        shadow-sm → shadow-lg (lift effect)
Button:      opacity-100 → opacity-80
Bookmark:    gray-400 → yellow-400
Link:        underline on hover
```

### Active States

```
Bookmark Active:    ★ (filled gold)
Bookmark Inactive:  ☆ (outlined gray)
Button Pressed:     Scale 0.95 (subtle press)
```

### Focus States (Accessibility)

```
Inputs:   2px blue ring
Buttons:  2px ring matching color
Links:    Outline visible
```

## Touch Targets (Mobile)

```
Minimum Size: 44x44px

Buttons:      [════════════] 44px height minimum
Stars:        ⭐ 44px clickable area (even if visual smaller)
Bookmark:     [☆] 44x44px touch target
Search:       [═════] 48px height
```

## Typography Scale

```
Display:      32px / 2rem    (Page title)
Heading 1:    24px / 1.5rem  (Section headers)
Heading 2:    18px / 1.125rem (Card titles - large)
Heading 3:    16px / 1rem    (Card titles - medium)
Body:         14px / 0.875rem (Descriptions)
Small:        12px / 0.75rem  (Metadata)
Tiny:         11px / 0.6875rem (Badges)
```

## Spacing System

```
Card Padding:
  Mobile:   16px (p-4)
  Desktop:  24px (p-6)

Section Spacing:
  Mobile:   24px (space-y-6)
  Desktop:  32px (space-y-8)

Element Gaps:
  Tight:    4px (gap-1)
  Normal:   8px (gap-2)
  Relaxed:  16px (gap-4)
```

## Animation Timing

```
Transitions:  150ms ease-in-out (default)
Hover:        200ms ease
Loading:      300ms fade-in
Page Change:  250ms slide
```

## Accessibility Features

✓ ARIA labels for star ratings
✓ Semantic HTML structure
✓ Keyboard navigation support
✓ Focus visible on all interactive elements
✓ Touch targets meet minimum size
✓ Color contrast ratios meet WCAG AA
✓ Screen reader friendly
✓ Dark mode support

---

This UI reference guide documents the complete visual implementation of the Katalog module's interface as specified in the requirements.
