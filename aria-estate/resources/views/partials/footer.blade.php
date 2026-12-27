<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-col footer-brand">
            <a href="{{ route('home') }}" class="brand">
                <span class="brand-mark">آ</span>
                <span class="brand-text">آریا <strong>استیت</strong><small>ARIA ESTATE</small></span>
            </a>
            <p>از سال ۱۳۹۲ در کنار خریداران و فروشندگان املاک لوکس تبریز و تهران؛ با فایل‌های منتخب، قیمت‌گذاری شفاف و همراهی تا لحظه‌ی تحویل سند.</p>
        </div>

        <div class="footer-col">
            <h4>دسترسی سریع</h4>
            <ul>
                <li><a href="{{ route('properties.index', ['transaction' => 'sale']) }}">خرید ملک</a></li>
                <li><a href="{{ route('properties.index', ['transaction' => 'rent']) }}">رهن و اجاره</a></li>
                <li><a href="{{ route('properties.index', ['type' => 'penthouse']) }}">پنت‌هاوس‌ها</a></li>
                <li><a href="{{ route('properties.index', ['type' => 'villa']) }}">ویلاها</a></li>
                <li><a href="{{ route('agents.index') }}">مشاوران ما</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>محله‌های منتخب</h4>
            <ul>
                <li><a href="{{ route('properties.index', ['q' => 'ولیعصر']) }}">ولیعصر تبریز</a></li>
                <li><a href="{{ route('properties.index', ['q' => 'رشدیه']) }}">رشدیه</a></li>
                <li><a href="{{ route('properties.index', ['q' => 'ائل‌گلی']) }}">ائل‌گلی</a></li>
                <li><a href="{{ route('properties.index', ['q' => 'فرشته']) }}">فرشته تهران</a></li>
                <li><a href="{{ route('properties.index', ['q' => 'سعادت‌آباد']) }}">سعادت‌آباد</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>تماس با ما</h4>
            <ul class="footer-contact">
                <li>تبریز، ولیعصر، خیابان پروین اعتصامی، ساختمان آریا، طبقه همکف</li>
                <li dir="ltr">۰۴۱ - ۳۳۳۳ ۳۳۳۳</li>
                <li>info@ariaestate.ir</li>
                <li>شنبه تا پنجشنبه، ۹ صبح تا ۹ شب</li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container">
            <span>© {{ \App\Support\Fa::digits(now()->year) }} آریا استیت — تمامی حقوق محفوظ است.</span>
            <span>ساخته‌شده با لاراول</span>
        </div>
    </div>
</footer>
