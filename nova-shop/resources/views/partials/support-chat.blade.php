<div class="support-chat" id="supportChat" data-support-endpoint="{{ route('support.ask') }}"
     data-rate-endpoint="{{ route('support.rate') }}">
    <button type="button" class="support-chat-toggle" id="supportChatToggle"
            aria-label="چت پشتیبانی" aria-expanded="false" aria-controls="supportChatWindow">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        <span>پشتیبانی</span>
        <span class="support-unread-badge" id="supportUnreadBadge" hidden aria-label="یک پیام خوانده‌نشده">۱</span>
    </button>

    <section class="support-chat-window" id="supportChatWindow" hidden
             role="dialog" aria-label="پنجره‌ی چت پشتیبانی نوا شاپ">
        <header class="support-chat-head">
            <span class="support-avatar" aria-hidden="true">ن</span>
            <div class="support-head-info">
                <strong>پشتیبانی نوا شاپ</strong>
                <small class="support-status">
                    <span class="support-status-dot" aria-hidden="true"></span>
                    آنلاین — دستیار قانون‌محور، پاسخ فوری
                </small>
            </div>
            <div class="support-head-actions">
                <button type="button" id="supportChatClear" aria-label="پاک کردن گفت‌وگو" title="پاک کردن گفت‌وگو">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2m1 0-1 14H8L7 6m4 5v6m4-6v6"/></svg>
                </button>
                <button type="button" id="supportChatClose" aria-label="بستن چت" title="بستن چت">×</button>
            </div>
        </header>

        <div class="support-chat-messages" id="supportChatMessages" role="log" aria-live="polite"
             aria-relevant="additions" aria-label="پیام‌های گفت‌وگو"></div>
        <div class="chat-sr-only" id="supportChatLive" role="status" aria-live="polite"></div>

        <div class="support-quick" id="supportQuick" aria-label="پیشنهادهای سریع"></div>

        <form class="support-chat-form" id="supportChatForm">
            <input type="text" id="supportChatInput" maxlength="500"
                   placeholder="پیامت رو بنویس… مثلاً: یه هدفون زیر ۵ میلیون"
                   aria-label="پیام شما" aria-describedby="supportChatCounter" autocomplete="off">
            <span class="chat-counter" id="supportChatCounter" hidden aria-hidden="true"></span>
            <button type="submit" id="supportChatSend" aria-label="ارسال پیام">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4z"/><path d="M22 2 11 13"/></svg>
            </button>
        </form>
    </section>
</div>
