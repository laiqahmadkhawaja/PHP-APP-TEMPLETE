# Mobile-First Offline PHP App — Complete UI Design System & Process

> **Reference Implementation:** Derived from the **RaseedKhata** POS & Ledger UI architecture. Use this guide as the complete design blueprint when building or restyling any offline-first PHP + Android WebView app from `PHP-APP-TEMPLETE`.

---

## 1. Design Philosophy & Core Principles

1. **Mobile-First App Shell (`480px` Max Width):**
   - Renders as a native-feeling mobile app inside Android `WebView` and mobile browsers, and centers cleanly as a `480px` column on desktop screens (`min-height: 100dvh`, subtle outer shadow on `#EAE6EE` backdrop).
   - Disable accidental tap highlights (`-webkit-tap-highlight-color: transparent`), pull-to-refresh bounce (`overscroll-behavior-y: contain`), and pinch-zoom (`maximum-scale=1.0, user-scalable=no`).
2. **100% Offline Assets:**
   - **Never** use external CDNs for fonts, icons, or CSS frameworks.
   - Bundle fonts locally (`assets/vendor/fonts/fonts.css` — **Inter** for Latin/numbers, **Gulzar** for Urdu/Arabic) and use inline **SVG icons** (`20px–24px`, `stroke-width: 1.9–2.2`).
3. **Thumb-Friendly Ergonomics:**
   - Sticky Top Bar (`56px`) for context & back navigation.
   - Sticky Bottom Navigation (`5` tabs with a raised center action pill) for one-handed reach.
   - Bottom-sheet modals (`.modal-sheet`) instead of center-screen desktop popups.
4. **Print-Ready Thermal Preview:**
   - Every receipt, voucher, ledger, picture, or PDF uses a standardized `.thermal-paper` preview card with Shop Header on top, monospace alignment, and `@media print` isolation.

---

## 2. Design Tokens (CSS Variables)

Define all colors, surfaces, and radii in `:root` at the top of `assets/css/app.css` so an entire app can be re-themed by changing only `:root`:

```css
:root {
    /* Brand Primary Palette */
    --green-dark: #0E3325;
    --green-primary: #134632;
    --green-mid: #1B5E43;
    --green-soft: #E5EFEA;

    /* Accent & Semantic Colors */
    --gold: #F5B82E;
    --gold-soft: #FEF3C7;
    --maroon: #6B1818;
    --maroon-soft: #FDECEC;
    --red: #C62828;

    /* Neutral Surfaces & Text */
    --bg: #F5F2F7;
    --card: #FFFFFF;
    --card-muted: #ECE8F0;
    --text: #111827;
    --text-muted: #6B7280;
    --border: #E2DCE8;

    /* Border Radii */
    --radius-lg: 18px;
    --radius-md: 14px;
    --radius-sm: 10px;
}
```

### Typography Rules
- **Base Font:** `'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif`
- **Base Size:** `15px` | **Line Height:** `1.4`
- **Urdu / RTL Mode:** Load `assets/css/rtl.css` with `body[dir="rtl"]` using `'Gulzar'` and keep numeric/amount/phone/date inputs `direction: ltr !important`.

---

## 3. App Shell & Global Overlays (`index.php`)

Every app follows this exact DOM layer stack from top (`z-index`) to bottom:

1. **Branded Splash Loader (`#splash-loader`, `z-index: 9999`):**
   - Fullscreen gradient (`linear-gradient(160deg, #0E3325 0%, #134632 60%, #18573E 100%)`).
   - Centered `82px × 82px` rounded-square logo ring (`border-radius: 24px`, subtle gold border `rgba(245,184,46,0.45)`, gentle `splashPulse` animation).
   - App title (`24px`, `font-weight: 800`), subtitle (`13px`), and `170px × 4px` animated gold progress bar (`.splash-bar-fill`).
   - Fades out smoothly (`.fade-out`) once `bootstrap` API data finishes loading.

2. **PIN Lock Screen (`#pin-lock-screen`, optional security layer):**
   - Centered `.pin-box` with app monogram badge (`.pin-logo`), title, 4–6 `.pin-dot` indicators (shake animation on wrong PIN), `3 × 4` numeric keypad (`1–9`, `CLR`, `0`, `⌫`), and full-width `.btn-gold` Unlock button.

3. **Main `.app-shell` (`max-width: 480px`):**
   - **Top Bar (`#top-bar`, `56px` sticky, `--green-primary`):**
     - `#top-back-btn` (shown only on subviews)
     - `#top-home-badge` (shown on root tabs)
     - `#top-title` (Shop Name or current screen title)
     - `#top-action-btn` (optional contextual icon button)
   - **Dynamic View Container (`#app-view`):**
     - Scrollable main content area with bottom padding so content clears the bottom nav bar.
   - **Bottom Navigation (`#bottom-nav`, sticky bottom):**
     - 5 tabs in a balanced row: `Home` | `Register` | **Center Elevated Pill (`Wallets`)** | `Reports` | `More`.
     - Center tab uses `.nav-wallet-pill` (gold/primary elevated circular/pill badge) for the app's primary financial/action hub.

4. **Modal Sheet (`#modal-overlay` + `#modal-sheet`):**
   - Darkened backdrop + bottom-anchored white sheet (`border-radius: 22px 22px 0 0`, max-width `480px`) with title, close `×` button, and scrollable body.

5. **Toast (`#toast`) & Hidden Print Area (`#print-area`):**
   - `.toast`: Dark pill notification centered near the bottom.
   - `#print-area`: Hidden on screen; exclusively shown in `@media print` (`@page { margin: 0; }`).

---

## 4. Core UI Components & Screen Patterns

### A. Home Dashboard
1. **Hero Card:** Dark green gradient card showing today's headline KPI (e.g. Total Earned / Sales) in large bold numerals + secondary metric chips.
2. **Horizontal Strip:** `overflow-x: auto` card row for Wallets / Cashboxes / Accounts with live balances.
3. **Quick Actions Row:** 3-column grid of rounded square icon tiles (e.g. *Quick Bill*, *Udhaar Khata*, *Close the Day*).
4. **Feature / Share Card:** Highlighted card with step-by-step instructions and a 2-button grid (`.bank-btn-grid-2`) for file/receipt actions.
5. **Recent Activity List:** `.section-head` ("Recent Activity" + link) followed by `.list-stack` of `.list-card` rows (left: title + muted timestamp/subtitle; right: color-coded amount `.amt-green` / `.amt-red`).

### B. POS / Quick Bill Screen
- **Search + Category Filter:** Sticky search input + horizontal scrollable category pill buttons (`.cat-pill`, `.active` in `--green-primary`).
- **Product Grid:** Tap-friendly cards showing product name, price badge, and instant `+1` tap feedback.
- **Sticky Cart Bar / Checkout Modal:** Shows item count, total, payment method / Udhaar split, and **Save & Print Bill**.

### C. Party / Customer Ledger Screen
- **Summary Banner (`.udhaar-banner`):** Maroon or green gradient banner showing phone/label and large net balance.
- **Dual Action Buttons:** 2-column grid (`+ Give Udhaar` in `.btn-maroon`, `Receive Payment` in `.btn-primary`).
- **Ledger History Header:** `.section-head` with **Ledger History** title on the left and **Print Ledger** button (`.btn-soft`) on the right.
- **Chronological Entries:** `.list-card` items clickable to open individual Voucher print modals.

### D. Button Hierarchy
- `.btn-primary`: Solid `--green-primary` with white bold text (primary submit/print actions).
- `.btn-gold`: Solid `--gold` with dark text (unlock/highlight actions).
- `.btn-maroon`: Solid `--maroon` with white text (debit/udhaar actions).
- `.btn-soft`: `--green-soft` background with `--green-primary` text (secondary actions like Print Ledger, Select Printer).
- `.btn-outline`: Transparent/white with `1.5px solid var(--border)` (cancel, System/PDF print, Test print).
- `.btn-lg`: Full-width (`width: 100%`) large tap target (`padding: 13px 16px`, `border-radius: 12px`).

### E. Thermal Receipt Preview (`.thermal-paper`)
Used inside print modals for Bills, Bank Receipts, Vouchers, Ledgers, Pictures, and PDFs:
- Paper-white card with subtle dashed border, monospace font (`'Courier New', monospace`), `12px–13px` size.
- `.tp-center` + `.tp-shop` (bold shop name, address, phone).
- `.tp-sep-double` (`border-top: 2px dashed #333`) & `.tp-sep` (`1px dashed #999`).
- `.tp-row`: `display: flex; justify-content: space-between;` for aligned label/value pairs.
- `.tp-total`: Larger bold summary row.

---

## 5. Step-by-Step Designing Process for a New App

When adapting a new PHP app to this UI design system:

1. **Step 1 — Brand Identity & Tokens:**
   - Choose `--green-primary` (or your brand's dark primary), `--green-dark`, `--gold` accent, and update `<meta name="theme-color">` + `<title>` in `index.php`.
   - Update the inline SVG logo in `#splash-loader` and `.pin-logo` initials.
2. **Step 2 — App Shell Setup:**
   - Copy `assets/css/app.css`, `assets/css/rtl.css`, and `assets/vendor/fonts/` into the new project.
   - Build `index.php` with `#splash-loader`, `#pin-lock-screen`, `.app-shell` (`#top-bar`, `#app-view`, `#bottom-nav`), `#modal-overlay`, `#toast`, and `#print-area`.
3. **Step 3 — Route & State Architecture (`assets/js/app.js`):**
   - Load initial data via `api('bootstrap')`, then fade out `#splash-loader`.
   - Use a simple `setRoute(tab, subview)` router that updates `#app-view`, `#top-title`, `#top-back-btn`, and active `#bottom-nav` tab.
   - Render all forms, confirmations, and print previews inside `openModal(title, html)` bottom sheets.
4. **Step 4 — Printing & Media Integration:**
   - Include `buildShopHeaderHtml()` and `buildShopFooterHtml()` on every printable preview.
   - Route all print actions through `openPrintModal()` offering **PC USB Print**, **Bluetooth Print**, and **System / PDF Print** (following Section 6 of `TEMPLATE_AGENT_GUIDE.md`).
5. **Step 5 — Mobile & Offline Verification:**
   - Test in Chrome DevTools Mobile View (`390 × 844`) and on an actual Android device: verify no horizontal overflow, smooth bottom-sheet scrolling, crisp Urdu/English text (`fonts.css` + `rtl.css`), and working `@media print` / thermal output.
