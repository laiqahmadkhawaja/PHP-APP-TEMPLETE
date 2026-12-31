# Automatic APK + Web OTA Update Guide

This guide documents the **two-tier automatic update system** for `PHP-APP-TEMPLETE` Android APKs:

1. **Tier 1 — Silent Web OTA (`www-update.zip`):** Updates PHP, HTML, CSS, JS, and assets in the background on launch whenever `commit` in `version.json` changes — zero user prompts.
2. **Tier 2 — Native APK Self-Update (`app-debug.apk`):** Automatically detects when native Android code (`MainActivity.java`, `build.gradle`, `AndroidManifest.xml`, icons) changed (`remoteVersionCode > currentVersionCode`), downloads the new APK, and launches Android's package installer.

---

## 1. Smart `versionCode` Auto-Bump in `.github/workflows/build.yml`

Only bump `versionCode` when `android/` changes (so PHP/JS-only pushes trigger fast Web OTA instead of full APK reinstalls):

1. Set `fetch-depth: 2` in `actions/checkout@v4`.
2. Before packaging `assets/www`, resolve `versionCode`:
   ```bash
   GRADLE_VER=$(grep -oE 'versionCode [0-9]+' android/app/build.gradle | head -n1 | awk '{print $2}')
   GRADLE_VER=${GRADLE_VER:-1}
   PUBLISHED_VER=$(curl -fsSL "https://github.com/${GITHUB_REPOSITORY}/releases/download/latest/version.json" 2>/dev/null | grep -oE '"versionCode"\s*:\s*[0-9]+' | grep -oE '[0-9]+' || echo "0")
   PUBLISHED_VER=${PUBLISHED_VER:-0}
   ANDROID_CHANGED=""
   if git rev-parse --verify HEAD~1 >/dev/null 2>&1; then
     ANDROID_CHANGED=$(git diff --name-only HEAD~1 HEAD -- android/ || true)
   fi
   FINAL_VER=$GRADLE_VER
   if [ "$PUBLISHED_VER" -gt "$FINAL_VER" ]; then
     FINAL_VER=$PUBLISHED_VER
   fi
   if [ -n "$ANDROID_CHANGED" ] && [ "$GRADLE_VER" -le "$PUBLISHED_VER" ]; then
     FINAL_VER=$((PUBLISHED_VER + 1))
   fi
   sed -i -E "s/versionCode [0-9]+/versionCode ${FINAL_VER}/" android/app/build.gradle
   ```
3. Write `versionCode` into `version.json`:
   ```bash
   echo '{"commit":"'"${GITHUB_SHA}"'","versionCode":'"${FINAL_VER}"'}' > version.json
   ```

---

## 2. Manifest & `FileProvider` Setup

1. Add `REQUEST_INSTALL_PACKAGES` to `android/app/src/main/AndroidManifest.xml`:
   ```xml
   <uses-permission android:name="android.permission.REQUEST_INSTALL_PACKAGES" />
   ```
2. Ensure `android/app/src/main/res/xml/file_paths.xml` exposes `cache-path` (both `apk_cache` and `shared_files`):
   ```xml
   <?xml version="1.0" encoding="utf-8"?>
   <paths xmlns:android="http://schemas.android.com/apk/res/android">
       <cache-path name="apk_cache" path="." />
       <cache-path name="shared_files" path="shared/" />
       <files-path name="app_files" path="." />
   </paths>
   ```
3. Ensure `<provider>` is registered in `AndroidManifest.xml`:
   ```xml
   <provider
       android:name="androidx.core.content.FileProvider"
       android:authorities="${applicationId}.fileprovider"
       android:exported="false"
       android:grantUriPermissions="true">
       <meta-data
           android:name="android.support.FILE_PROVIDER_PATHS"
           android:resource="@xml/file_paths" />
   </provider>
   ```

---

## 3. Native APK Update Logic in `MainActivity.java`

1. Define `OTA_APK_URL`:
   ```java
   private static final String OTA_APK_URL = "https://github.com/<OWNER>/<REPO>/releases/download/latest/app-debug.apk";
   ```
2. Inside `checkAndApplyOtaUpdate(File wwwDir)`, check `versionCode` **before** or alongside `www-update.zip`:
   ```java
   long remoteVersionCode = remoteObj.optLong("versionCode", 0);
   long currentVersionCode = Build.VERSION.SDK_INT >= Build.VERSION_CODES.P
       ? getPackageManager().getPackageInfo(getPackageName(), 0).getLongVersionCode()
       : getPackageManager().getPackageInfo(getPackageName(), 0).versionCode;

   if (remoteVersionCode > currentVersionCode) {
       downloadAndInstallApk(remoteVersionCode);
       return; // New APK brings updated www/ assets too
   }
   ```
3. Implement `downloadAndInstallApk(long remoteVersionCode)`:
   ```java
   private void downloadAndInstallApk(long remoteVersionCode) {
       try {
           setStatus("نئی ایپ اپڈیٹ ڈاؤن لوڈ ہو رہی ہے...\nDownloading App Update (v" + remoteVersionCode + ")...");
           HttpURLConnection conn = (HttpURLConnection) new URL(OTA_APK_URL).openConnection();
           conn.setConnectTimeout(5000);
           conn.setReadTimeout(30000);
           conn.setInstanceFollowRedirects(true);
           if (conn.getResponseCode() != 200) {
               conn.disconnect();
               return;
           }

           File apkFile = new File(getCacheDir(), "update.apk");
           try (InputStream is = new BufferedInputStream(conn.getInputStream());
                FileOutputStream fos = new FileOutputStream(apkFile)) {
               byte[] buf = new byte[8192];
               int len;
               while ((len = is.read(buf)) > 0) {
                   fos.write(buf, 0, len);
               }
           }
           conn.disconnect();

           runOnUiThread(() -> {
               if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O && !getPackageManager().canRequestPackageInstalls()) {
                   Toast.makeText(this, "Please allow 'Install unknown apps' to finish updating", Toast.LENGTH_LONG).show();
                   Intent permIntent = new Intent(android.provider.Settings.ACTION_MANAGE_UNKNOWN_APP_SOURCES,
                           Uri.parse("package:" + getPackageName()));
                   startActivity(permIntent);
                   return;
               }
               Uri apkUri = FileProvider.getUriForFile(this, getPackageName() + ".fileprovider", apkFile);
               Intent installIntent = new Intent(Intent.ACTION_VIEW);
               installIntent.setDataAndType(apkUri, "application/vnd.android.package-archive");
               installIntent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_GRANT_READ_URI_PERMISSION);
               startActivity(installIntent);
           });
       } catch (Exception e) {
           appendLog("APK update skipped: " + e.getMessage());
       }
   }
   ```

---

## 4. Important Rules for APK Self-Updates
- **Signing consistency:** Android rejects an update if the new APK's signing key differs from the installed APK's key. Always sign releases with the same keystore (or debug key consistently in CI).
- **Fast offline fallback:** Keep `setConnectTimeout(2500)` on `version.json` so offline launches never stall.
- **Database safety:** User data lives in `getFilesDir()/<app>.db`, which Android preserves across APK updates.
