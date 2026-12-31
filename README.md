# PHP App to Offline Android APK Template

Turn any PHP/MySQL web application into a **fully offline Android APK** with embedded **PHP 8.3 + SQLite3** and **automatic GitHub Releases OTA updates**.

## For AI Agents
Read [`TEMPLATE_AGENT_GUIDE.md`](./TEMPLATE_AGENT_GUIDE.md) and [`HYBRID_ARCHITECTURE_GUIDE.md`](./HYBRID_ARCHITECTURE_GUIDE.md) before making any changes.
- When adapting an existing PC PHP/MySQL app, **preserve the PC desktop interface** and build a separate mobile version (`mobile/`) following [`HYBRID_ARCHITECTURE_GUIDE.md`](./HYBRID_ARCHITECTURE_GUIDE.md).
- Before finishing, verify every item in [`MOBILE_QUALITY_CHECKLIST.md`](./MOBILE_QUALITY_CHECKLIST.md) (native download/print/share, unclipped ledger exports, unique icon/palette/layout).
- For two-tier Web OTA (`www-update.zip`) + Native APK self-updates (`versionCode`), follow [`APK_AUTO_UPDATE_GUIDE.md`](./APK_AUTO_UPDATE_GUIDE.md).

## Included Components
- `android/` — Android WebView + embedded PHP server wrapper (`MainActivity.java`)
- `.github/workflows/build.yml` — Automated NDK PHP 8.3 + SQLite3 cross-compilation, APK build, and rolling OTA release
- `config/sqlite_mysqli.php` — Lightweight `mysqli`-compatible wrapper over `PDO('sqlite:...')`
- `assets/vendor/fonts/` — Offline bundled **Gulzar** (Urdu Nastaliq) + **Inter** fonts (`fonts.css` + `.woff2`)
- `assets/css/rtl.css` — Urdu RTL typography, Nastaliq line-height fixes, and LTR numeric/date input rules
- `TEMPLATE_AGENT_GUIDE.md` — Complete agent setup & migration playbook

## Urdu / RTL Support (Quick Summary)
If your app supports Urdu, include `assets/vendor/fonts/fonts.css` and `assets/css/rtl.css`, set `<body dir="rtl">` in Urdu mode, and keep numeric/amount/phone/date inputs LTR (`rtl.css` handles this automatically). See Section 5 of [`TEMPLATE_AGENT_GUIDE.md`](./TEMPLATE_AGENT_GUIDE.md) for full details.
