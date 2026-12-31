# Hybrid PC + Offline Android APK Architecture Guide

> **Reference Implementation:** Inspired by [`laiqahmadkhawaja/Kiryana`](https://github.com/laiqahmadkhawaja/Kiryana).
> **Golden Rule for AI Agents:** **NEVER touch, alter, or break the existing PC/Desktop version of the application.** Keep all PC pages, layout, tables, and workflows 100% untouched. Build a **separate Mobile App Version (`mobile/`)** alongside it that shares the same database and business logic.

---

## 1. Core Hybrid Principle: Separate Mobile Version, Untouched Desktop

When adapting an existing PHP/MySQL web application into an offline Android APK:

1. **Desktop Version (`/` root pages) — 100% Untouched UI:**
   - Do **not** rewrite `index.php`, `includes/header.php`, desktop CSS, or existing PC views into a mobile-only layout.
   - PC browsers (`http://localhost/<App>/`) must continue to open the exact original desktop interface with zero visual or functional regression.
   - Only make **non-visual** backend compatibility updates where required for dual-mode DB (`config/db.php` supporting MySQL on PC + SQLite3 on Android).

2. **Mobile App Version (`mobile/`) — Built Specifically for Mobile:**
   - Create a dedicated `mobile/` directory (e.g. `mobile/index.php`, `mobile/api.php`, `mobile/assets/...`) designed from the ground up for **mobile UX** (thumb-friendly navigation, bottom sheets, touch targets, unique domain-appropriate brand palette & icon).
   - Reuse the **same database (`config/db.php`)**, session/auth, and core backend logic so data created on PC or Mobile stays 100% consistent.
   - In `MainActivity.java`, set `BASE_URL = "http://127.0.0.1:" + PORT + "/mobile/";` so the Android APK launches directly into the mobile app version while PC users keep using `/`.

3. **Suggest & Confirm Features Upfront (or Use Smart Defaults):**
   - When starting a new app conversion, **ask/suggest** to the user which document & mobile features they want on bills, receipts, ledgers, and reports:
     - **Download as PDF / Image (PNG)**
     - **Native Share (WhatsApp / System Share as PDF or Image)**
     - **Printing (Android System/PDF Print, Bluetooth Thermal, PC USB Wi-Fi)**
   - If the user does not specify, **implement complete smart defaults automatically** using `AndroidBridge`.

---

## 2. The 5 Pillars of the Hybrid Mechanism

### Pillar 1: Dual-Mode Database & Auto-Migration (`config/db.php`)
- Auto-detect `APP_DB_DRIVER` / `APP_SQLITE_PATH` (or `mysqli` availability) so the exact same SQL/PHP layer runs on **MySQL (PC)** and **SQLite3 (Android APK)**.
- On first APK launch (`!file_exists($sqlite_path) || filesize($sqlite_path) === 0`), run `setup.php` silently inside `ob_start()` / `ob_end_clean()`.
- On OTA updates (`ota_version.json` commit change), run `database/migrations/*.php` automatically.
- Keep `config/android_compat.php` + `-d auto_prepend_file=...` in `MainActivity.java` so `glob()` never fails on Android API 24.

### Pillar 2: Native Android Download, Print & Share (`AndroidBridge`)
`MainActivity.java` exposes `window.AndroidBridge` to the mobile WebView so the app never relies on broken `blob:` downloads:

- **Native Download (Image / PDF):**
  ```js
  // Save PNG, JPG, or PDF directly to Android Downloads/
  window.AndroidBridge.saveBase64ToDownloads(base64DataUrl, 'Ledger_101.png', 'image/png');
  window.AndroidBridge.saveBase64ToDownloads(pdfBase64, 'Invoice_101.pdf', 'application/pdf');
  ```
- **Native Share (WhatsApp / Any App via `FileProvider`):**
  ```js
  // Opens Android native share sheet with the actual PDF or Image file attached
  window.AndroidBridge.shareBase64File(base64DataUrl, 'Bill_101.png', 'image/png', 'Invoice #101');
  window.AndroidBridge.shareBase64File(pdfBase64, 'Ledger_101.pdf', 'application/pdf', 'Customer Ledger');
  ```
- **Native Printing:**
  - **System / PDF Print:** `window.AndroidBridge.printPage()` (uses Android `PrintManager`).
  - **Bluetooth Thermal / PC USB Wi-Fi Print:** ESC/POS or `print_local` / `print_local_pdf` (see Section 6 of `TEMPLATE_AGENT_GUIDE.md`).
- **SQLite Database Backup:**
  - `window.AndroidBridge.exportSqliteBackup()` saves the `.db` file to `Downloads/`.

### Pillar 3: Full-Page, Unclipped Capture for Ledgers & Bills (Zero Cropped Columns!)
**Critical Bug to Avoid:** On a narrow phone screen (`360px–412px`), wide tables (e.g. Customer Ledger with Date, Description, Debit, Credit, Balance) scroll horizontally. If you screenshot the visible viewport directly, the right-side columns get **cut off / hidden**!

**Required Solution:**
1. Never capture the live scrollable mobile table directly.
2. Render a dedicated **off-screen full-width export container** (e.g. `width: 820px; position: fixed; left: -99999px; top: 0; overflow: visible; background: #fff;`) containing:
   - Business/Shop Header (Name, Address, Phone)
   - Document Title, Party/Customer Details, Date Range
   - **All table columns visible** (no `overflow: hidden`, no `text-overflow: ellipsis` cutting off numbers)
   - Totals / Net Balance summary & Footer
3. Measure `scrollWidth` and `scrollHeight` of that off-screen container and render the **entire page** to `<canvas>` / PNG / PDF so **every column and every row** is crisp and 100% visible.

### Pillar 4: 100% Local Offline Assets (`assets/vendor/`)
- Bundle all fonts (`assets/vendor/fonts/fonts.css` — Inter + Gulzar), icons (inline SVGs or local icon fonts), CSS, and JS locally. Zero external CDN calls.
- Cache-bust local assets with `?v=<?php echo filemtime(...); ?>`.

### Pillar 5: Bilingual & RTL Support (`assets/css/rtl.css`)
- Set `<body dir="rtl">` when Urdu is active and load `assets/css/rtl.css`.
- Keep numeric, phone, date, and amount inputs `direction: ltr !important; text-align: left !important;`.

---

## 3. Folder Structure Pattern

```text
project-root/
├── index.php                  # Untouched PC Desktop entry
├── pos.php, sales.php, ...    # Untouched PC Desktop pages
├── config/
│   ├── db.php                 # Dual-mode MySQL (PC) + SQLite3 (APK)
│   ├── sqlite_mysqli.php      # mysqli-over-PDO wrapper
│   └── android_compat.php     # glob() & Android Bionic polyfills
├── mobile/                    # Dedicated Mobile App Version (APK entry)
│   ├── index.php              # Mobile-first shell (unique palette & layout)
│   ├── api.php                # Mobile JSON API (shares config/db.php)
│   └── assets/
│       ├── css/app.css        # Mobile UI styles & off-screen export styles
│       └── js/app.js          # Mobile router, AndroidBridge download/share/print
├── assets/vendor/fonts/       # Shared offline Inter + Gulzar fonts
└── android/                   # Android WebView + libphp_cli.so wrapper
```
