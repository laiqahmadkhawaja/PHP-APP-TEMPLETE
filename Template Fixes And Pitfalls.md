# Common Pitfalls & Fixes for `PHP-APP-TEMPLETE` Apps

Add these rules to your `TEMPLATE_AGENT_GUIDE.md` (or keep as a checklist) so future apps built from `PHP-APP-TEMPLETE` avoid these bugs from day one.

---

## 1. PHP `headers already sent` Warning (UTF-8 BOM)
- **Symptom**: `Warning: Cannot modify header information - headers already sent by (output started at .../index.php:1)` appears at the top of the Android WebView screen.
- **Cause**: A UTF-8 BOM (`0xEF 0xBB 0xBF`) at byte 0 of a `.php` file, or calling `header(...)` after any whitespace/output.
- **Fix**:
  - Save all `.php` files as **UTF-8 without BOM**.
  - In HTML entry pages (`index.php`), rely on `<meta charset="UTF-8">` instead of calling `header('Content-Type: text/html; ...')`, or ensure `<?php` is at byte 0 with zero BOM.

---

## 2. Android WebView File Picker (`<input type="file">`) Not Opening
- **Symptom**: Tapping a button that triggers `document.getElementById('file-input').click()` works in PC Chrome/Edge, but does nothing inside Android `WebView`.
- **Cause**:
  1. `display: none` (`class="hidden"`) on `<input type="file">` causes some Android WebView versions to ignore programmatic `.click()`.
  2. `onShowFileChooser` in `MainActivity.java` hardcoded `*/*` instead of using `fileChooserParams.createIntent()`.
- **Fix**:
  - Style hidden file inputs off-screen instead of `display: none`:
    ```css
    .sr-file-input {
        position: fixed;
        left: -9999px;
        top: -9999px;
        width: 1px;
        height: 1px;
        opacity: 0;
        pointer-events: none;
    }
    ```
  - In `MainActivity.java` `onShowFileChooser`, use `fileChooserParams.createIntent()` with `ACTION_GET_CONTENT` fallback.

---

## 3. JS Event Handler Collision on Shared Pill/Button Classes
- **Symptom**: Adding a new filter/category pill bar breaks an existing pill bar (e.g., clicking a category pill triggers wallet selection instead).
- **Cause**: Broad selector `$view.querySelectorAll('.pill-choice')` overwrote `.onclick` handlers attached earlier to `[data-cat]` pills.
- **Fix**: Always scope event delegation/selectors to their container and `data-*` attribute:
  ```js
  $view.querySelectorAll('.wallet-select-pills .pill-choice[data-wid]').forEach(...)
  ```

---

## 4. Horizontal Scrollable Pills Wrapping & Text Button Clipping
- **Symptom**:
  - Horizontal category pills wrap onto 2–3 lines inside each pill (`Mobile` / `Load`).
  - A text button like `+ Product` next to a search box gets clipped (`+` / `Produc`).
- **Fix**:
  - For horizontal scrollable pill bars:
    ```css
    .cat-pills { display: flex; align-items: center; gap: 8px; overflow-x: auto; }
    .cat-pills .pill-choice { white-space: nowrap; flex-shrink: 0; }
    ```
  - Never put a text button (`+ Product`) inside a fixed icon-width grid (`grid-template-columns: 1fr 46px`). Use `display: flex; gap: 8px;` with `flex: 1` on `.search-wrap` and `white-space: nowrap; flex-shrink: 0;` on the button.

---

## 5. Prevent Negative Account / Wallet Balances
- **Symptom**: Outgoing transactions (Cash Out, Wallet Transfer, Bank Send Money, Cash Udhaar) push a wallet's balance below `0`.
- **Fix**:
  - Enforce a server-side check **inside the SQLite transaction** before any deduction:
    ```php
    function require_wallet_balance(PDO $pdo, int $walletId, float $amount): void {
        $stmt = $pdo->prepare("SELECT name, balance FROM wallets WHERE id = ?");
        $stmt->execute([$walletId]);
        $w = $stmt->fetch();
        if (!$w || (float)$w['balance'] < $amount) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            json_out(['ok' => false, 'error' => 'Insufficient balance'], 400);
        }
    }
    ```
  - Wrap all `fetch` / `api(...)` calls in `try { ... } catch (err) { toast(err.message); }` in JS so modals stay open and show the error instead of failing silently.

---

## 6. Complete Financial Audit Trail (Udhaar, Cashbook & Day Closing)
- **Udhaar**: Always let the user choose whether `Give Udhaar` is **Credit Only (Goods)** or deducted from a specific **Source Account** (and log it in `wallet_transactions`).
- **Cashbook**: Include **Categories** on `Cash In` (Income) and `Cash Out` (Expense) so reports can show Net Cashflow and Expense Breakdown.
- **Day Closing**: Reconcile **Expected vs. Actual** balance **per account** and store `variance_total` + `balances_json` rather than a single optional cash field.

---

## 7. Offline Receipt OCR & Android `ACTION_SEND` Share Intent
- **Symptom**: Sharing or picking a bank/wallet receipt image forces manual typing.
- **Fix**:
  - Bundle offline Google ML Kit Text Recognition in `android/app/build.gradle`:
    ```gradle
    implementation 'com.google.mlkit:text-recognition:16.0.0'
    ```
  - Handle `ACTION_SEND` (`image/*` and `application/pdf`) in `MainActivity.java`, run ML Kit OCR on the bitmap, and pass `ocrText` to the WebView JS parser (`window.handleAndroidSharedFile` / `AndroidBridge.ocrImage`).

---

## 8. Make All Receipt Types Clickable in Recent & Register
- **Symptom**: Tapping a saved bill opens the receipt modal, but tapping a saved bank receipt does nothing.
- **Fix**: Ensure every receipt type (`bill`, `bank`, etc.) has a `get_*` API endpoint and click handler in both `Recent` and `Register`.

---

## 9. External URL Schemes (`whatsapp://`, `wa.me`, `tel:`) in Android `WebView`
- **Symptom**: `WebView Error: net::ERR_UNKNOWN_URL_SCHEME` when opening `https://wa.me/...` or `whatsapp://send/...`.
- **Cause**: `shouldOverrideUrlLoading` returned `false`, forcing WebView to load `whatsapp://` internally instead of handing it off to Android.
- **Fix**: In `MainActivity.java` `shouldOverrideUrlLoading`, allow only `BASE_URL` (`http://127.0.0.1:...`) inside WebView and open all external URLs/schemes via `Intent(Intent.ACTION_VIEW, uri)` returning `true`.

---

## 10. `Call to undefined function glob()` on Android APK
- **Symptom**: `Fatal error: Uncaught Error: Call to undefined function glob()` on first launch (e.g. on the login or index page).
- **Cause**: `libphp_cli.so` is cross-compiled against Android NDK API 24 (`minSdk 24`), and Android Bionic `libc` did not add `glob(3)` until API 28 — so PHP omits `glob()` at compile time.
- **Fix**: Keep `config/android_compat.php` (which provides a pure-PHP `glob()` + `GLOB_*` polyfill) and keep `-d auto_prepend_file=<www>/config/android_compat.php` in `MainActivity.java` `bootOfflineServer()`.
