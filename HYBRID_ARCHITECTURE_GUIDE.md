# Hybrid PC + Offline Android APK Architecture Guide

> **Reference Implementation:** Based on [`laiqahmadkhawaja/Kiryana`](https://github.com/laiqahmadkhawaja/Kiryana).
> **Golden Rule for AI Agents:** When adapting an existing PHP/MySQL web application into an offline Android APK, **NEVER overwrite or destroy the existing PC/Desktop interface.** Your job is to make the **same codebase** work seamlessly on **both PC (XAMPP/WAMP + MySQL)** and **Android APK (Embedded PHP 8.3 + SQLite3 + WebView)** using a **Hybrid Mechanism**.

---

## 1. Hybrid vs. Mobile-Only: Which Mode to Use?

| Project Type | Approach |
|---|---|
| **Existing PHP/MySQL Web App** (used on PC browsers *and* Android phones/tablets) | **Use this Hybrid Architecture (`HYBRID_ARCHITECTURE_GUIDE.md`)** — Keep the PC desktop layout, sidebar, multi-column tables, and hotkeys 100% intact; add responsive mobile drawer & Android bridges. |
| **Brand-New Mobile-Only App** (explicitly requested as mobile-only with no PC UI) | May use [`UI_DESIGN_GUIDE.md`](./UI_DESIGN_GUIDE.md) with a unique brand palette, icon, and domain layout. |

---

## 2. The 5 Pillars of the `Kiryana` Hybrid Mechanism

### Pillar 1: Dual-Mode Database & Auto-Migration (`config/db.php` + `config/app.php`)
The exact same PHP pages and queries run on **MySQL (PC)** and **SQLite3 (Android APK)**:

1. **Driver Auto-Detection (`config/db.php`):**
   ```php
   $db_driver = getenv('APP_DB_DRIVER')
       ?: (getenv('APP_SQLITE_PATH') ? 'sqlite'
       : (extension_loaded('mysqli') ? 'mysql' : 'sqlite'));
   ```
   - **On PC:** Uses `mysqli` against `127.0.0.1:3306` (`utf8mb4`).
   - **On Android APK:** `MainActivity.java` sets `APP_DB_DRIVER=sqlite` and `APP_SQLITE_PATH=<filesDir>/<app>.db`, and `config/db.php` loads `config/sqlite_mysqli.php` (`SqliteMysqliConn`).
2. **First-Run Auto-Setup:**
   - When SQLite file is missing or empty (`!file_exists($sqlite_path) || filesize($sqlite_path) === 0`), `config/db.php` includes `setup.php` inside `ob_start()` / `ob_end_clean()` so tables & seed data are created automatically on first launch.
3. **OTA-Aware Auto-Migrations (`config/app.php` + `config/migrate.php`):**
   - `build.yml` writes `ota_version.json` (`{"commit":"..."}`).
   - `config/app.php` compares `ota_version.json` commit against `get_setting('last_migrated_commit')` and automatically runs `database/migrations/*.php` whenever an OTA update lands.

---

### Pillar 2: Responsive Hybrid UI (Preserve PC Desktop, Adapt Mobile)
**Do NOT rewrite `index.php` or `includes/header.php` into a `480px`-max-width mobile-only SPA.** Instead, use the `Kiryana` responsive shell:

1. **Desktop (`>= 768px`):**
   - Full-width `.app-wrapper` (`display: flex; height: calc(100vh - 60px);`).
   - Persistent left `.sidebar` (`width: 250px;`) + scrollable `<main>` workspace.
   - Desktop-only info in `.top-navbar` (shift status, live clock, quick shortcuts) wrapped in `d-none d-md-flex`.
   - Full multi-column tables, forms, and PC keyboard hotkeys (`F2`, `F4`, `F8`, `F9`, `ESC`) remain completely untouched.
2. **Mobile / Android WebView (`< 768px`):**
   - Hamburger button `#sidebarToggle` (`d-md-none`) in `.top-navbar` slides `.sidebar` in as an off-canvas drawer over `#sidebarBackdrop`.
   - `includes/footer.php` closes the drawer on backdrop click, `Escape` key, and when resizing `>= 768px`.
   - Wrap wide tables in `.table-responsive` so mobile screens scroll cleanly inside the table without horizontal page overflow.
   - Keep `<meta name="viewport" content="width=device-width, initial-scale=1.0">` so desktop and mobile both scale naturally.
3. **Environment-Specific Hooks (Without Changing PC UI):**
   - In **JS**, detect Android WebView via `const isAndroidApk = typeof window.AndroidBridge !== 'undefined';` (e.g., to route backup downloads or Bluetooth/WebView printing).
   - In **PHP**, detect APK mode via `function is_android_apk(): bool { return getenv('APP_DB_DRIVER') === 'sqlite' || getenv('KIRYANA_DB_DRIVER') === 'sqlite'; }` when needed (e.g., showing APK-specific backup/sync options without altering PC pages).

---

### Pillar 3: 100% Local Offline Assets (`assets/vendor/`)
Every external CDN (`fonts.googleapis.com`, `cdn.jsdelivr.net`, `unpkg.com`) will fail when the Android APK is offline (and slows down offline PC LANs).
- Bundle all CSS/JS libraries locally under `assets/vendor/`:
  - `assets/vendor/fonts/fonts.css` + `.woff2` (Inter + Gulzar / Noto Naskh Arabic)
  - `assets/vendor/bootstrap/` (if the app uses Bootstrap)
  - `assets/vendor/bootstrap-icons/` or inline SVGs
  - `assets/vendor/chartjs/`, `assets/vendor/tom-select/`, etc. (whichever the PC app already uses)
- Cache-bust local CSS/JS with `?v=<?php echo filemtime(...); ?>` so OTA updates immediately refresh styles/scripts in both PC browsers and Android WebView.

---

### Pillar 4: Bilingual & RTL Support (`config/lang.php` + `assets/css/rtl.css`)
- Set `<html lang="<?= $lang ?>" dir="<?= $is_rtl ? 'rtl' : 'ltr' ?>" translate="no" class="notranslate">` and `<body dir="<?= $is_rtl ? 'rtl' : 'ltr' ?>">`.
- Load `assets/css/rtl.css` conditionally when `$is_rtl` is true.
- Keep numeric, phone, date, and amount inputs `direction: ltr !important; text-align: left !important;` (already handled by `assets/css/rtl.css`).

---

### Pillar 5: Hybrid Printing & Database Backup
1. **Printing (`assets/js/print-utils.js` + `MainActivity.java`):**
   - **PC:** Uses standard browser print (`window.print()` / print-only window) or `print_local` endpoint to send ESC/POS bytes directly to a shared Windows USB thermal printer (`allow_mobile_print.bat`).
   - **Android APK:** `MainActivity.java` injects `PrintManager` (`printCurrentPage()`), supports Bluetooth ESC/POS, and can also `fetch()` to the PC's `print_local` endpoint over Wi-Fi (CORS enabled).
2. **Database Backup (`backup.php` + `AndroidBridge`):**
   - **PC:** Exports `.sql` / `.db` via standard HTTP download.
   - **Android APK:** Calls `window.AndroidBridge.exportSqliteBackup()` (with `window.onSqliteBackupResult` callback) to save the SQLite `.db` file directly to Android `Downloads` / share sheet.

---

## 3. Checklist When Adapting Any Existing PC PHP App

1. **Preserve all existing PC views, layout, and styling** — do **not** replace them with a `480px` mobile-only shell.
2. **Verify mobile responsiveness (`< 768px`)** using `#sidebarToggle` drawer + `.table-responsive` + responsive grid classes.
3. **Keep `config/android_compat.php`** (loaded via `-d auto_prepend_file` in `MainActivity.java`) so `glob()` never fails on Android Bionic API 24.
4. **Localize all CDN assets** into `assets/vendor/` so PC and APK both run 100% offline.
5. **Customize Android identity** (unique `applicationId`, `PORT`, custom launcher icon in `drawable/ic_launcher_*` & `values/styles.xml` matching the PC app's own brand colors).
6. **Test both environments** before pushing:
   - **PC:** Open in desktop browser (`1280×800+`) and confirm zero visual regression to the PC interface.
   - **Mobile:** Test in DevTools mobile view (`390×844`) and Android APK (`APP_DB_DRIVER=sqlite`).
