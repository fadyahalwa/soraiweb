# SORAIWEB Brand Guidelines v1.2

> Last updated: 2026-12-31
> Status: Active (Lemon Chiffon & Baltic Blue internal palette)

## Quick Reference

| Element | Value |
|---------|-------|
| Primary Color | #336699 |
| Secondary Color | #FFF6CA |
| Accent Color | #FFE885 |
| Primary Font | General Sans |
| Editorial Accent Font | Instrument Serif |
| Body Font | Manrope |
| Voice | Confident, Refined, Thoughtful, Approachable, Professional |

---

## 1. Color Palette

### Primary Colors

| Name | Hex | RGB | Usage |
|------|-----|-----|-------|
| Baltic Blue | #336699 | rgb(51,102,153) | Primary text, dark surfaces, primary buttons on light surfaces |
| Lemon Chiffon | #FFF6CA | rgb(255,246,202) | Main page background and light surfaces |
| Chiffon Surface | #F5E9B2 | rgb(245,233,178) | Supporting panels, cards, and sidebar |

### Secondary Colors

| Name | Hex | RGB | Usage |
|------|-----|-----|-------|
| Sand Chiffon | #DFD295 | rgb(223,210,149) | Decorative dividers and non-interactive fills only |
| Sky Baltic | #9EC2E6 | rgb(158,194,230) | Interactive borders on Baltic Blue dark surfaces |
| Warm Lemon | #FFE885 | rgb(255,232,133) | Editorial accents on Baltic Blue dark surfaces |
| Navy Baltic | #204B75 | rgb(32,75,117) | Accent text and inline links on light surfaces |
| Slate Baltic | #466482 | rgb(70,100,130) | Metadata, captions, secondary text on light surfaces |
| Interactive Slate | #617C96 | rgb(97,124,150) | Form controls and interactive outlines on light surfaces |

### Semantic Colors

| State | Light Hex | Dark Hex | Usage |
|-------|-----------|----------|-------|
| Success | #1F6B48 | #C2F5D8 | Confirmations, paid invoices, completed status |
| Warning | #854D0E | #FFE082 | Pending approvals, at-risk deadlines |
| Error | #A62B2B | #FFE0E0 | Errors, validation messages, overdue items |

### Accessibility

All semantic pairs are mathematically verified against WCAG 2.2 AA (`4.5:1` normal text, `3.0:1` UI components):
- `#336699` on `#FFF6CA` (`5.51:1`) and `#F5E9B2` (`4.91:1`)
- `#466482` on `#FFF6CA` (`5.66:1`) and `#F5E9B2` (`5.04:1`)
- `#204B75` on `#FFF6CA` (`8.30:1`) and `#F5E9B2` (`7.39:1`)
- `#617C96` on `#FFF6CA` (`3.99:1`) and `#F5E9B2` (`3.56:1`)
- `#1F6B48` on `#FFF6CA` (`5.93:1`) and `#F5E9B2` (`5.28:1`)
- `#854D0E` on `#FFF6CA` (`6.29:1`) and `#F5E9B2` (`5.61:1`)
- `#A62B2B` on `#FFF6CA` (`6.43:1`) and `#F5E9B2` (`5.72:1`)
- `#FFF6CA` on `#336699` (`5.51:1`) and `#2A5682` (`7.01:1`)
- `#D6E4F2` on `#336699` (`4.64:1`) and `#2A5682` (`5.90:1`)
- `#FFE885` on `#336699` (`4.89:1`) and `#2A5682` (`6.23:1`)
- `#9EC2E6` on `#336699` (`3.23:1`) and `#2A5682` (`4.11:1`)
- `#C2F5D8` / `#FFE082` / `#FFE0E0` on `#336699` (`4.95:1` / `4.64:1` / `4.85:1`)

---

## 2. Typography

### Font Stack

```css
--font-primary: 'General Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
--font-editorial: 'Instrument Serif', Georgia, 'Times New Roman', serif;
--font-functional: 'Manrope', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
```

### Self-Hosted Font Budget (5 Latin `.woff2` Files)
1. `/fonts/general-sans-500.woff2`
2. `/fonts/general-sans-600.woff2`
3. `/fonts/instrument-serif-normal-400.woff2`
4. `/fonts/instrument-serif-italic-400.woff2`
5. `/fonts/manrope-normal-400.woff2`

---

## 3. Logo Usage

- **Approved Mark:** **Architectural Geometry #06** (dua balok siku saling mengunci simetris 180 derajat pada grid `32x32` unit, tebal balok `4u`, koridor ruang negatif tengah `4u`, atrium `8u`, flat 1 warna tanpa gradien/bayangan/hairline).
- **Master Paths (`viewBox="0 0 32 32"`):**
  - Balok kiri-atas: `M2 2H30V6H6V14H14V18H2Z`
  - Balok kanan-bawah: `M30 30H2V26H26V18H18V14H30Z`
- **Clear Space:** Minimum `1x` lebar balok (`4` unit pada grid `32x32`) di keempat sisi mark atau lockup.
- **Primary Lockup:** Mark `Architectural Geometry #06` (`<x-brand-mark />`) berdampingan dengan wordmark `SORAIWEB` (`company_profile.brand_name`).
- **Adaptive Favicon:** `public/favicon.svg` (`64x64`, `rx="8"`, adaptif light/dark Baltic Blue `#336699` & Lemon Chiffon `#FFF6CA` via `prefers-color-scheme`).
- **Asset Package (`public/brand-assets/`):**
  - `public/brand-assets/soraiweb-mark-obsidian.svg` (Baltic Blue `#336699`, transparan)
  - `public/brand-assets/soraiweb-mark-ivory.svg` (Lemon Chiffon `#FFF6CA`, transparan)
  - `public/brand-assets/soraiweb-mark-bronze.svg` (Warm Lemon `#FFE885`, khusus permukaan Baltic Blue)
  - `public/brand-assets/soraiweb-lockup-light.svg` (Baltic Blue `#336699`, untuk latar terang Lemon Chiffon)
  - `public/brand-assets/soraiweb-lockup-dark.svg` (Lemon Chiffon `#FFF6CA`, untuk latar gelap Baltic Blue)
  - `public/brand-assets/soraiweb-pattern-grid.svg` (pola *Architectural Grid* Baltic Blue opasitas 0.12)
- **Restrictions:** Jangan mengubah proporsi, merotasi sebagian path, menambahkan gradien/bayangan, atau memakai varian `Warm Lemon` sebagai teks/mark pada latar terang.

---

## 4. Shape, Iconography & Motion

- **Radius:** Square or restrained (`2px` badges, `4px` controls/cards, `8px` large containers). Avoid pill shapes as default.
- **Elevation:** Thin `1px` borders instead of default card shadows; shadows reserved for modals, drawers, and popovers.
- **Icons:** Architectural line icons (`24x24`, `1.5px` stroke, round cap and join, no default fill).
- **Motion:** Subtle transitions (`120ms-280ms`, `--ease-out` / `--ease-drawer`) honoring `prefers-reduced-motion: reduce`.

---

## 5. Voice & Tone

- **Internal Hub Language:** Consistent, concise, factual Bahasa Indonesia using [UiLabel.php](file:///c:/SoraiWeb/app/Support/UiLabel.php) for enum display labels.
- **Tagline (proposed):** "Designed with Purpose. Built with Precision."
- **Avoid:** Em dashes, buzzwords, fabricated claims, decorative emojis, and mixed raw enum text in UI labels.

---

## 6. Pending Production Assets

- Commercial EULA verification for `General Sans` webfont before public launch
- Licensed architectural editorial photography for the public Soraistudio website
