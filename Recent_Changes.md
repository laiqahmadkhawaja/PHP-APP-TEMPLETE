# Recent Changes Summary (Chair Factory ERP)

## 1. Hybrid Sync Bridge for InfinityFree & Cookie-Protected Hosts (`f657080`)
**Problem:** Cross-origin `fetch()` calls from the offline Android WebView (`127.0.0.1`) to InfinityFree-hosted sites (such as `https://stylemoldedfurniture.site.je`) were blocked by CORS preflight (`OPTIONS`) and missing host cookies (`__test`).

**Changes:**
- [`android/app/src/main/java/com/stylemolded/chairerp/MainActivity.java`](android/app/src/main/java/com/stylemolded/chairerp/MainActivity.java)
  - Added `httpPostJsonAsync(reqId, urlStr, jsonBody)` on `AndroidBridge` using Java `HttpURLConnection`, attaching `CookieManager.getInstance().getCookie(urlStr)` and the WebView `User-Agent` (avoiding browser CORS preflight).
  - Added `openOnlineSite(urlStr)` and `allowedOnlineHost` support in `shouldOverrideUrlLoading` + `CookieManager.getInstance().flush()` in `onPageFinished`, allowing the user to open the online site inside the WebView once to establish the browser session cookie.
- [`assets/app.js`](assets/app.js)
  - Added `remotePostJson(url, payload)` to route sync requests through `AndroidBridge.httpPostJsonAsync` when running inside the Android APK (falling back to `fetch()` in regular browsers).
  - Added HTML-response detection with a clear prompt if a host requires an initial browser visit.
  - Added the **🌐 Open Online Site** button in the Hybrid Cloud Sync modal.

**Usage:**
1. Open **Hybrid Cloud Sync** in the app and tap **🌐 Open Online Site** once.
2. Once the site loads, press **Back** to return to the offline app and tap **Sync Now (Push & Pull)**.

---

## 2. Consistent APK Signing & Auto-Incrementing `versionCode` (`a2621f1`)
**Problem:** Updating the Android app showed **"App not installed"** because every GitHub Actions run generated a different random `~/.android/debug.keystore`, and `versionCode` did not always increment.

**Changes:**
- [`android/app/debug.keystore`](android/app/debug.keystore)
  - Generated and committed a fixed debug keystore (`androiddebugkey`) so all CI builds share the same signing certificate.
- [`android/app/build.gradle`](android/app/build.gradle)
  - Configured `signingConfigs.debug` to use `android/app/debug.keystore`.
- [`.github/workflows/build.yml`](.github/workflows/build.yml)
  - Updated the build script so `FINAL_VER` always increments above `PUBLISHED_VER` on every build.

**One-Time Note:**
- Uninstall the previously installed APK (exporting a backup first if needed) and install the new build once; all subsequent APK updates will install directly in-place.
