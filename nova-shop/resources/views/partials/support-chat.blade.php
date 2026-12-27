<div class="support-chat" id="supportChat">
    <button type="button" class="support-chat-toggle" id="supportChatToggle"
            aria-label="چت پشتیبانی" aria-expanded="false">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        <span>پشتیبانی</span>
    </button>

    <section class="support-chat-window" id="supportChatWindow" hidden aria-label="پنجره‌ی چت پشتیبانی">
        <header class="support-chat-head">
            <span class="support-avatar" aria-hidden="true">ن</span>
            <div>
                <strong>پشتیبانی نوا شاپ</strong>
                <small>معمولاً در چند دقیقه پاسخ می‌دهیم</small>
            </div>
            <button type="button" id="supportChatClose" aria-label="بستن چت">×</button>
        </header>

        <div class="support-chat-messages" id="supportChatMessages" aria-live="polite"></div>

        <div class="support-quick">
            <button type="button" data-chat-q="هزینه و زمان ارسال چقدره؟">ارسال</button>
            <button type="button" data-chat-q="شرایط بازگشت کالا چیه؟">بازگشت کالا</button>
            <button type="button" data-chat-q="کد تخفیف دارید؟">کد تخفیف</button>
            <button type="button" data-chat-q="سفارشم رو چطور پیگیری کنم؟">پیگیری سفارش</button>
        </div>

        <form class="support-chat-form" id="supportChatForm">
            <input type="text" id="supportChatInput" placeholder="پیامت رو بنویس…" aria-label="پیام شما" autocomplete="off">
            <button type="submit" aria-label="ارسال پیام">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4z"/><path d="M22 2 11 13"/></svg>
            </button>
        </form>
    </section>
</div>
