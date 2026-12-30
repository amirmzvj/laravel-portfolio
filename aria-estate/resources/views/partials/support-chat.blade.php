{{-- Floating support chat: talks to POST /support/ask (SupportBot). --}}
<div class="support-chat" id="supportChat" data-endpoint="{{ route('support.ask') }}"
     data-rate-endpoint="{{ route('support.rate') }}">
    <button type="button" class="support-fab" id="supportFab"
            aria-label="گفت‌وگو با دستیار آریا استیت" aria-expanded="false" aria-controls="supportWindow">
        <span class="support-fab-pulse" aria-hidden="true"></span>
        <svg class="support-fab-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5Z"
                  stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <span class="support-badge" id="supportBadge" aria-hidden="true">۱</span>
    </button>

    <section class="support-window" id="supportWindow" role="dialog" aria-modal="false"
             aria-label="گفت‌وگو با دستیار آریا استیت" hidden>
        <header class="support-header">
            <span class="support-avatar" aria-hidden="true">آ</span>
            <div class="support-header-text">
                <strong>دستیار آریا</strong>
                <span class="support-status"><span class="support-status-dot" aria-hidden="true"></span>آنلاین — دستیار قانون‌محور، پاسخ‌گوی شبانه‌روزی</span>
            </div>
            <button type="button" class="support-header-btn" id="supportClear"
                    aria-label="پاک کردن گفت‌وگو" title="پاک کردن گفت‌وگو">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2m2 0v14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V6"
                          stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
            <button type="button" class="support-header-btn" id="supportClose"
                    aria-label="بستن گفت‌وگو" title="بستن">×</button>
        </header>

        <div class="support-messages" id="supportMessages" role="log" aria-live="polite"
             aria-relevant="additions" aria-label="پیام‌های گفت‌وگو"></div>
        <div class="support-sr-only" id="supportLive" role="status" aria-live="polite"></div>

        <div class="support-chips" id="supportChips" aria-label="پیشنهادهای سریع"></div>

        <form class="support-form" id="supportForm">
            <label class="support-sr-only" for="supportInput">پیام شما</label>
            <input type="text" id="supportInput" maxlength="1000" autocomplete="off"
                   aria-describedby="supportCounter"
                   placeholder="بنویسید دنبال چه ملکی هستید…">
            <span class="support-counter" id="supportCounter" hidden aria-hidden="true"></span>
            <button type="submit" class="support-send" id="supportSend" aria-label="ارسال پیام">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M22 2 11 13M22 2l-7 20-4-9-9-4 20-7Z"
                          stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
        </form>
    </section>
</div>
