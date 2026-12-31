Template UX Guide: Page Transitions, Loading States, Micro-Animations & Pull-to-Refresh

This guide documents the mobile-first animation and gesture layer you can reuse across `PHP-APP-TEMPLETE` apps (using your app's own `--brand-primary`, `--brand-dark`, and `--brand-accent` CSS tokens).

1. HTML Additions (index.php)

Place #top-progress-bar and #ptr-indicator immediately after </header> and before <main id="app-view"></main>:

html
    <div id="top-progress-bar" class="hidden"><div class="tpb-fill"></div></div>
    <div id="ptr-indicator" aria-hidden="true">
        <span class="ptr-spinner">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14"/><path d="M19 12l-7 7-7-7"/></svg>
        </span>
        <span id="ptr-text">Pull to refresh</span>
    </div>
2. CSS Additions (assets/css/app.css)
A. Top Progress Bar & Pull-to-Refresh
css
#top-progress-bar {
    position: sticky; top: 56px; z-index: 49; height: 3px; width: 100%;
    background: color-mix(in srgb, var(--brand-primary) 14%, transparent); overflow: hidden;
}
.tpb-fill {
    width: 45%; height: 100%; background: var(--brand-accent); border-radius: 99px;
    animation: tpbSlide 1s infinite cubic-bezier(0.4, 0, 0.2, 1);
}
@keyframes tpbSlide {
    0% { transform: translateX(-110%); }
    100% { transform: translateX(240%); }
}
#ptr-indicator {
    display: flex; align-items: center; justify-content: center; gap: 8px;
    height: 0; overflow: hidden; opacity: 0;
    color: var(--brand-primary); font-size: 12.5px; font-weight: 700;
    transition: height 0.2s ease, opacity 0.2s ease;
}
#ptr-indicator.ptr-pulling { transition: none; }
#ptr-indicator .ptr-spinner { display: inline-flex; transition: transform 0.2s ease; }
#ptr-indicator.ptr-ready .ptr-spinner { transform: rotate(180deg); color: var(--brand-dark); }
#ptr-indicator.ptr-refreshing .ptr-spinner { animation: spin360 0.75s linear infinite; }
B. Directional Page Switching (RTL-Aware)
css
#app-view.view-enter { animation: viewFadeIn 0.24s cubic-bezier(0.22, 1, 0.36, 1) both; }
#app-view.view-slide-next { animation: viewSlideNext 0.26s cubic-bezier(0.22, 1, 0.36, 1) both; }
#app-view.view-slide-prev { animation: viewSlidePrev 0.26s cubic-bezier(0.22, 1, 0.36, 1) both; }
@keyframes viewFadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
@keyframes viewSlideNext { from { opacity: 0; transform: translateX(22px); } to { opacity: 1; transform: translateX(0); } }
@keyframes viewSlidePrev { from { opacity: 0; transform: translateX(-22px); } to { opacity: 1; transform: translateX(0); } }
[dir="rtl"] #app-view.view-slide-next { animation-name: viewSlidePrev; }
[dir="rtl"] #app-view.view-slide-prev { animation-name: viewSlideNext; }
C. Skeleton Shimmer Cards
css
.skeleton-card {
    background: var(--card); border: 1px solid var(--border); border-radius: var(--radius-md);
    padding: 14px; display: flex; flex-direction: column; gap: 8px;
}
.skeleton-line {
    height: 12px; border-radius: 6px;
    background: linear-gradient(90deg, #ECE8F0 25%, #F7F5FA 50%, #ECE8F0 75%);
    background-size: 200% 100%;
    animation: shimmer 1.25s infinite linear;
}
.skeleton-line.w-60 { width: 60%; }
.skeleton-line.w-40 { width: 40%; }
@keyframes shimmer { 0% { background-position: 200% 0; } 100% { background-position: -200% 0; } }
D. Micro-Animations (Staggered Cards, Value Pop, Modal Close)
css
.list-card:nth-child(1) { animation-delay: 0.02s; }
.list-card:nth-child(2) { animation-delay: 0.04s; }
.list-card:nth-child(3) { animation-delay: 0.06s; }
.list-card:nth-child(4) { animation-delay: 0.08s; }
.list-card:nth-child(5) { animation-delay: 0.10s; }
.list-card:nth-child(6) { animation-delay: 0.12s; }
.value-pop { animation: valuePop 0.35s cubic-bezier(0.22, 1, 0.36, 1) both; }
@keyframes valuePop { 0% { transform: scale(0.96); opacity: 0.7; } 60% { transform: scale(1.03); } 100% { transform: scale(1); opacity: 1; } }
#modal-overlay.closing { animation: fadeOverlayOut 0.18s ease forwards; }
#modal-overlay.closing .modal-sheet { animation: sheetSlideDown 0.18s cubic-bezier(0.4, 0, 1, 1) forwards; }
@keyframes fadeOverlayOut { from { opacity: 1; } to { opacity: 0; } }
@keyframes sheetSlideDown { from { transform: translateY(0); } to { transform: translateY(100%); } }
3. JavaScript (assets/js/app.js)
Global Loading Bar (setLoading): Wrap fetch() inside api() with setLoading(true) / finally { setLoading(false); } using a state.pendingRequests counter.
Skeleton Helper (skeletonListHtml): Render skeletonListHtml(3) while async views (renderLedger, renderReports, renderPartyLedger) fetch data.
Directional Routing (setRoute, goBack, render): Compare TAB_ORDER[tab] vs TAB_ORDER[prev] to apply view-slide-next or view-slide-prev (and prev on goBack()).
Animated Modal Close (closeModal): Add .closing class and wait 175ms before adding .hidden.
Pull-to-Refresh (initPullToRefresh): Attach touchstart, touchmove, and touchend on .app-shell when window.scrollY <= 2 (and modals/PIN lock are closed), calling refreshCurrentPage() when pulled past 66px.
4. Native Android Confirmation & Alert Dialogs (MainActivity.java)

By default, Android WebView's confirm() and alert() show "The page at http://127.0.0.1 says:". Override onJsConfirm and onJsAlert inside WebChromeClient to render a clean native AlertDialog:

Imports
java
import android.webkit.JsResult;
import androidx.appcompat.app.AlertDialog;
Inside webView.setWebChromeClient(new WebChromeClient() { ... })
java
@Override
public boolean onJsConfirm(WebView view, String url, String message, JsResult result) {
    boolean isDelete = message != null && message.toLowerCase().contains("delete");
    new AlertDialog.Builder(MainActivity.this)
            .setTitle(isDelete ? "Confirm Delete" : getString(R.string.app_name))
            .setMessage(message)
            .setPositiveButton(isDelete ? "Delete" : "Confirm", (d, w) -> result.confirm())
            .setNegativeButton("Cancel", (d, w) -> result.cancel())
            .setOnCancelListener(d -> result.cancel())
            .show();
    return true;
}
@Override
public boolean onJsAlert(WebView view, String url, String message, JsResult result) {
    new AlertDialog.Builder(MainActivity.this)
            .setTitle(getString(R.string.app_name))
            .setMessage(message)
            .setPositiveButton("OK", (d, w) -> result.confirm())
            .setOnCancelListener(d -> result.cancel())
            .show();
    return true;
}

Always include .setOnCancelListener(d -> result.cancel()) so pressing Back or tapping outside never leaves the WebView JS thread waiting.
