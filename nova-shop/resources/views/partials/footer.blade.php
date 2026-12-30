<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <a class="logo logo-light" href="{{ route('home') }}">
                <span class="logo-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l2.4 7.2L22 12l-7.6 2.8L12 22l-2.4-7.2L2 12l7.6-2.8z"/></svg>
                </span>
                نوا<span>شاپ</span>
            </a>
            <p>فروشگاه اینترنتی کالای دیجیتال، مد و سبک زندگی؛ با ضمانت اصالت کالا، ارسال سریع و هفت روز مهلت بازگشت.</p>
        </div>
        <nav aria-label="دسترسی سریع">
            <h3>دسترسی سریع</h3>
            <a href="{{ route('shop.index') }}">همه‌ی کالاها</a>
            <a href="{{ route('shop.index', ['only_discount' => 1]) }}">پیشنهادهای شگفت‌انگیز</a>
            <a href="{{ route('cart.index') }}">سبد خرید</a>
            <a href="{{ route('wishlist.index') }}">علاقه‌مندی‌ها</a>
        </nav>
        <nav aria-label="خدمات مشتریان">
            <h3>خدمات مشتریان</h3>
            <a href="{{ route('orders.track') }}">پیگیری سفارش</a>
            <a href="{{ route('home') }}#faq">شرایط بازگشت کالا</a>
            <a href="{{ route('home') }}#faq">پرسش‌های متداول</a>
            <a href="#">حریم خصوصی</a>
        </nav>
        <div>
            <h3>تماس با ما</h3>
            <p>تهران، خیابان ولیعصر، مرکز خرید نوا، طبقه‌ی دوم</p>
            <p dir="ltr" class="ltr-text">021 - 9100 2020</p>
            <p>support@novashop.example</p>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>© {{ \App\Support\Fa::digits(now()->year) }} نوا شاپ — تمامی حقوق محفوظ است.</span>
        <span>ساخته‌شده با لاراول</span>
    </div>
</footer>
