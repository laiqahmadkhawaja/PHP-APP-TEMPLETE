Template Update Guide: Auto versionCode Bump on Native Android Changes

This guide explains how to update the template repository's .github/workflows/build.yml so versionCode automatically increments only when android/ files change—triggering an automatic APK OTA update for users without forcing full APK downloads on PHP/JS/CSS-only updates.

How It Works
Web-only push (*.php, assets/*, etc.): android/ is unchanged, so versionCode stays equal to the currently published latest release's versionCode. The app only downloads www-update.zip.
Native Android push (android/ files modified): CI compares android/app/build.gradle against the live latest/version.json and auto-bumps versionCode to published + 1 in both the compiled APK and version.json (without creating extra CI commits).
Manual bump: If you already bumped versionCode in android/app/build.gradle above the published versionCode, CI respects your value without double-bumping.
Changes to .github/workflows/build.yml
1. Set fetch-depth: 2 on Checkout
yaml
      - name: Checkout repository
        uses: actions/checkout@v4
        with:
          fetch-depth: 2
2. Add the Resolve Android versionCode step before packaging assets/www
yaml
      - name: Resolve Android versionCode (Auto-Bump on android/ Changes)
        run: |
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
            echo "Native android/ change detected: auto-bumping versionCode $PUBLISHED_VER -> $FINAL_VER"
          else
            echo "Using versionCode=$FINAL_VER (published=$PUBLISHED_VER, gradle=$GRADLE_VER)"
          fi
          sed -i -E "s/versionCode [0-9]+/versionCode ${FINAL_VER}/" android/app/build.gradle

(Keep the existing Package ... step right after this — it reads versionCode from android/app/build.gradle into version.json.)

Native Android Fingerprint / Biometric Unlock Guide

This adds native Android BiometricPrompt unlock with:

Default-on: As soon as a 4-digit PIN is configured and the device supports biometrics, opening the app immediately shows the Fingerprint prompt.
Cancel -> PIN: Tapping Use PIN (or cancelling) falls back to the 4-digit PIN keypad.
5-Try Lockout: After 5 failed fingerprint attempts, fingerprint unlock is automatically disabled and hidden, forcing unlock via PIN. Unlocking with the correct PIN resets the failure counter.
1. android/app/build.gradle

Add the AndroidX Biometric dependency:

groovy
dependencies {
    implementation 'androidx.appcompat:appcompat:1.6.1'
    implementation 'androidx.biometric:biometric:1.1.0'
}
2. android/app/src/main/AndroidManifest.xml

Add the USE_BIOMETRIC permission:

xml
<uses-permission android:name="android.permission.USE_BIOMETRIC" />
3. android/app/src/main/java/.../MainActivity.java
Imports & Fields
java
import androidx.biometric.BiometricManager;
import androidx.biometric.BiometricPrompt;

Inside MainActivity:

java
private int bioFailCount = 0;
private static final int MAX_BIO_FAILS = 5;
Add to AndroidBridge
java
@JavascriptInterface
public boolean canUseBiometric() {
    int res = BiometricManager.from(MainActivity.this).canAuthenticate(
            BiometricManager.Authenticators.BIOMETRIC_STRONG
                    | BiometricManager.Authenticators.BIOMETRIC_WEAK
    );
    return res == BiometricManager.BIOMETRIC_SUCCESS;
}
@JavascriptInterface
public int getBiometricFailCount() {
    return bioFailCount;
}
@JavascriptInterface
public void resetBiometricFailCount() {
    bioFailCount = 0;
}
@JavascriptInterface
public void promptBiometricUnlock() {
    runOnUiThread(() -> {
        if (bioFailCount >= MAX_BIO_FAILS) {
            notifyBiometricResult(false, "Fingerprint disabled after 5 failed tries. Use PIN.");
            return;
        }
        if (!canUseBiometric()) {
            notifyBiometricResult(false, "Biometric not available");
            return;
        }
        final BiometricPrompt[] promptHolder = new BiometricPrompt[1];
        BiometricPrompt prompt = new BiometricPrompt(
                MainActivity.this,
                ContextCompat.getMainExecutor(MainActivity.this),
                new BiometricPrompt.AuthenticationCallback() {
                    @Override
                    public void onAuthenticationSucceeded(@NonNull BiometricPrompt.AuthenticationResult result) {
                        bioFailCount = 0;
                        notifyBiometricResult(true, "");
                    }
                    @Override
                    public void onAuthenticationError(int errorCode, @NonNull CharSequence errString) {
                        notifyBiometricResult(false, errString.toString());
                    }
                    @Override
                    public void onAuthenticationFailed() {
                        bioFailCount++;
                        if (bioFailCount >= MAX_BIO_FAILS) {
                            if (promptHolder[0] != null) {
                                promptHolder[0].cancelAuthentication();
                            }
                            notifyBiometricResult(false, "Fingerprint disabled after 5 failed tries. Use PIN.");
                        }
                    }
                }
        );
        promptHolder[0] = prompt;
        BiometricPrompt.PromptInfo info = new BiometricPrompt.PromptInfo.Builder()
                .setTitle("Unlock App")
                .setSubtitle("Use your fingerprint or cancel to enter PIN")
                .setNegativeButtonText("Use PIN")
                .build();
        prompt.authenticate(info);
    });
}
Add Callback Helper in MainActivity
java
private void notifyBiometricResult(boolean ok, String message) {
    runOnUiThread(() -> {
        if (webView != null) {
            String js = "if(window.onAndroidBiometricResult){window.onAndroidBiometricResult("
                    + (ok ? "true" : "false") + "," + JSONObject.quote(message != null ? message : "") + ");}";
            webView.evaluateJavascript(js, null);
        }
    });
}
4. api.php

Allow biometric_enabled in save_settings:

php
$allowedKeys = ['app_title', 'currency_symbol', 'language', 'pin_hash', 'biometric_enabled', 'cloud_sync_url', 'cloud_sync_token'];
5. index.php (inside #pin-lock-screen)

Add a button below .pin-pad:

html
<button type="button" id="pin-bio-btn" class="btn btn-gold hidden" style="margin-top:14px;width:100%;" onclick="triggerBiometricUnlock()">
    &#128275; Fingerprint Unlock
</button>
6. assets/js/app.js
In bootstrap(), replace direct removal of hidden on #pin-lock-screen with showPinLockScreen(true);.
Add the biometric helper functions:
javascript
function canUseBiometric() {
    try {
        return Boolean(
            window.PersonalFinanceAndroid &&
            typeof window.PersonalFinanceAndroid.canUseBiometric === 'function' &&
            window.PersonalFinanceAndroid.canUseBiometric()
        );
    } catch (_) {
        return false;
    }
}
function getBioFailCount() {
    try {
        if (window.PersonalFinanceAndroid && typeof window.PersonalFinanceAndroid.getBiometricFailCount === 'function') {
            return Number(window.PersonalFinanceAndroid.getBiometricFailCount() || 0);
        }
    } catch (_) {}
    return 0;
}
function isBioEnabled() {
    const val = state.data?.settings?.biometric_enabled;
    return (val === undefined || val === '' || val === '1') && canUseBiometric() && getBioFailCount() < 5;
}
function showPinLockScreen(autoPromptBio = false) {
    document.getElementById('pin-lock-screen').classList.remove('hidden');
    const bioEnabled = isBioEnabled();
    const bioBtn = document.getElementById('pin-bio-btn');
    if (bioBtn) bioBtn.classList.toggle('hidden', !bioEnabled);
    if (autoPromptBio && bioEnabled) {
        triggerBiometricUnlock();
    } else if (getBioFailCount() >= 5 && canUseBiometric()) {
        showToast('Fingerprint disabled after 5 failed tries. Use PIN.');
    }
}
function triggerBiometricUnlock() {
    if (getBioFailCount() >= 5) {
        const bioBtn = document.getElementById('pin-bio-btn');
        if (bioBtn) bioBtn.classList.add('hidden');
        showToast('Fingerprint disabled after 5 failed tries. Use PIN.');
        return;
    }
    if (window.PersonalFinanceAndroid && typeof window.PersonalFinanceAndroid.promptBiometricUnlock === 'function') {
        window.PersonalFinanceAndroid.promptBiometricUnlock();
    }
}
window.onAndroidBiometricResult = function (ok, msg) {
    if (ok) {
        state.unlocked = true;
        state.pinEntry = '';
        sessionStorage.setItem('cw_unlocked', '1');
        updatePinDots();
        document.getElementById('pin-lock-screen').classList.add('hidden');
    } else {
        if (getBioFailCount() >= 5 || /5 failed|lockout|too many/i.test(msg || '')) {
            const bioBtn = document.getElementById('pin-bio-btn');
            if (bioBtn) bioBtn.classList.add('hidden');
            showToast('Fingerprint disabled after 5 failed tries. Use PIN.');
        } else if (msg && !/use pin|cancel/i.test(msg)) {
            showToast(msg);
        }
    }
};
In pinKey(), when the entered PIN matches expected, reset the biometric counter:
javascript
try { window.PersonalFinanceAndroid?.resetBiometricFailCount?.(); } catch (_) {}
In renderSettings() and saveGeneralSettings(), add and save #set-bio (default checked when biometric_enabled is unset or '1').
