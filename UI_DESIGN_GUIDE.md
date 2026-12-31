# Mobile-First Offline PHP App — UI Architecture & UX Guide

> **Important for AI Agents:**
> - **Existing PC Web Apps:** Do **NOT** use this `480px` mobile-only shell to overwrite an existing PC/Desktop PHP app! If the app is meant to open on PC as well as Android, follow [`HYBRID_ARCHITECTURE_GUIDE.md`](./HYBRID_ARCHITECTURE_GUIDE.md) so the PC desktop interface stays 100% intact.
> - **Brand-New Mobile-Only Apps:** Use this guide for mobile-first UX ergonomics and offline patterns — **NOT as a fixed visual theme to clone.** Every app you build **must have its own distinct brand identity**: a domain-appropriate **color palette**, **card & surface styling**, **custom app icon**, and **screen/navigation layout** tailored to the app's actual workflow. Never copy-paste the same green/gold colors, identical card arrangement, or Kiryana/Wallet tabs into unrelated apps.

---

## 1. Design Philosophy & Core UX Principles

1. **Mobile-First App Shell (`480px` Max Width, or Responsive Tablet/Desktop where appropriate):**
   - Renders as a native-feeling mobile app inside Android `WebView` and mobile browsers, and centers cleanly on desktop screens (`min-height: 100dvh`, subtle outer shadow on a soft neutral backdrop).
   - Disable accidental tap highlights (`-webkit-tap-highlight-color: transparent`), pull-to-refresh bounce (`overscroll-behavior-y: contain`), and pinch-zoom (`maximum-scale=1.0, user-scalable=no`).
2. **100% Offline Assets:**
   - **Never** use external CDNs for fonts, icons, or CSS frameworks.
   - Bundle fonts locally (`assets/vendor/fonts/fonts.css` — **Inter** for Latin/numbers, **Gulzar** for Urdu/Arabic) and use inline **SVG icons** (`20px–24px`, `stroke-width: 1.9–2.2`).
3. **Thumb-Friendly Ergonomics:**
   - Sticky Top Bar (`56px`) for context & back navigation.
   - Sticky Bottom Navigation (`3–5` tabs matching the app's real modules) for one-handed reach — use a raised center action pill only when the app has a clear primary hub action.
   - Bottom-sheet modals (`.modal-sheet`) instead of center-screen desktop popups for mobile forms and confirmations.
4. **Print-Ready Thermal Preview:**
   - Every receipt, voucher, ledger, picture, or PDF uses a clean `.thermal-paper` preview card with Shop/Business Header on top, monospace alignment, and `@media print` isolation.

---

## 2. Unique Brand Identity & Design Tokens (CSS Variables)

Define all colors, surfaces, shadows, and radii in `:root` at the top of `assets/css/app.css` using **semantic token names** (never hardcode one app's colors like `--green-primary` or `#134632` across different apps):

```css
:root {
    /* Brand Primary & Accent Palette — MUST be chosen uniquely for this app */
    --brand-dark: #...;        /* Deep header / splash gradient start */
    --brand-primary: #...;     /* Main interactive & top-bar color */
    --brand-mid: #...;         /* Hover / secondary gradient stop */
    --brand-soft: #...;        /* Tinted badge / soft button background */
    --brand-accent: #...;      /* Complementary highlight / CTA accent */
    --brand-accent-soft: #...; /* Soft highlight background */

    /* Semantic Status Colors */
    --danger: #...;
    --danger-soft: #...;
    --success: #...;
    --success-soft: #...;

    /* Neutral Surfaces & Text (vary warmth/coolness & card style per app) */
    --bg: #...;
    --card: #FFFFFF;
    --card-muted: #...;
    --text: #111827;
    --text-muted: #6B7280;
    --border: #...;

    /* Shape & Elevation (vary per app: crisp, soft-rounded, or pill-heavy) */
    --radius-lg: 18px;
    --radius-md: 14px;
    --radius-sm: 10px;
    --card-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
}
```

### Choosing a Distinct Palette & Card Style per Domain
Before writing CSS, pick a **unique palette, surface tone, and card style** that fits the business domain (never reuse the default green/gold palette unless the user specifically asks for it):
- **Manufacturing / Factory ERP:** Deep Slate or Charcoal Navy (`#1E293B` / `#334155`) + Industrial Amber/Copper (`#D97706`), crisp bordered cards (`1px solid var(--border)`), compact `10px–12px` radii.
- **Healthcare / Clinic / Pharmacy:** Clean Medical Teal or Cobalt (`#0F766E` or `#1D4ED8`) + Mint/Sky soft tints, airy white cards with soft shadows, `16px–20px` radii.
- **Retail / POS / Supermarket:** Vibrant Indigo or Royal Blue (`#3730A3` / `#4338CA`) + Coral or Emerald accent, high-contrast price badges and bold tap tiles.
- **Furniture / Woodwork / Interior:** Warm Walnut/Terracotta (`#7C2D12` / `#9A3412`) + Sand/Cream surfaces (`#FAF7F2`) + Brass accent (`#B45309`).
- **Education / School / Academy:** Deep Plum or Academic Navy (`#1E3A8A` / `#5B21B6`) + Warm Gold/Sky accents, structured list rows.

*(Treat these as inspiration — invent fresh, high-contrast, accessible palettes for each project.)*

### Typography Rules
- **Base Font:** `'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif`
- **Base Size:** `15px` | **Line Height:** `1.4`
- **Urdu / RTL Mode:** Load `assets/css/rtl.css` with `body[dir="rtl"]` using `'Gulzar'` and keep numeric/amount/phone/date inputs `direction: ltr !important`.

---

## 3. App Shell & Global Overlays (`index.php`)

Structure the shell cleanly from top (`z-index`) to bottom, styled with the app's own `--brand-*` tokens:

1. **Branded Splash Loader (`#splash-loader`, `z-index: 9999`):**
   - Fullscreen gradient using `var(--brand-dark)` and `var(--brand-primary)`.
   - Centered app logo mark (custom inline SVG matching the app's domain, **not** a generic shop icon), app title (`24px`, `font-weight: 800`), subtitle (`13px`), and animated progress bar using `var(--brand-accent)`.
   - Fades out smoothly (`.fade-out`) once initial data finishes loading.

2. **Login / PIN Lock Screen (when the app uses authentication):**
   - Centered card with custom app SVG icon, title, and domain-appropriate login or numeric PIN keypad.
   - Styled with `var(--brand-primary)` and `var(--brand-accent)` — never hardcoded green.

3. **Main `.app-shell` (`max-width: 480px`):**
   - **Top Bar (`#top-bar`, `56px` sticky, `var(--brand-primary)` or clean surface header):**
     - `#top-back-btn` (shown only on subviews)
     - `#top-home-badge` (shown on root tabs)
     - `#top-title` (App/Business Name or current screen title)
     - `#top-action-btn` (optional contextual icon button)
   - **Dynamic View Container (`#app-view`):**
     - Scrollable main content area with bottom padding so content clears the bottom nav bar.
   - **Bottom Navigation (`#bottom-nav`, sticky bottom):**
     - Tailor the **3–5 tabs** to the app's actual core workflows (e.g., `Dashboard | Production | Orders | Stock | More` for a factory; `Home | Patients | Visits | Billing | More` for a clinic). Do **not** blindly copy `Home | Register | Wallets | Reports | More` if the app does not have wallets or registers.

4. **Modal Sheet (`#modal-overlay` + `#modal-sheet`):**
   - Darkened backdrop + bottom-anchored sheet (`border-radius: 22px 22px 0 0`, max-width `480px`) with title, close `×` button, and scrollable body.

5. **Toast (`#toast`) & Hidden Print Area (`#print-area`):**
   - `.toast`: High-contrast pill notification centered near the bottom.
   - `#print-area`: Hidden on screen; exclusively shown in `@media print` (`@page { margin: 0; }`).

---

## 4. Tailoring Screen Layouts & Card Styling

Do **not** force every app into the exact same Home Dashboard block order. Choose and arrange components based on what the user actually needs to see first:

- **Dashboard / Home Variations (pick what fits the domain):**
  - *KPI Grid + Action Tiles:* 2×2 compact metric grid + 2-column or 4-column quick actions (great for ERP, Inventory, Clinic).
  - *Hero Summary + Horizontal Strip:* Highlighted gradient banner + scrollable account/machine/status strip (great for Wallets, Cashbook, Factory Lines).
  - *Search-First + Quick List:* Immediate search bar + filter chips + live status cards (great for POS, Billing, Patient Queue).
- **Card Styling Variations:**
  - Vary between **elevated white cards** (`box-shadow`), **crisp bordered cards** (`1px solid var(--border)`), **left-accent-stripe status cards** (`border-left: 4px solid ...`), or **tinted metric tiles** (`var(--brand-soft)`).
- **Button Hierarchy:**
  - `.btn-primary`: Solid `var(--brand-primary)` with contrasting text.
  - `.btn-accent`: Solid `var(--brand-accent)` with high-contrast text.
  - `.btn-danger`: Solid `var(--danger)` for destructive or debit actions.
  - `.btn-soft`: `var(--brand-soft)` background with `var(--brand-primary)` text.
  - `.btn-outline`: Transparent/card surface with `1.5px solid var(--border)`.
  - `.btn-lg`: Full-width (`width: 100%`) large tap target (`padding: 13px 16px`, `border-radius: var(--radius-sm)`).
- **Thermal Receipt Preview (`.thermal-paper`):**
  - Paper-white card with subtle dashed border, monospace font (`'Courier New', monospace`), `12px–13px` size, `.tp-center` + `.tp-shop`, `.tp-sep-double`, `.tp-sep`, `.tp-row`, `.tp-total`.

---

## 5. Step-by-Step Designing Process for a New App

1. **Step 1 — Brand Identity, Icon & Tokens:**
   - Pick a unique `--brand-primary`, `--brand-dark`, `--brand-accent`, and surface palette tailored to the app's domain.
   - Update `<meta name="theme-color">`, `<title>`, the inline SVG logo in `#splash-loader`/login, and the Android launcher icon + `styles.xml` to match.
2. **Step 2 — App Shell & Navigation Setup:**
   - Include `assets/css/rtl.css` and `assets/vendor/fonts/` for offline typography.
   - Design `#bottom-nav` tabs and dashboard layout around the app's actual domain entities (not a fixed clone).
3. **Step 3 — Route & State Architecture (`assets/js/app.js`):**
   - Load initial data via `api('bootstrap')` (or server-rendered PHP views where appropriate), then fade out `#splash-loader`.
   - Use smooth transitions, skeleton loaders, and bottom-sheet modals (`openModal(title, html)`).
4. **Step 4 — Printing & Media Integration (if applicable):**
   - Include business header/footer on printable previews and offer **PC USB Print**, **Bluetooth Print**, and **System / PDF Print** (see Section 6 of `TEMPLATE_AGENT_GUIDE.md`).
5. **Step 5 — Mobile & Offline Verification:**
   - Test in Chrome DevTools Mobile View (`390 × 844`) and on an Android device: verify no horizontal overflow, crisp Urdu/English text (`fonts.css` + `rtl.css`), distinct visual identity, and working `@media print` output.
