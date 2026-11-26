---
name: Executive Precision
colors:
  surface: '#f8f9ff'
  surface-dim: '#cbdbf5'
  surface-bright: '#f8f9ff'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#eff4ff'
  surface-container: '#e5eeff'
  surface-container-high: '#dce9ff'
  surface-container-highest: '#d3e4fe'
  on-surface: '#0b1c30'
  on-surface-variant: '#434655'
  inverse-surface: '#213145'
  inverse-on-surface: '#eaf1ff'
  outline: '#737686'
  outline-variant: '#c3c6d7'
  surface-tint: '#0053db'
  primary: '#004ac6'
  on-primary: '#ffffff'
  primary-container: '#2563eb'
  on-primary-container: '#eeefff'
  inverse-primary: '#b4c5ff'
  secondary: '#006c49'
  on-secondary: '#ffffff'
  secondary-container: '#6cf8bb'
  on-secondary-container: '#00714d'
  tertiary: '#ac0031'
  on-tertiary: '#ffffff'
  tertiary-container: '#d71142'
  on-tertiary-container: '#ffecec'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#dbe1ff'
  primary-fixed-dim: '#b4c5ff'
  on-primary-fixed: '#00174b'
  on-primary-fixed-variant: '#003ea8'
  secondary-fixed: '#6ffbbe'
  secondary-fixed-dim: '#4edea3'
  on-secondary-fixed: '#002113'
  on-secondary-fixed-variant: '#005236'
  tertiary-fixed: '#ffdada'
  tertiary-fixed-dim: '#ffb3b6'
  on-tertiary-fixed: '#40000c'
  on-tertiary-fixed-variant: '#920028'
  background: '#f8f9ff'
  on-background: '#0b1c30'
  surface-variant: '#d3e4fe'
typography:
  display-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 36px
    fontWeight: '700'
    lineHeight: 44px
    letterSpacing: -0.02em
  display-lg-mobile:
    fontFamily: Plus Jakarta Sans
    fontSize: 28px
    fontWeight: '700'
    lineHeight: 36px
    letterSpacing: -0.015em
  headline-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 24px
    fontWeight: '600'
    lineHeight: 32px
    letterSpacing: -0.015em
  headline-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 20px
    fontWeight: '600'
    lineHeight: 28px
    letterSpacing: -0.01em
  headline-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 16px
    fontWeight: '600'
    lineHeight: 24px
    letterSpacing: -0.005em
  body-lg:
    fontFamily: Inter
    fontSize: 16px
    fontWeight: '400'
    lineHeight: 24px
  body-md:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '400'
    lineHeight: 20px
  body-sm:
    fontFamily: Inter
    fontSize: 12px
    fontWeight: '400'
    lineHeight: 16px
  label-md:
    fontFamily: Inter
    fontSize: 13px
    fontWeight: '600'
    lineHeight: 16px
    letterSpacing: 0.01em
  label-sm:
    fontFamily: Inter
    fontSize: 11px
    fontWeight: '600'
    lineHeight: 14px
    letterSpacing: 0.03em
  metric-num-lg:
    fontFamily: Inter
    fontSize: 30px
    fontWeight: '600'
    lineHeight: 36px
    letterSpacing: -0.02em
  metric-num-md:
    fontFamily: Inter
    fontSize: 20px
    fontWeight: '600'
    lineHeight: 28px
    letterSpacing: -0.01em
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  gutter: 1.5rem
  gutter-sm: 1rem
  margin: 2rem
  margin-mobile: 1rem
  space-2xs: 0.25rem
  space-xs: 0.5rem
  space-sm: 0.75rem
  space-md: 1rem
  space-lg: 1.5rem
  space-xl: 2rem
  space-2xl: 3rem
---

## Brand & Style
The design system embodies modern executive efficiency, clarity, and institutional trust. Tailored for enterprise financial officers, portfolio managers, and operations leaders, the interface eliminates cognitive friction across dense informational workspaces.

The visual style blends **Corporate Modern** with **Technical Precision**:
- Razor-sharp structural alignment with low-noise visual framing.
- Elevated tabular clarity using subtle column rhythms, fixed-width metrics, and purposeful typographic hierarchy.
- Confident, deliberate use of semantic accents against calm slate-gray and alabaster surfaces, ensuring actionable data immediately cuts through administrative density.

## Colors
The palette balances institutional neutrality with immediate semantic legibility.

- **Primary Interactive (#2563EB):** Reserved strictly for primary calls-to-action, active selection indicators, tab highlights, and primary interactive links.
- **Positive Semantic (#10B981 / #059669):** Dedicated to revenue indicators, upward trending deltas, successful transaction statuses, and positive margin metrics.
- **Negative / Alert Semantic (#E11D48 / #EF4444):** Governs expenditure anomalies, liabilities, loss margins, system critical states, and destructive confirmations.
- **Neutral Core:** Built on a continuum of slate grays:
  - Base canvas: `#F8FAFC` (Slate 50)
  - Card/Container surface: `#FFFFFF`
  - High-density border/divider: `#E2E8F0` (Slate 200)
  - Interactive/Subtle focus border: `#CBD5E1` (Slate 300)
  - Secondary/Caption typography: `#64748B` (Slate 500)
  - Body/Data typography: `#334155` (Slate 700)
  - Headings/Core metrics typography: `#0F172A` (Slate 900)

Never apply semantic greens or roses decoratively; their visual weight must signify financial performance or status change.

## Typography
Typographic discipline maintains legibility across wide, multi-column dashboard tables and dense widget layouts.

- **Primary Metrics & Headers (Plus Jakarta Sans):** Introduces a modern, structured visual authority to page titles, high-level balance overviews, and card headers.
- **Workhorse Data & UI Body (Inter):** Leveraged for high-frequency scan environments: tabular records, field inputs, dropdowns, and form labels.
- **Tabular Figures Rule:** All metric displays, balance calculations, and table cell numbers must enforce `font-feature-settings: "tnum" 1` (tabular numerals) to maintain vertical alignment down column stacks.
- **Case Conventions:** Status badges, micro-table column headers, and delta comparisons use uppercase or small-caps styling (`label-sm`) with tracking (+0.03em) to separate labels from variable cell data.

## Layout & Spacing
The layout adheres to an 8-point rhythmic grid (with a 4-point micro-step for compact metadata tags and table cell paddings).

- **Grid Architecture:** 12-column responsive fluid grid inside a 1440px maximum content shell.
  - Desktop (>1024px): 12 columns, 24px (`gutter`) gutters, 32px (`margin`) outer margins.
  - Tablet (768px - 1023px): 8 columns, 16px (`gutter-sm`) gutters, 24px outer margins.
  - Mobile (<768px): 4 columns, 12px gutters, 16px (`margin-mobile`) outer margins. Reflow multi-column stat rows to stacked scrollable cards.
- **Density Philosophy:** Data displays balance compact horizontal density (to prevent table scroll fatigue) with generous vertical margins between distinct functional zones (e.g., global metrics vs. analytical transaction feeds).

## Elevation & Depth
Depth is created through structured perimeter boundaries and subtle ambient light simulation rather than dramatic drop shadows.

- **Surface Levels:**
  - `Level 0` (App Backdrop): Flat `#F8FAFC`.
  - `Level 1` (Dashboard Cards, Tables, Toolbars): White `#FFFFFF` with a crisp 1px perimeter border of `#E2E8F0` and an ultra-diffused shadow: `0 1px 3px 0 rgba(15, 23, 42, 0.04), 0 1px 2px -1px rgba(15, 23, 42, 0.02)`.
  - `Level 2` (Hovered Interactive Cards, Metric Focus Panels): White `#FFFFFF`, border `#CBD5E1`, elevated shadow: `0 4px 6px -1px rgba(15, 23, 42, 0.06), 0 2px 4px -2px rgba(15, 23, 42, 0.04)`.
  - `Level 3` (Flyout Drawers, Context Popovers, Filter Menus): White `#FFFFFF`, border `#CBD5E1`, shadow: `0 10px 15px -3px rgba(15, 23, 42, 0.08), 0 4px 6px -4px rgba(15, 23, 42, 0.03)`.
  - `Level 4` (Modal Dialogs): White `#FFFFFF`, shadow: `0 20px 25px -5px rgba(15, 23, 42, 0.1), 0 8px 10px -6px rgba(15, 23, 42, 0.04)`.

## Shapes
A balanced geometric approach (0.5rem base radius) avoids the severe edge of hard-line industrial tools while remaining firmly structured and professional.

- **Standard Elements (0.5rem / 8px):** Primary buttons, input controls, metric summary cards, and dropdown containers.
- **Large Panels & Modals (1rem / 16px):** Dialog windows, major content cards, and analytics chart panels.
- **Badges, Filter Pills, and Avatars:** Fully rounded pill shapes (`9999px`) provide contrast against rectangular cards and grid lines.

## Components

### Buttons
- **Primary:** Solid `#2563EB` fill, white `#FFFFFF` text, subtle inner top-highlight. Hover: `#1D4ED8`. Active: `#1E40AF`.
- **Secondary:** White `#FFFFFF` fill, `#334155` text, 1px border of `#CBD5E1`. Hover: `#F8FAFC` background with `#0F172A` text.
- **Destructive:** Solid `#E11D48` fill, white text. Hover: `#BE123C`.
- **Ghost/Tertiary:** Transparent background, `#64748B` text. Hover: `#F1F5F9` background, `#0F172A` text.
- **Padding:** 8px 16px for standard; 6px 12px for compact/table-embedded actions.

### Badges & Category Tags
- **Success / Inflow:** Soft green background (`#ECFDF5`), bold emerald text (`#047857`), 1px border (`#A7F3D0`).
- **Warning / Pending:** Amber tint (`#FFFBEB`), deep amber text (`#B45309`), 1px border (`#FDE68A`).
- **Critical / Outflow:** Rose tint (`#FFF1F2`), rich rose text (`#BE123C`), 1px border (`#FECDD3`).
- **Neutral / Meta:** Slate tint (`#F1F5F9`), slate text (`#475569`), 1px border (`#E2E8F0`).
- **Form:** Pill geometry (`roundedness: 9999px`), 2px 8px padding, `label-sm` font token.

### Data Tables
- **Header:** Background `#F8FAFC`, uppercase `label-sm` typography in `#64748B`, bottom border 1px solid `#CBD5E1`. Height: 40px.
- **Row:** Height 48px to 56px. Hover state applies `#F8FAFC`. Bottom cell border 1px solid `#E2E8F0`.
- **Numeric Columns:** Right-aligned, Inter tabular numerals, accompanied by micro trending chevrons (up/down green/rose).
- **Selection State:** Row background `#EFF6FF` with a 2px left border accent in `#2563EB`.

### Form Inputs & Filters
- **Default:** Height 40px, white background, 1px border `#CBD5E1`, text `#0F172A`, placeholder `#94A3B8`.
- **Focus:** 1px border `#2563EB` with an ambient focus ring: `0 0 0 3px rgba(37, 99, 235, 0.15)`.
- **Validation Error:** 1px border `#E11D48`, ambient ring: `0 0 0 3px rgba(225, 29, 72, 0.15)`.

### Cards & KPI Tiles
- **Layout:** Header zone with secondary title and contextual badge, followed by prominent `metric-num-lg` display, concluding with inline delta indicators (e.g., `+12.4% vs last month`).
- **Borders:** Consistent 1px solid `#E2E8F0` on white surface.