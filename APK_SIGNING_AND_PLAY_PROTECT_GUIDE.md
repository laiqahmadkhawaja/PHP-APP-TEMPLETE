# Fix "App Not Installed" & Google Play Protect Warnings in `PHP-APP-TEMPLETE`

## Why These Errors Happen
1. **"App not installed" on Auto-Update**:
   - `gradle assembleDebug` uses `~/.android/debug.keystore`, which is **randomly regenerated on every GitHub Actions runner**.
   - Android rejects updating an installed APK if the new APK has a different signing certificate (`INSTALL_FAILED_UPDATE_INCOMPATIBLE`).
2. **Google Play Protect "Unsafe app blocked" Warning**:
   - Debug builds (`app-debug.apk`) have `android:debuggable="true"` and ephemeral debug keys, which trigger Play Protect warnings when sideloaded.
3. **Silent Install Failure on Android 8+**:
   - If the user hasn't granted **"Install unknown apps"** (`REQUEST_INSTALL_PACKAGES`) for the app yet, launching the APK installer can fail or be blocked.

---

## Solution (3 Steps)

### Step 1: Configure Consistent Release Signing (`android/app/build.gradle`)
```groovy
signingConfigs {
    release {
        def ksFile = file("release.keystore")
        if (ksFile.exists()) {
            storeFile ksFile
            storePassword System.getenv("KEYSTORE_PASSWORD") ?: "AppRelease2026!"
            keyAlias System.getenv("KEY_ALIAS") ?: "app_release"
            keyPassword System.getenv("KEY_PASSWORD") ?: "AppRelease2026!"
            enableV1Signing true
            enableV2Signing true
            enableV3Signing true
        }
    }
}

buildTypes {
    release {
        minifyEnabled false
        if (file("release.keystore").exists()) {
            signingConfig signingConfigs.release
        }
    }
}
```

### Step 2: Cache/Use a Persistent Keystore & Build `assembleRelease` (`.github/workflows/build.yml`)
1. Cache `android/app/release.keystore` with `actions/cache@v4` (or decode `secrets.KEYSTORE_BASE64`).
2. Generate `release.keystore` once with `keytool` if not cached.
3. Run `gradle assembleRelease --no-daemon` and upload `android/app/build/outputs/apk/release/app-release.apk`.

### Step 3: Check `canRequestPackageInstalls()` Before Installing (`MainActivity.java`)
- Point `OTA_APK_URL` to `.../releases/download/latest/app-release.apk`.
- Before launching `ACTION_VIEW` for `update.apk`:
  ```java
  if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O && !getPackageManager().canRequestPackageInstalls()) {
      pendingApkInstall = apkFile;
      startActivity(new Intent(Settings.ACTION_MANAGE_UNKNOWN_APP_SOURCES, Uri.parse("package:" + getPackageName())));
      return;
  }
  ```
- In `onResume()`, resume `launchApkInstaller(pendingApkInstall)` automatically once the user grants permission.

*(Note: If you previously installed `app-debug.apk` signed with a debug key, uninstall it once — your data in `Documents/<AppName>/` is preserved — and install `app-release.apk`. Every future `app-release.apk` update will install cleanly without signature conflicts.)*
