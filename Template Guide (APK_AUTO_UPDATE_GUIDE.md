# Automatic APK + Web OTA Update Guide for `PHP-APP-TEMPLETE`

This guide enables **two-tier automatic updates** in any Android APK built from `PHP-APP-TEMPLETE`:
1. **Silent Web OTA (`www-update.zip`)**: Automatically updates PHP, HTML, CSS, and JS files in the background without any user prompt.
2. **Native APK Self-Update (`app-debug.apk`)**: Automatically detects when `MainActivity.java`, `build.gradle`, or `AndroidManifest.xml` changed (via `versionCode`), downloads the new `app-debug.apk`, and opens Android's Update prompt.

---

## 1. Auto-Increment `versionCode` in `android/app/build.gradle`
```groovy

defaultConfig {


    applicationId "com.yourcompany.yourapp"


    minSdk 24


    targetSdk 34


    versionCode System.getenv('GITHUB_RUN_NUMBER') ? System.getenv('GITHUB_RUN_NUMBER').toInteger() : 1


    versionName "1.0.${System.getenv('GITHUB_RUN_NUMBER') ?: '0'}"


}

```

---

## 2. Publish `versionCode` in `.github/workflows/build.yml`
In the packaging step, include `versionCode` alongside `commit` in `version.json`:
```bash

echo '{"commit":"'"${GITHUB_SHA}"'","versionCode":'"${GITHUB_RUN_NUMBER:-1}"'}' > version.json

```

---

## 3. Add `REQUEST_INSTALL_PACKAGES` & `FileProvider` to `AndroidManifest.xml`
1. Add permission:
   ```xml
   <uses-permission android:name="android.permission.REQUEST_INSTALL_PACKAGES" />
   ```
2. Create `android/app/src/main/res/xml/file_paths.xml`:
   ```xml
   <?xml version="1.0" encoding="utf-8"?>
   <paths>
       <cache-path name="apk_cache" path="." />
       <files-path name="app_files" path="." />
   </paths>
   ```
3. Register `<provider>` inside `<application>`:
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

## 4. Check `versionCode` & Prompt APK Update in `MainActivity.java`
1. Add `OTA_APK_URL`:
   ```java
   private static final String OTA_APK_URL = "https://github.com/<OWNER>/<REPO>/releases/download/latest/app-debug.apk";
   ```
2. Inside `checkAndApplyOtaUpdate()`, compare `remoteObj.optLong("versionCode", 0)` against the installed app's `versionCode`:
   ```java
   long remoteVersionCode = remoteObj.optLong("versionCode", 0);
   long currentVersionCode = Build.VERSION.SDK_INT >= Build.VERSION_CODES.P
       ? getPackageManager().getPackageInfo(getPackageName(), 0).getLongVersionCode()
       : getPackageManager().getPackageInfo(getPackageName(), 0).versionCode;
