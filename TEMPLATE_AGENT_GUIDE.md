# PHP-to-Offline-Android-APK Template — AI Agent Setup & Migration Guide

> **For AI Agents:** Read this entire document before modifying any files. When the user points you to a project created from `https://github.com/laiqahmadkhawaja/PHP-APP-TEMPLETE.git` and asks you to adapt an existing PHP/MySQL web application into an offline Android APK with automatic OTA updates, follow every step and rule below strictly.

---

## 1. Architecture Overview

This template packages a standard **PHP + MySQL** web application into a **fully offline Android APK** with **Rolling OTA (Over-The-Air) Updates**:

1. **Embedded PHP 8.3 + SQLite3 (`libphp_cli.so`)**: Cross-compiled for Android `arm64-v8a` (Bionic libc) using Android NDK inside GitHub Actions.
2. **Android WebView Shell (`MainActivity.java`)**:
   - Extracts `assets/www/` to internal app storage on first run (or on OTA update).
   - Checks GitHub Releases (`latest` tag) for `version.json` & `www-update.zip` when online (fast timeout if offline).
   - Starts the embedded PHP built-in web server on `http://127.0.0.1:<PORT>/` with SQLite environment variables.
   - Loads the app inside a full-screen `WebView` with print support (`PrintManager`) and camera/permissions support.
3. **GitHub Actions CI/CD (`.github/workflows/build.yml`)**:
   - Compiles & caches `libphp_cli.so` (ARM64 Bionic).
   - Packages PHP files into `android/app/src/main/assets/www/` and `www-update.zip`.
   - Builds the Android APK (`gradle assembleDebug --no-daemon`).
   - Publishes the APK, `www-update.zip`, and `version.json` to the `latest` GitHub Release on every push to `main`.

---

## 2. Critical Pitfalls & Fixed Bugs (DO NOT REINTRODUCE)

These issues were encountered and solved during development. **Never undo or break these configurations:**

1. **Use Android NDK (Bionic) PHP Binary — Never Glibc:**
   - Standard Linux/Termux/glibc PHP binaries crash on Android with `SIGSYS` (signal 159) due to seccomp syscall restrictions.
   - Keep the NDK cross-compilation step in `.github/workflows/build.yml` (targeting `aarch64-linux-android24-clang`, `--host=aarch64-linux-android`, static SQLite3).
   - Keep any Bionic compatibility fixes (`ext/standard/dns.c` / `php_config.h` macro undefs / `getdtablesize` & `mblen` shims if present in `build.yml`).
2. **`useLegacyPackaging = true` in `android/app/build.gradle`:**
   - `libphp_cli.so` is executed as a binary from `getApplicationInfo().nativeLibraryDir`.
   - `packaging { jniLibs { useLegacyPackaging = true } }` **must** remain enabled so Android extracts `.so` files onto disk instead of keeping them compressed inside the APK.
3. **AGP 8.2+ `BuildConfig` Issue:**
   - Do **not** use `BuildConfig.VERSION_CODE` or `BuildConfig.VERSION_NAME` in `MainActivity.java` unless `buildFeatures { buildConfig = true }` is explicitly enabled in `android/app/build.gradle`. Prefer `PackageManager` (`getPackageInfo`) or remove unused `BuildConfig` references.
4. **PHP Session & Temp Directories on Android:**
   - Android has no `/tmp` writable by apps. `MainActivity.java` **must** pass `-d session.save_path=...`, `-d upload_tmp_dir=...`, and `-d sys_temp_dir=...` pointing inside `getFilesDir()` / `getCacheDir()` when launching `libphp_cli.so`.
5. **Android SDK Manager in GitHub Actions:**
   - Do **not** pass deprecated `--tools` flags to `sdkmanager`. Keep `"platform-tools" "platforms;android-34" "build-tools;34.0.0" "ndk;26.3.11579264"`.
6. **Cleartext Localhost Traffic:**
   - Keep `android:usesCleartextTraffic="true"` in `AndroidManifest.xml` so `WebView` can load `http://127.0.0.1:<PORT>/`.
7. **Missing `glob()` on Android Bionic API 24 (`config/android_compat.php`):**
   - `libphp_cli.so` is cross-compiled against Android API 24 (`minSdk 24`), and Bionic `libc` did not include `glob(3)` until API 28 — so PHP's native `glob()` is undefined at runtime (`Call to undefined function glob()`).
   - **Never delete `config/android_compat.php`** and keep `-d auto_prepend_file=<www>/config/android_compat.php` in `MainActivity.java` `bootOfflineServer()` so `glob()` and `GLOB_*` constants are always polyfilled automatically on every request.

---

## 3. Step-by-Step Customization Checklist for Every New App

> **Design Identity & Preserve PC Interface (Never Clone / Never Overwrite):**
> - **Preserve PC Interface:** When adapting an existing PHP/MySQL web app, **NEVER overwrite or destroy its PC/Desktop layout** (sidebar, multi-column tables, hotkeys). Follow [`HYBRID_ARCHITECTURE_GUIDE.md`](./HYBRID_ARCHITECTURE_GUIDE.md) (modeled on `laiqahmadkhawaja/Kiryana`) so the exact same codebase runs cleanly on **PC (`>= 768px`, MySQL)** and **Android APK (`< 768px` responsive drawer, SQLite3)**.
> - **Unique Brand Identity:** Only use [`UI_DESIGN_GUIDE.md`](./UI_DESIGN_GUIDE.md) for brand-new mobile-only apps, and **always** give every app its own **unique App Icon**, **domain-appropriate color palette**, **distinct card styling**, and **tailored navigation/layout**. Never leave the default Kiryana shop icon or `#166534` / `#134632` green colors.

When setting up a new app from this template, gather or confirm the following values (ask the user only if ambiguous, otherwise derive cleanly from the repo/app name):
- **App Name** (e.g. `Clinic POS`)
- **Application ID / Namespace** (e.g. `com.yourcompany.clinicpos` — MUST be unique per app so multiple apps can be installed on the same Android device)
- **GitHub Owner & Repo Name** (e.g. `laiqahmadkhawaja/ClinicPOS`)
- **Local PHP Server Port** (e.g. `18081` — use a unique port if multiple apps may run on the same device)
- **SQLite Database Filename** (e.g. `clinic.db`)
- **Brand Palette & Icon Concept** (unique primary/accent colors + domain-specific icon)

### Step A: Update App Icon & Android Theme Colors (Mandatory)
**Never leave the template's default Kiryana shop awning icon or `#166534` green theme.**
1. **If the user provided a logo image** in the PHP project (e.g. `assets/logo.png`), generate/resize `ic_launcher.png` and `ic_launcher_round.png` into `android/app/src/main/res/mipmap-mdpi/`, `mipmap-hdpi/`, `mipmap-xhdpi/`, `mipmap-xxhdpi/`, `mipmap-xxxhdpi/` (or reference it cleanly in adaptive icon XML).
2. **If no image is provided**, design a **custom vector launcher icon** representing the new app's domain (e.g., chair/factory for furniture, medical cross/stethoscope for clinic, book/cap for school, box/gear for inventory):
   - Update `android/app/src/main/res/drawable/ic_launcher_background.xml` with the new app's brand gradient/colors.
   - Update `android/app/src/main/res/drawable/ic_launcher_foreground.xml` with a clean `<vector>` icon centered in the `24..84` safe zone of the `108dp × 108dp` viewport.
   - Update `android/app/src/main/res/drawable/ic_launcher_legacy.xml` to match.
3. **Update `android/app/src/main/res/values/styles.xml`:**
   - Replace `colorPrimary`, `colorPrimaryDark`, and `colorAccent` (`#166534` / `#14532d`) with the new app's brand colors.

### Step B: Update `android/app/build.gradle`
1. Update `namespace` and `defaultConfig.applicationId` to the new unique ID (e.g. `com.yourcompany.clinicpos`).
2. Set `versionCode 1` and `versionName "1.0.0"` (or increment as needed).
3. Verify `compileSdk 34`, `minSdk 24`, `targetSdk 34`, `abiFilters "arm64-v8a"`, Java 17, and `useLegacyPackaging = true` are intact.

### Step C: Update `android/app/src/main/res/values/strings.xml` & `AndroidManifest.xml`
1. Set `<string name="app_name">NEW APP NAME</string>` in `strings.xml`.
2. In `AndroidManifest.xml`:
   - Ensure permissions match the app's needs (`INTERNET`, `ACCESS_NETWORK_STATE`, and `CAMERA` if the app uses a webcam/barcode scanner).
   - Ensure `android:usesCleartextTraffic="true"` is set.
   - Check any `FileProvider` authorities if present and update them to `${applicationId}.fileprovider`.

### Step D: Update `MainActivity.java` & Java Package Directory
1. Move `MainActivity.java` from the old package folder (e.g. `android/app/src/main/java/com/kiryana/pos/MainActivity.java`) to match the new `applicationId` (e.g. `android/app/src/main/java/com/yourcompany/clinicpos/MainActivity.java`) and delete the empty old package folders.
2. Update `package ...;` on line 1 of `MainActivity.java`.
3. Update these constants/references in `MainActivity.java`:
   - `PORT` (unique port, e.g. `18081`)
   - `OTA_VERSION_URL` -> `https://github.com/<OWNER>/<REPO>/releases/download/latest/version.json`
   - `OTA_ZIP_URL` -> `https://github.com/<OWNER>/<REPO>/releases/download/latest/www-update.zip`
   - `dbFile` -> `new File(getFilesDir(), "<app_name>.db")`
   - `SharedPreferences` -> `getSharedPreferences("<app_name>_prefs", MODE_PRIVATE)`
   - Environment variables passed to PHP `ProcessBuilder`:
     - `env.put("APP_DB_DRIVER", "sqlite");`
     - `env.put("APP_SQLITE_PATH", dbFile.getAbsolutePath());`
     *(Also keep compatibility if your PHP `db.php` checks `APP_DB_DRIVER` / `APP_SQLITE_PATH`.)*
   - Loading/status UI text (`loadingText.setText(...)` and `setStatus(...)`) with the new app name.
   - Print job name in `createPrintDocumentAdapter("<NewApp>-Receipt")`.

---

## 4. Converting the Existing PHP/MySQL App to Support SQLite3 Offline

Your PHP app must run **both** on standard MySQL (PC/WAMP/Online server) **and** on SQLite3 (inside the Android APK) without breaking existing functionality.

### Step E1: Dual-Mode Database Layer
1. **If the app uses `mysqli`:**
   - Include a lightweight `mysqli`-over-`PDO('sqlite:...')` wrapper (like `config/sqlite_mysqli.php` with `SqliteMysqliConn` and `SqliteMysqliResult`) so existing `$conn->query()`, `$conn->real_escape_string()`, `$conn->insert_id`, `$conn->affected_rows`, `$res->fetch_assoc()`, `$res->num_rows`, and transactions work seamlessly on SQLite.
   - In the DB config file (e.g. `config/db.php`), detect the driver via environment variables:
     ```php
     $db_driver = getenv('APP_DB_DRIVER') ?: (getenv('APP_SQLITE_PATH') ? 'sqlite' : (extension_loaded('mysqli') ? 'mysql' : 'sqlite'));
     ```
   - When `$db_driver === 'sqlite'`:
     - Read `$sqlite_path = getenv('APP_SQLITE_PATH') ?: (__DIR__ . '/../database/app.db');`
     - Enable `PRAGMA journal_mode = WAL;` and `PRAGMA synchronous = NORMAL;`.
     - If `!file_exists($sqlite_path) || filesize($sqlite_path) === 0`, automatically run the schema/seed script (`setup.php` or `install.php`) once so the app works out-of-the-box on first APK launch.
2. **If the app uses `PDO`:**
   - Switch DSN cleanly between `mysql:host=...;dbname=...` and `sqlite:$sqlite_path` based on `APP_DB_DRIVER` / `APP_SQLITE_PATH`.

### Step E2: MySQL → SQLite3 SQL Dialect Audit
Scan **all** `.php` and `.sql` files in the project (especially `setup.php`, migrations, reports, AJAX handlers) and fix MySQL-only SQL syntax so queries work on both MySQL and SQLite (or branch cleanly where needed):

| MySQL Syntax | SQLite3 Equivalent / Dual-Safe Fix |
|---|---|
| `INT AUTO_INCREMENT PRIMARY KEY` | `INTEGER PRIMARY KEY AUTOINCREMENT` |
| `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4` | Remove table options in SQLite `CREATE TABLE` |
| `ENUM('a','b')` | `TEXT` |
| `TINYINT(1)` / `DECIMAL(10,2)` | `INTEGER` / `REAL` (or `NUMERIC`) |
| `ON UPDATE CURRENT_TIMESTAMP` | Remove in SQLite DDL; update `updated_at` in PHP `UPDATE` queries |
| `NOW()` | `CURRENT_TIMESTAMP` (in DDL/INSERT) or `date('Y-m-d H:i:s')` bound from PHP |
| `CURDATE()` | `date('now', 'localtime')` (SQLite) or `date('Y-m-d')` bound from PHP |
| `INSERT IGNORE INTO ...` | `INSERT OR IGNORE INTO ...` (SQLite) or handle in `SqliteMysqliConn` |
| `ON DUPLICATE KEY UPDATE ...` | `ON CONFLICT(...) DO UPDATE SET ...` (SQLite 3.24+) |
| `CONCAT(a, b)` | `(a || b)` in SQLite, or concatenate in PHP |
| `DATE_FORMAT(col, '%Y-%m')` | `strftime('%Y-%m', col)` in SQLite |
| `SHOW TABLES LIKE '...'` | `SELECT name FROM sqlite_master WHERE type='table' AND name='...'` |
| `TRUNCATE TABLE x` | `DELETE FROM x` |
| `LOCK TABLES` / `SET FOREIGN_KEY_CHECKS` | Skip/no-op in SQLite (`PRAGMA foreign_keys = OFF;` if needed) |

### Step E3: PHP Extensions & Functions Compatibility
Remember that the embedded Android PHP 8.3 CLI is compiled with:
- `--enable-cli`, `--enable-session`, `--enable-ctype`, `--enable-filter`, `--enable-mbstring` (without mbregex), `--enable-pdo`, `--with-pdo-sqlite`, `--with-sqlite3`.
- **`glob()` Compatibility:** Android API 24 Bionic `libc` lacks `glob(3)`, so `libphp_cli.so` does not have native `glob()`. Keep `config/android_compat.php` and the `-d auto_prepend_file=...` flag in `MainActivity.java` intact so `glob()` works automatically across all PHP files.
- **Check the PHP codebase** for dependencies on missing extensions (e.g. `gd`, `curl`, `zip`, `intl`, `mysqli` without wrapper, `mb_ereg_*`). Replace or guard any calls to unavailable extensions so the app never fatal-errors on Android.

---

## 5. Urdu & RTL Offline Support (For Urdu-Enabled Apps)

If the app supports **Urdu** (or bilingual English/Urdu), **never** load Google Fonts from a CDN — the APK must work 100% offline. Use the bundled local font & RTL assets included in this template:

1. **Bundled Offline Fonts (`assets/vendor/fonts/`):**
   - `assets/vendor/fonts/fonts.css` + `font_0.woff2` … `font_9.woff2` bundle **Gulzar** (Nastaliq Urdu/Arabic) and **Inter** (Latin/digits) locally.
   - Always include `<link rel="stylesheet" href="assets/vendor/fonts/fonts.css">` in your `<head>`.
2. **Urdu RTL Stylesheet (`assets/css/rtl.css`):**
   - Set `<body dir="rtl">` when Urdu is active and load `assets/css/rtl.css`.
   - **Nastaliq Line-Height & Clipping Fix:** Nastaliq fonts (`Gulzar`) have tall ascenders/descenders and get clipped if default Bootstrap line-heights or `overflow: hidden` are used. `rtl.css` applies:
     - `body[dir="rtl"]`: `font-family: 'Gulzar', 'Alvi Nastaleeq', 'UrduNastaliq', 'Jameel Noori Nastaleeq', 'Urdu Typesetting', Tahoma, Arial, sans-serif; line-height: 1.25;`
     - Proper `line-height` and vertical padding on headings (`1.15`), table headers (`1.45`), table cells (`1.35`), buttons (`1.3`), and form inputs (`1.2`).
   - **Keep Numeric, Phone, Amount & Date Inputs LTR in Urdu Mode:**
     - `rtl.css` forces `direction: ltr !important; text-align: left !important; unicode-bidi: plaintext;` on `input[type="number"]`, `tel`, `date`, `time`, `datetime-local`, `input[inputmode="decimal"]`, `input[inputmode="numeric"]`, `.ltr-input`, and `.amount-input` so cursor movement, decimals, and backspace work naturally.
   - **HTML/UTF-8:** Ensure `<meta charset="UTF-8">` is in `<head>`, PHP files are saved as UTF-8, and SQLite/MySQL strings use UTF-8 (`utf8mb4` on MySQL; SQLite is UTF-8 by default).

---

## 6. Thermal Printing (Local PC USB, Bluetooth, Pictures, PDFs & Ledgers)

When the app includes receipt, invoice, voucher, or ledger printing (58mm or 80mm thermal printers), implement printing **generically** so it works across **Bluetooth (Android APK)**, **Local PC USB Printer (Windows Share over Wi-Fi)**, and **System / PDF Print**:

### 6.1 Local PC USB Printer (No Printer Wi-Fi Required)
A USB thermal printer connected to a Windows PC (WAMP) can receive print jobs from mobile devices on the same Wi-Fi (or USB Tethering):
1. **Windows Printer Sharing + Firewall (`allow_mobile_print.bat`):**
   - Share the USB printer in Windows (*Printer Properties → Sharing → Share this printer*, e.g. `POS58` or `POS-80C`).
   - Run the included `allow_mobile_print.bat` as Administrator on the PC to open **Port `80`** in Windows Firewall (required when Wi-Fi is on `Public` profile).
2. **CORS Headers on PHP API:**
   - Add CORS headers (`Access-Control-Allow-Origin: *`, `Access-Control-Allow-Methods: GET, POST, OPTIONS`, `Access-Control-Allow-Headers: Content-Type`) and handle `OPTIONS` preflight (`204`) so the offline Android APK (`http://127.0.0.1:<PORT>`) can `fetch()` print jobs to the PC's WAMP URL (`http://<PC-IP>/<AppFolder>/api.php`).
3. **Backend Print Endpoints:**
   - **`print_local`**: Accepts `{ escpos_base64, local_printer_share }`, validates share name (`^[A-Za-z0-9 _.-]+$` → `\\127.0.0.1\<share>` or UNC `\\host\share`), writes raw bytes to a temp `.bin` file, executes `cmd /c copy /b <tmpFile> <shareTarget>`, and deletes the temp file.
   - **`print_local_pdf`**: Accepts `{ pdf_base64, header_escpos_base64, local_printer_share }`, optionally sends the ESC/POS shop header first, writes the PDF to a temp file, and prints via PowerShell `Start-Process -FilePath <tmpPdf> -Verb PrintTo -ArgumentList <PrinterName> -Wait`.
4. **Settings UI:**
   - Store `local_printer_share` (Windows Share Name) and `local_print_url` (optional PC IP/URL for Android APK mode; leave empty when opened directly in a mobile browser at `http://<PC-IP>/<AppFolder>`), with a **Test PC Print** button.
   - Expose **PC USB Print** alongside **Bluetooth Print** and **System / PDF Print** in **all** print modals (bills, receipts, vouchers, ledgers, pictures, and PDFs).

### 6.2 Paper Width (58mm vs 80mm) & Auto-Cutter Feed Fix
1. **Dynamic Column & Image Width:**
   - **58mm** printers use **32 columns** (and `384px` raster image width).
   - **80mm** printers (e.g., share/model name matching `/80/i` or `paper_cols === 48`) use **48 columns** (and `576px` raster image width).
   - Never hardcode 32-char separators if an 80mm printer is configured; compute `padLine()` and `=` / `-` separators from the active column count.
2. **Prevent Footer Clipping on Auto-Cutter Printers:**
   - Auto-cutter blades sit ~12–15mm above the print head. Sending `GS V 0x00` immediately after the footer cuts off the footer and leaves it at the top of the *next* receipt.
   - Always feed 5 lines (`ESC d 5` = `0x1B 0x64 0x05`) and use `GS V 0x42 0x00` (`0x1D 0x56 0x42 0x00`) at the end of every receipt, voucher, ledger, and image print.

### 6.3 Always Include Shop Header & Full-Black Picture Text
1. **Mandatory Shop Header:**
   - Every printed output — including **uploaded pictures, gallery/app-shared receipt screenshots, PDFs, and ledgers** — must prepend the app's configured **Shop/Business Header** (name, address, phone) on top (and optional footer at bottom).
2. **Full-Black Adaptive Thresholding for Images (`GS v 0`):**
   - When converting an image/screenshot to ESC/POS raster bitmap (`GS v 0`) on `<canvas>`, do **not** use a single fixed threshold (which makes light-gray or colored screenshot text faint/broken).
   - Compute pixel luminance and apply an integral-image **local adaptive threshold** (e.g. `lum < 155 || (lum < 225 && lum < localMean - 16)`) so text in phone screenshots prints **solid full black** while keeping backgrounds clean white.

### 6.4 Prevent `blob:` PDF Error in Android WebView
- **Never** render a user-picked `blob:` PDF URL inside `<iframe src="blob:...">` in Android WebView — WebView delegates it to `DownloadListener` and fails with `Download error: unknown protocol: blob`.
- Instead, display a clean PDF summary card (Shop Header, filename, size) with **PC USB Print** (reading the `File`/URL as Base64 via `FileReader` to `print_local_pdf`) and **System / PDF Print** buttons.

### 6.5 Ledger / Statement Printing
- On any Customer/Party/Account Ledger view, include a **Print Ledger** button that opens the standard print modal with Shop Header, party details, chronological entries, net balance, and footer formatted for thermal/PDF printing.

---

## 7. Update `.github/workflows/build.yml`

1. Verify `rsync` excludes in the packaging step:
   - Exclude `.git`, `.github`, `android`, `backups`, `database/*.db*`, `*.log`, and any large dev-only folders (`node_modules`, `tests`, etc.).
2. Update the artifact upload `name` (e.g. `ClinicPOS-Offline-APK`).
3. Ensure `permissions: contents: write` is present so `softprops/action-gh-release@v2` can publish the `latest` rolling OTA release.

---

## 8. Verification & Push Procedure

Before pushing to GitHub:
1. **PHP Syntax Check:** Run `php -l` on all modified `.php` files to ensure zero syntax errors.
2. **SQLite Smoke Test (if PHP CLI is available locally):** Point `APP_DB_DRIVER=sqlite` and `APP_SQLITE_PATH` to a temp `.db` file and verify `setup.php` + `index.php` / `login.php` execute without SQLite errors.
3. **Git Check:** Ensure no local `.db`, `.log`, or `android/app/src/main/assets/www/` build artifacts are committed to git (`.gitignore` should exclude them).
4. **Push to `main`:**
   ```bash
   git add -A
   git commit -m "Configure Android offline APK & SQLite support for <AppName>"
   git push origin main
   ```
5. Monitor GitHub Actions (`build-apk` job) until it passes and confirm the `latest` Release contains `app-debug.apk`, `www-update.zip`, and `version.json`.
