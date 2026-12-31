# Mobile App Quality & Pre-Release Checklist

> **For AI Agents:** Run through **every** item below before considering a `PHP-APP-TEMPLETE` mobile app complete.

---

## 1. Desktop Isolation & Hybrid Architecture
- [ ] **PC/Desktop UI untouched:** Original desktop `.php` pages, CSS, layout, tables, and hotkeys work identically on PC (`http://localhost/<App>/`).
- [ ] **Separate mobile version (`mobile/`):** Mobile app lives in `mobile/` (sharing `config/db.php` and business logic), and `MainActivity.java` `BASE_URL` points to `http://127.0.0.1:<PORT>/mobile/`.
- [ ] **Client features confirmed or defaulted:** Asked/suggested PDF/Image download, native sharing, and printing options (or implemented complete smart defaults).

## 2. Unique Brand Identity (No Cloning)
- [ ] **Custom Android Launcher Icon:** Replaced `ic_launcher_background.xml`, `ic_launcher_foreground.xml`, `ic_launcher_legacy.xml`, and `values/styles.xml` (`colorPrimary`, `colorPrimaryDark`, `colorAccent`) — no Kiryana shop icon or `#166534` green left behind.
- [ ] **Unique Color Palette & Card Styling:** Chose domain-appropriate `--brand-primary`, `--brand-dark`, `--brand-accent`, and card styles (not cloned from RaseedKhata/ClearWallet).
- [ ] **Domain-Tailored Layout & Tabs:** Navigation tabs and dashboard blocks match the app's actual workflow.

## 3. Native Download, Print & Share (AndroidBridge)
- [ ] **Native Download (PDF & Image):** Bills, receipts, ledgers, and reports can be downloaded directly to Android `Downloads/` via `AndroidBridge.saveBase64ToDownloads(...)` (never relying on `blob:` URLs or `<iframe src="blob:...">`).
- [ ] **Native Share (PDF & Image):** Bills, receipts, and ledgers can be shared directly to WhatsApp/other apps via `AndroidBridge.shareBase64File(...)` (`FileProvider` configured in `AndroidManifest.xml` + `res/xml/file_paths.xml`).
- [ ] **Native Print:** Supports Android `PrintManager` (`AndroidBridge.printPage()`), Bluetooth ESC/POS (if thermal printer is used), and PC USB Wi-Fi (`print_local` / `print_local_pdf`).

## 4. Full-Page Unclipped Ledger & Bill Export
- [ ] **No cropped columns:** Exporting a ledger, statement, or wide bill as PNG or PDF renders an off-screen full-width (`800px+`, `overflow: visible`) container so **all columns and all rows** are visible — never a clipped mobile-viewport screenshot.
- [ ] **Business Header & Footer included:** Every downloaded, shared, or printed receipt/ledger includes the configured business name, address, phone, and footer.

## 5. Android Runtime & PHP Compatibility
- [ ] **`glob()` compatibility intact:** `config/android_compat.php` is present and `MainActivity.java` passes `-d auto_prepend_file=...` so `Call to undefined function glob()` never occurs.
- [ ] **No missing PHP extensions:** No unguarded calls to `gd`, `curl`, `zip`, `intl`, or `mb_ereg_*`.
- [ ] **No UTF-8 BOM:** All `.php` files saved as UTF-8 without BOM (`headers already sent` prevented).
- [ ] **External URL schemes handled:** `shouldOverrideUrlLoading` keeps `127.0.0.1` in WebView and opens `whatsapp://`, `wa.me`, `tel:`, `mailto:` via `Intent.ACTION_VIEW`.
- [ ] **File inputs work in WebView:** Hidden `<input type="file">` uses off-screen positioning (`.sr-file-input`), not `display: none`.
- [ ] **100% Offline:** Zero external CDN URLs (`fonts.googleapis.com`, `cdn.jsdelivr.net`, etc.).
- [ ] **RTL & Numeric LTR:** Urdu mode sets `<body dir="rtl">`, loads `assets/vendor/fonts/fonts.css` + `assets/css/rtl.css`, and keeps number/amount/phone/date inputs LTR.
- [ ] **Two-Tier Auto-Update Ready:** `version.json` publishes both `commit` and `versionCode` (auto-bumped only on `android/` changes), and `MainActivity.java` supports both Web OTA (`www-update.zip`) and APK self-update ([`APK_AUTO_UPDATE_GUIDE.md`](./APK_AUTO_UPDATE_GUIDE.md)).
