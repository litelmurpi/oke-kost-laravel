# OkeKost × Corbel Design System (`DESIGN.md`)

**Version:** 1.0  
**Default Palette:** `pastel` (Light)  
**Supported Modes:** 4 Palettes (`pastel`, `mono`, `ocean`, `sage`) × 2 Themes (`light`, `dark`)  
**Tech Stack:** Laravel 13, Blade Components, Tailwind CSS v4, Alpine.js, local Fontsource (`Urbanist Variable`, `DM Sans Variable`)  
**Master Design File:** `design/okekost-corbel-design-system.figcraft` (5 pages, 40 multi-mode Variables, real Component Sets & Variants)

---

## 1. Visual Language & Core Principles

1. **Ambient Mesh + Frosted Glass Hierarchy**: Every page rests on a subtle 3-orb ambient mesh canvas (`.cb-mesh`, disabled under `prefers-reduced-motion`). Primary content lives on translucent glass panes (`.cb-pane`, `22px` radius, hairline inner rim `inset 0 0 0 1px var(--cb-rim)`), while overlays and drawers elevate onto opaque floating surfaces (`.cb-float`, `28px` radius).
2. **Solid Accent Tiles Re-Map Local Tokens**: The 4 KPI tiles (`.cb-tile.cb-sky`, `.cb-mint`, `.cb-lemon`, `.cb-coral`) and dark hero card (`.cb-ocean`) override internal semantic tokens (`--cb-text`, `--cb-muted`, `--cb-line-2`, `--cb-primary`) so all typography, mini-charts, and borders keep accessible contrast across all 4 palettes (including inverted ink on `mono` Light `cb-sky`).
3. **Invariant Semantic Status**: Status meanings never shift with palette changes — Lunas/Up (`--cb-up`), Menunggu Cek/Warn (`--cb-warn`), Telat/Down (`--cb-down`), Diproses/Sea (`--cb-sea`).
4. **Tabular Precision**: All currency, room numbers, percentages, and meter readings enforce `font-variant-numeric: tabular-nums`.

---

## 2. Token Architecture (`resources/css/app.css`)

Theme and palette are controlled on `<html>` via:
- `data-theme="light" | "dark"` (synchronized with `.dark` class for Tailwind `dark:` variant)
- `data-palette="pastel" | "mono" | "ocean" | "sage"` (defaults to `pastel`)

Persisted in `localStorage`:
- `okekost-theme` (`"light"` | `"dark"`)
- `okekost-palette` (`"pastel"` | `"mono"` | `"ocean"` | `"sage"`)

### Palette Matrix (Light Mode)

| Token | `pastel` (Default) | `mono` | `sage` | `ocean` |
| :--- | :--- | :--- | :--- | :--- |
| `--cb-bg` | `#e6ecef` | `#efefed` | `#e9ebe4` | `#e4ebf0` |
| `--cb-primary` | `#2a6f9a` | `#121212` | `#2f6b4f` | `#2a6f9a` |
| `--cb-pill` | `#14202a` | `#121212` | `#14202a` | `#14202a` |
| `--cb-sky` | `#a9d2f1` | `#121212` | `#bfe0c4` | `#9fcbef` |
| `--cb-mint` | `#a7e1ca` | `#ffffff` | `#a9dcc6` | `#9fdce0` |
| `--cb-lemon` | `#f1e08f` | `#e2e2de` | `#ece2a8` | `#cfe3f5` |
| `--cb-coral` | `#f6b4a3` | `#d2d2cd` | `#e9c9a7` | `#8fc6d6` |
| `--cb-ocean` | `#1f4d6a` | `#121212` | `#234a3a` | `#173f5f` |

### Legacy Alias Mapping
All existing OkeKost CSS variables (`--bg`, `--surface`, `--surface-sunken`, `--border`, `--text`, `--text-2`, `--text-3`, `--accent`, `--late`, `--pending`, `--info`, `--ok`) alias directly to `--cb-*` so every existing subpage automatically adapts to all 4 palettes and Light/Dark mode.

---

## 3. Typography & Radii (Unified 2-Font · Zero Mono)

| Role | Font | Size / Line-Height | Weight | Tracking |
| :--- | :--- | :--- | :--- | :--- |
| Display / Page Title | Urbanist Variable | `28px–36px` / `1.04` | `700` | `-0.025em` |
| KPI Figure & Big Numbers | Urbanist Variable | `26px` (`22px` mobile) / `1.1` | `700` | `-0.025em` |
| Section & Card Heading | Urbanist Variable | `15px–18px` / `1.22` | `650–700` | `-0.02em` |
| Body & Form Controls | DM Sans Variable | `14px–15px` / `1.45` | `500` | `0` |
| Meta / Caption / Badges | DM Sans Variable | `11.5px–12.5px` / `1.4` | `500–600` | `0` |
| Codes / Invoices / Rekening / Meter | DM Sans Variable (tabular-nums) | `12px–20px` | `600–700` | `+0.04em` |

- **Radii:** Input `14px` · Popover `20px` · Glass Pane & KPI Tile `22px` · Floating Sheet `28px` · Buttons, Pills, Dock, Badges, Toasts `999px`.

---

## 4. Blade Component Library (`resources/views/components/`)

| Component | Blade Tag | Purpose |
| :--- | :--- | :--- |
| App Shell & Mesh | `<x-layouts.app>` | Anti-FOUC theme/palette init, 3-orb `.cb-mesh`, responsive shell |
| Floating Dark Dock | `<x-tab-bar>` | Left vertical dark dock (`lg+`) / bottom floating pill dock (`< lg`) with Theme & Palette switcher |
| Segmented Control | `<x-segmented>` | Sliding pill filter tabs (Alpine.js) |
| Status Dot | `<x-status-dot>` | Corbel status indicator (`lunas`, `dicek`, `telat`, `belum`, `diproses`) |
| Floating Side Sheet | `<x-sheet>` | `28px`-radius right-aligned drawer with backdrop blur & `Esc` dismiss |
| Palette Picker | `<x-palette-picker>` | 4-palette swatch selector (`pastel`, `mono`, `ocean`, `sage`) + Light/Dark toggle |
| KPI Tile | `<x-kpi-tile>` | Colored Corbel tile (`sky`, `mint`, `lemon`, `coral`) with delta pill, mini chart (`mini-bars`, `sparkline`, `ring`, `equaliser`), & footer link |
| Hero Gauge Card | `<x-gauge-hero>` | `.cb-ocean` dark hero with 31 radial tick marks, semi-circular gradient arc + knob, score readout, & commentary |
| Monthly Bar Chart | `<x-bar-chart>` | Hatched bars (`.cb-hatch`), dashed avg line + `avg` badge, gliding gradient lens bar (`.cb-lens`) + dark tooltip (`.cb-tip`) |
| Interactive Donut | `<x-donut-chart>` | Side-by-side legend + segmented gap ring with hover dim/focus & center percentage |
| Glass Card & Lists | `<x-card>`, `<x-list>`, `<x-list-row>` | Frosted glass panes and interactive list items |
| OkeKost Domain | `shared/invoice-receipt`, `.oke-ticket`, `.oke-meter-window`, `shared/bank-card` | Domain-specific cards harmonized to Corbel surfaces |

---

## 5. Full App Rollout Mapping

- **Auth (`/masuk`, `/daftar`, `/aktivasi`)**: Centered glass pane on mesh canvas, `.oke-input` inside `@layer components` so `pl-10` / `pr-11` icon offsets never collide.
- **Pemilik (`/p/*`)**: Bento dashboard (Hero Gauge + 4 KPI Tiles + Hatched/Lens Bar Chart + Donut + Action/Upcoming lists), Rooms & Bills queues using `<x-segmented>` + `<x-status-dot>`, Verification using `<x-sheet>`.
- **Penghuni (`/h/*`)**: Hero payment gauge + 4 KPI tiles + Perforated Invoice Receipt + Bank Transfer Card + Billing Bar/Donut + Tickets.
- **Admin (`/admin/*`)**: Platform occupancy Hero Gauge + 4 KPI tiles + Plan Bar/Donut + Attention & Plans lists.
