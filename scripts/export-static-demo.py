#!/usr/bin/env python3
"""Export static GitHub Pages demos of Aria Estate + Nova Shop into docs/.

Usage (both Laravel apps must be running locally):
    cd aria-estate && php artisan serve --host=127.0.0.1 --port=8100 &
    cd nova-shop   && php artisan serve --host=127.0.0.1 --port=8101 &
    python3 scripts/export-static-demo.py

The real support bots are server-side PHP. For the static demo this script
generates a client-side shim (demo-bot.js per site) that intercepts the
/support/ask fetch and answers from the same seeded data embedded as JSON
(search / budget / canned FAQ). Server-only actions (orders, inquiries,
favorites persistence, ...) are intercepted with a demo notice instead of
hitting a backend that does not exist on GitHub Pages.
"""
import json
import re
import shutil
import sqlite3
import urllib.parse
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
DOCS = ROOT / "docs"

SITES = {
    "aria-estate": {
        "base": "http://127.0.0.1:8100",
        "label": "آریا استیت",
        "pages": {
            "/": "index.html",
            "/properties": "properties.html",
            "/agents": "agents.html",
            "/about": "about.html",
            "/contact": "contact.html",
            "/estimate": "estimate.html",
            "/favorites": "favorites.html",
            "/compare": "compare.html",
        },
        "detail": ("/properties/{slug}", "properties/{slug}.html"),
        "listing_merge": ("/properties?page=2", "property-card"),
    },
    "nova-shop": {
        "base": "http://127.0.0.1:8101",
        "label": "نوا شاپ",
        "pages": {
            "/": "index.html",
            "/shop": "shop.html",
            "/cart": "cart.html",
            "/wishlist": "wishlist.html",
            "/compare": "compare.html",
            "/track-order": "track-order.html",
        },
        "detail": ("/products/{slug}", "products/{slug}.html"),
        "listing_merge": ("/shop?page=2", "product-card"),
    },
}


def fetch(url):
    req = urllib.request.Request(url, headers={"User-Agent": "static-demo-export"})
    with urllib.request.urlopen(req, timeout=30) as resp:
        return resp.read().decode("utf-8")


def load_items(site):
    if site == "aria-estate":
        db = sqlite3.connect(ROOT / site / "database" / "database.sqlite")
        db.row_factory = sqlite3.Row
        rows = db.execute(
            'SELECT slug,title,neighborhood,city,type,"transaction" AS txn,'
            "price,mortgage,rent,area,rooms,image,description FROM properties ORDER BY id"
        ).fetchall()
        return [dict(r) for r in rows]
    db = sqlite3.connect(ROOT / site / "database" / "database.sqlite")
    db.row_factory = sqlite3.Row
    rows = db.execute(
        "SELECT p.slug,p.name,c.name AS category,c.slug AS category_slug,"
        "p.price,p.old_price,p.stock,p.rating,p.sales_count,p.image,p.description "
        "FROM products p JOIN categories c ON c.id=p.category_id ORDER BY p.id"
    ).fetchall()
    return [dict(r) for r in rows]


def rewrite(html, site, out_rel):
    """Make absolute/local URLs relative to the exported file location."""
    depth = out_rel.count("/")
    prefix = "../" * depth if depth else "./"
    base = SITES[site]["base"]
    # strip csrf token value (meaningless statically, avoid publishing it)
    html = re.sub(r'(<meta name="csrf-token" content=")[^"]*(")', r"\1demo\2", html)
    # share links carry the URL url-encoded: point them at the live demo
    html = html.replace(
        urllib.parse.quote(base, safe=""),
        urllib.parse.quote(f"https://amirmzvj.github.io/laravel-portfolio/{site}", safe=""))
    html = html.replace(base, "")  # http://127.0.0.1:8100/properties -> /properties

    def detail_repl(kind):
        return lambda m: f"{prefix}{kind}/{m.group(1)}.html"

    # detail pages (but keep quick-view / favorite / compare POST endpoints
    # as-is for the demo shim to intercept)
    html = re.sub(r'(?<![\w.-])/properties/([\w-]+)(?=["\'?#\s<])', detail_repl("properties"), html)
    html = re.sub(r'(?<![\w.-])/products/([\w-]+)(?=["\'?#\s<])', detail_repl("products"), html)
    # listing + simple pages
    for route, fname in [
        ("properties", "properties.html"), ("shop", "shop.html"),
        ("agents", "agents.html"), ("about", "about.html"),
        ("contact", "contact.html"), ("estimate", "estimate.html"),
        ("favorites", "favorites.html"), ("compare", "compare.html"),
        ("cart", "cart.html"), ("wishlist", "wishlist.html"),
        ("track-order", "track-order.html"), ("checkout", "cart.html"),
    ]:
        html = re.sub(rf'(?<![\w.-])/{route}(?=["\'?#\s<])', prefix + fname, html)
    # assets + remaining absolute paths (support endpoints, form actions, ...)
    html = re.sub(r'(?<![\w.-])/(css|js|images|fonts)/', rf"{prefix}\1/", html)
    html = html.replace('"/favicon.ico"', f'"{prefix}favicon.ico"')
    html = re.sub(r'(?<![\w.-])/(support|search|cart|wishlist|compare|properties|products|track-order|contact)/',
                  rf"{prefix}\1/", html)
    # home links: href="" / href="#faq" left after base strip, href="/"
    html = html.replace('href=""', f'href="{prefix}index.html"')
    html = re.sub(r'href="/(?=["#])', f'href="{prefix}index.html', html)
    html = html.replace('href="#faq"', f'href="{prefix}index.html#faq"')
    # demo banner + shim
    banner = (
        '<div dir="rtl" style="position:relative;z-index:9999;background:#111827;color:#f9fafb;'
        'font:14px/1.9 Vazirmatn,Tahoma,sans-serif;text-align:center;padding:8px 12px">'
        "نسخه‌ی نمایشی استاتیک روی GitHub Pages — بات پشتیبانی در این نسخه سمت‌کاربر "
        "(با داده‌های نمونه) کار می‌کند و عملیات سروری مثل ثبت سفارش یا رزرو بازدید ثبت نمی‌شوند. "
        f'<a href="{prefix}../index.html" style="color:#fbbf24">بازگشت به فهرست دموها</a> · '
        '<a href="https://github.com/amirmzvj/laravel-portfolio" style="color:#fbbf24">کد منبع در GitHub</a></div>'
    )
    html = re.sub(r"(<body[^>]*>)", r"\1" + banner, html, count=1)
    html = html.replace("</body>", f'<script src="{prefix}demo-bot.js" defer></script></body>')
    return html


def merge_listing(html, site):
    """Append page-2 cards into the listing and drop pagination (all items
    on one static page so the client-side filter sees everything)."""
    path, card_class = SITES[site]["listing_merge"]
    page2 = fetch(SITES[site]["base"] + path)
    cards = re.findall(
        rf'<article class="{card_class}[^"]*">.*?</article>', page2, flags=re.S)
    if cards:
        # insert after the last card of page 1
        matches = list(re.finditer(
            rf'<article class="{card_class}[^"]*">.*?</article>', html, flags=re.S))
        if matches:
            end = matches[-1].end()
            html = html[:end] + "\n" + "\n".join(cards) + html[end:]
    html = re.sub(r'<nav class="pagination".*?</nav>', "", html, flags=re.S)
    html = re.sub(r'<div class="pagination-wrap">.*?</nav>\s*</div>', "", html, flags=re.S)
    return html


def copy_assets(site, out_dir, html_blobs):
    src = ROOT / site / "public"
    for sub in ("css", "js", "fonts"):
        (out_dir / sub).mkdir(parents=True, exist_ok=True)
    css = (src / "css" / "app.css").read_text(encoding="utf-8")
    css = css.replace("url('/fonts/", "url('../fonts/").replace('url("/fonts/', 'url("../fonts/')
    css = css.replace("url('/images/", "url('../images/").replace('url("/images/', 'url("../images/')
    (out_dir / "css" / "app.css").write_text(css, encoding="utf-8")
    shutil.copy(src / "js" / "app.js", out_dir / "js" / "app.js")
    for f in (src / "fonts").glob("*"):
        shutil.copy(f, out_dir / "fonts" / f.name)
    if (src / "favicon.ico").exists():
        shutil.copy(src / "favicon.ico", out_dir / "favicon.ico")
    # only referenced images (pages + css + bot data)
    referenced = set(re.findall(r"images/([\w.-]+\.(?:jpg|png|webp|svg))",
                                 "\n".join(html_blobs) + css))
    (out_dir / "images").mkdir(exist_ok=True)
    missing = []
    for name in sorted(referenced):
        if (src / "images" / name).exists():
            shutil.copy(src / "images" / name, out_dir / "images" / name)
        else:
            missing.append(name)
    return len(referenced), missing

COMMON_JS = r"""
// ---- Static-demo shim (generated by scripts/export-static-demo.py) ----
// The real bot is server-side PHP; here fetch() calls to the bot and other
// server endpoints are answered client-side from embedded sample data.
(function () {
  var scriptSrc = (document.currentScript && document.currentScript.src) || location.href;
  var BASE = scriptSrc.replace(/demo-bot\.js.*$/, '');
  var fa = function (n) { return Number(n).toLocaleString('fa-IR'); };
  var norm = function (s) {
    return String(s || '')
      .replace(/[۰-۹]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'.indexOf(d); })
      .replace(/[٠-٩]/g, function (d) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(d); })
      .replace(/ي/g, 'ی').replace(/ك/g, 'ک').replace(/‌/g, ' ')
      .replace(/\s+/g, ' ').trim().toLowerCase();
  };
  var has = function (t, words) { return words.some(function (w) { return t.indexOf(w) !== -1; }); };
  var json = function (obj) {
    return Promise.resolve(new Response(JSON.stringify(obj),
      { status: 200, headers: { 'Content-Type': 'application/json' } }));
  };
  var toast = function (msg) {
    var el = document.createElement('div');
    el.dir = 'rtl';
    el.style.cssText = 'position:fixed;bottom:90px;right:50%;transform:translateX(50%);z-index:10000;' +
      'background:#111827;color:#f9fafb;padding:10px 18px;border-radius:12px;' +
      'font:14px/1.9 Vazirmatn,Tahoma,sans-serif;box-shadow:0 8px 30px rgba(0,0,0,.35);max-width:90vw;text-align:center';
    el.textContent = msg;
    document.body.appendChild(el);
    setTimeout(function () { el.remove(); }, 4200);
  };
  var DEMO_NOTE = 'در نسخه‌ی نمایشی استاتیک این عملیات روی سرور ثبت نمی‌شود؛ در نسخه‌ی کامل لاراول فعال است.';
  var cartCount = 0;

  // Server-only forms: explain instead of POSTing into the void.
  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form || form.id === 'supportForm' || form.id === 'supportChatForm' ||
        form.classList.contains('add-to-cart-form') || form.id === 'estimateForm') return;
    var method = (form.getAttribute('method') || 'get').toLowerCase();
    if (method === 'get') {
      if (form.classList.contains('newsletter-form')) {
        event.preventDefault(); toast('عضویت خبرنامه در نسخه‌ی نمایشی ثبت نمی‌شود.'); return;
      }
      // Listing search/filter: keep the query, the shim filters client-side.
      event.preventDefault();
      var params = new URLSearchParams();
      new FormData(form).forEach(function (v, k) { if (String(v).trim() !== '') params.append(k, v); });
      var action = form.getAttribute('action') || location.pathname;
      location.href = action + (params.toString() ? '?' + params.toString() : '');
      return;
    }
    event.preventDefault();
    toast(DEMO_NOTE);
  }, true);
"""

ARIA_JS = r"""
  var ITEMS = __DATA__;
  var priceLabel = function (p) {
    if (p.txn === 'rent') {
      return 'رهن ' + fa(Math.round(p.mortgage / 1e6)) + ' میلیون · اجاره ' +
             fa(Math.round(p.rent / 1e6)) + ' میلیون تومان';
    }
    var b = p.price / 1e9;
    return (b % 1 === 0 ? fa(b) : b.toLocaleString('fa-IR', { maximumFractionDigits: 1 })) + ' میلیارد تومان';
  };
  var card = function (p) {
    return { title: p.title, subtitle: p.neighborhood + '، ' + p.city + ' · ' + fa(p.area) +
             ' متر · ' + fa(p.rooms) + ' خواب', price: priceLabel(p),
             url: BASE + 'properties/' + p.slug + '.html',
             image: BASE + String(p.image).replace(/^\//, '') };
  };
  var reply = function (text, items, suggestions, links) {
    return { reply: text, cards: (items || []).slice(0, 4).map(card),
             suggestions: suggestions || ['ارزان‌ترین ملک‌ها', 'اجاره در رشدیه', 'آپارتمان سه‌خواب در ولیعصر'],
             links: links || [{ label: 'همه‌ی ملک‌ها', url: BASE + 'properties.html' }],
             filters: {}, prefs: {}, state: {}, stage: 'results', ask_rating: false };
  };
  var botReply = function (raw) {
    var t = norm(raw);
    if (has(t, ['سلام', 'درود', 'hello', 'hi'])) {
      return reply('سلام! من <strong>دستیار قانون‌محور آریا</strong> هستم (در این دمو سمت‌کاربر و با داده‌های نمونه کار می‌کنم). دنبال خرید هستید یا اجاره؟ محله، تعداد خواب یا بودجه را بنویسید.', []);
    }
    if (has(t, ['چقدر می ارزه', 'چقدر میارزه', 'برآورد', 'قیمت ملکم', 'ارزش ملکم'])) {
      return reply('برای برآورد قیمت، محله، متراژ و تعداد خواب را در صفحه‌ی برآوردگر وارد کنید تا بر اساس میانگین قیمت هر متر محله حساب شود.',
        [], ['ارزان‌ترین ملک‌ها', 'اجاره در رشدیه'],
        [{ label: 'برآوردگر قیمت ملک', url: BASE + 'estimate.html' }]);
    }
    if (has(t, ['وام', 'اقساط', 'قسط'])) {
      return reply('ماشین‌حساب وام و اقساط روی صفحه‌ی هر ملک و در صفحه‌ی برآوردگر هست؛ مبلغ وام، نرخ و مدت را تغییر دهید تا قسط ماهانه زنده حساب شود.',
        [], ['ارزان‌ترین ملک‌ها'], [{ label: 'ماشین‌حساب اقساط', url: BASE + 'estimate.html' }]);
    }
    if (has(t, ['تماس', 'مشاور', 'تلفن', 'شماره', 'آدرس دفتر'])) {
      return reply('دفتر آریا استیت: <a href="tel:+984133333333">۰۴۱ - ۳۳۳۳ ۳۳۳۳</a> — مشاوران ما در صفحه‌ی مشاوران معرفی شده‌اند.',
        [], ['ارزان‌ترین ملک‌ها'],
        [{ label: 'مشاوران', url: BASE + 'agents.html' }, { label: 'تماس با ما', url: BASE + 'contact.html' }]);
    }
    if (has(t, ['بازدید', 'رزرو'])) {
      return reply('برای رزرو بازدید، صفحه‌ی ملک موردنظرتان را باز کنید و فرم درخواست بازدید را بفرستید. (در نسخه‌ی نمایشی استاتیک درخواست ثبت نمی‌شود.)',
        ITEMS.filter(function (p) { return p.txn === 'sale'; }).slice(0, 3));
    }
    var items = ITEMS.slice();
    var notes = [];
    if (has(t, ['اجاره', 'رهن'])) { items = items.filter(function (p) { return p.txn === 'rent'; }); notes.push('رهن و اجاره'); }
    else if (has(t, ['خرید', 'فروش', 'خریدم'])) { items = items.filter(function (p) { return p.txn === 'sale'; }); notes.push('فروش'); }
    var types = { 'آپارتمان': 'apartment', 'ویلا': 'villa', 'پنت هاوس': 'penthouse', 'پنتهاوس': 'penthouse', 'دوبلکس': 'duplex' };
    Object.keys(types).forEach(function (faName) {
      if (t.indexOf(faName) !== -1) {
        items = items.filter(function (p) { return p.type === types[faName]; }); notes.push(faName);
      }
    });
    var hoods = [];
    ITEMS.forEach(function (p) { if (hoods.indexOf(p.neighborhood) === -1) hoods.push(p.neighborhood); });
    hoods.forEach(function (h) {
      if (t.indexOf(norm(h)) !== -1) {
        items = items.filter(function (p) { return p.neighborhood === h; }); notes.push(h);
      }
    });
    ['تبریز', 'تهران'].forEach(function (city) {
      if (t.indexOf(city) !== -1) { items = items.filter(function (p) { return p.city === city; }); notes.push(city); }
    });
    var roomWords = { 'یک خواب': 1, 'دو خواب': 2, 'دوخواب': 2, 'سه خواب': 3, 'سهخواب': 3, 'چهار خواب': 4, 'پنج خواب': 5 };
    Object.keys(roomWords).forEach(function (w) {
      if (t.indexOf(w) !== -1) { items = items.filter(function (p) { return p.rooms === roomWords[w]; }); notes.push(w); }
    });
    var roomDigit = t.match(/(\d+)\s*خواب/);
    if (roomDigit) items = items.filter(function (p) { return p.rooms === Number(roomDigit[1]); });
    var budget = t.match(/(?:زیر|تا|حداکثر|بودجه)\s*(\d+(?:\.\d+)?)\s*(میلیارد|میلیون)?/);
    if (budget) {
      var cap = Number(budget[1]) * (budget[2] === 'میلیون' ? 1e6 : 1e9);
      items = items.filter(function (p) {
        return p.txn === 'rent' ? p.mortgage <= cap : p.price <= cap;
      });
      notes.push('تا ' + fa(budget[1]) + ' ' + (budget[2] || 'میلیارد'));
    }
    var sortKey = function (p) { return p.txn === 'rent' ? p.mortgage : p.price; };
    if (has(t, ['ارزان', 'گران', 'لوکس ترین', 'لوکسترین']) &&
        notes.indexOf('رهن و اجاره') === -1 && notes.indexOf('فروش') === -1) {
      items = items.filter(function (p) { return p.txn === 'sale'; });
    }
    if (has(t, ['ارزان'])) { items.sort(function (a, b) { return sortKey(a) - sortKey(b); }); notes.push('ارزان‌ترین‌ها'); }
    if (has(t, ['گران', 'لوکس ترین', 'لوکسترین'])) { items.sort(function (a, b) { return sortKey(b) - sortKey(a); }); notes.push('گران‌ترین‌ها'); }
    if (!notes.length) {
      // free-text token search over title / neighborhood / description
      var tokens = t.split(' ').filter(function (w) { return w.length > 2; });
      var scored = ITEMS.map(function (p) {
        var hay = norm(p.title + ' ' + p.neighborhood + ' ' + p.city + ' ' + p.description);
        return { p: p, score: tokens.filter(function (w) { return hay.indexOf(w) !== -1; }).length };
      }).filter(function (x) { return x.score > 0; })
        .sort(function (a, b) { return b.score - a.score; });
      if (scored.length) {
        return reply('این فایل‌ها با درخواستتان جور است:', scored.map(function (x) { return x.p; }));
      }
      return reply('متوجه نشدم؛ مثلاً بنویسید «آپارتمان سه‌خواب در ولیعصر»، «اجاره در رشدیه» یا «ملک زیر ۱۰ میلیارد». برای صحبت با مشاور: <a href="tel:+984133333333">۰۴۱ - ۳۳۳۳ ۳۳۳۳</a>', []);
    }
    if (!items.length) {
      return reply('با این شرایط (' + notes.join('، ') + ') فایلی پیدا نشد. بودجه یا محله را کمی بازتر کنید؛ چند فایل پیشنهادی:',
        ITEMS.filter(function (p) { return p.txn === 'sale'; }).slice(0, 3));
    }
    return reply(fa(items.length) + ' فایل پیدا شد (' + notes.join('، ') + '):', items);
  };

  // Client-side filtering on the listing page (query from search/filter forms)
  document.addEventListener('DOMContentLoaded', function () {
    var cards = Array.prototype.slice.call(document.querySelectorAll('.property-card'));
    if (!cards.length || !location.search) return;
    var q = new URLSearchParams(location.search);
    var bySlug = {};
    ITEMS.forEach(function (p) { bySlug[p.slug] = p; });
    var visible = 0;
    cards.forEach(function (el) {
      var link = el.querySelector('a[href*="properties/"]');
      var slug = link ? (link.getAttribute('href').match(/properties\/([\w-]+)\.html/) || [])[1] : null;
      var p = bySlug[slug];
      var show = true;
      if (p) {
        if (q.get('q') && norm(p.title + ' ' + p.neighborhood + ' ' + p.city).indexOf(norm(q.get('q'))) === -1) show = false;
        if (q.get('transaction') && p.txn !== q.get('transaction')) show = false;
        if (q.get('type') && p.type !== q.get('type')) show = false;
        if (q.get('min_rooms') && p.rooms < Number(q.get('min_rooms'))) show = false;
        if (q.get('min_area') && p.area < Number(q.get('min_area'))) show = false;
        if (q.get('max_area') && p.area > Number(q.get('max_area'))) show = false;
        if (q.get('max_price') && p.txn === 'sale' && p.price > Number(q.get('max_price'))) show = false;
        if (q.get('min_price') && p.txn === 'sale' && p.price < Number(q.get('min_price'))) show = false;
      }
      el.style.display = show ? '' : 'none';
      if (show) visible++;
    });
    if (!visible) toast('با این فیلترها ملکی در نسخه‌ی نمایشی پیدا نشد.');
  });
"""

NOVA_JS = r"""
  var ITEMS = __DATA__;
  var money = function (n) { return fa(n) + ' تومان'; };
  var card = function (p) {
    var c = { title: p.name, subtitle: p.category, price: money(p.price),
              url: BASE + 'products/' + p.slug + '.html',
              image: BASE + String(p.image).replace(/^\//, '') };
    if (p.old_price && p.old_price > p.price) {
      c.old_price = money(p.old_price);
      c.discount_percent = Math.round((1 - p.price / p.old_price) * 100);
    }
    return c;
  };
  var reply = function (text, items, suggestions, links) {
    return { reply: text, cards: (items || []).slice(0, 4).map(card),
             suggestions: suggestions || ['تخفیف‌دارها رو نشون بده', 'پرفروش‌ترین‌ها چیا هستن؟', 'کد تخفیف دارید؟', 'هزینه‌ی ارسال چقدره؟'],
             links: links || [{ label: 'فروشگاه', url: BASE + 'shop.html' }],
             filters: null, stage: 'results', ask_rating: false };
  };
  var botReply = function (raw) {
    var t = norm(raw);
    if (has(t, ['سلام', 'درود', 'hello', 'hi'])) {
      return reply('سلام! 👋 من دستیار قانون‌محور پشتیبانی نوا شاپم (در این دمو سمت‌کاربر و با داده‌های نمونه کار می‌کنم). بگو چی لازم داری؛ مثلاً «یه هدفون زیر ۵ میلیون می‌خوام».', []);
    }
    if (has(t, ['کد تخفیف', 'کوپن', 'کد دارید', 'کد داری'])) {
      return reply('دو کد تخفیف فعال داریم: <strong>NOVA10</strong> (۱۰٪) و <strong>WELCOME15</strong> (۱۵٪ برای خرید اول). توی سبد خرید واردش کن. گردونه‌ی شانس صفحه‌ی اصلی هم شانس کد تخفیف می‌ده! 🎡',
        ITEMS.filter(function (p) { return p.old_price > p.price; }).slice(0, 3));
    }
    if (has(t, ['ارسال', 'پست', 'تحویل', 'هزینه ارسال'])) {
      return reply('ارسال به سراسر کشور ۲ تا ۴ روز کاری طول می‌کشه. هزینه‌ی ارسال ۴۹٬۰۰۰ تومان هست، ولی برای سفارش‌های بالای ۵۰۰٬۰۰۰ تومان ارسال کاملاً رایگانه! 🚚', []);
    }
    if (has(t, ['بازگشت', 'مرجوع', 'برگردون', 'تعویض'])) {
      return reply('تا ۷ روز بعد از تحویل، بدون قید و شرط می‌تونی کالا رو برگردونی؛ کافیه سالم و با بسته‌بندی اصلی باشه. مبلغ کامل به حسابت برمی‌گرده.', [],
        ['پیگیری سفارش', 'هزینه‌ی ارسال چقدره؟'],
        [{ label: 'پیگیری سفارش', url: BASE + 'track-order.html' }]);
    }
    if (has(t, ['پیگیری', 'سفارشم', 'کد سفارش'])) {
      return reply('از صفحه‌ی پیگیری سفارش با کد سفارش و شماره موبایل می‌تونی وضعیت سفارشت رو ببینی. (در نسخه‌ی نمایشی سفارش واقعی ثبت نمی‌شود.)', [],
        ['کد تخفیف دارید؟'], [{ label: 'پیگیری سفارش', url: BASE + 'track-order.html' }]);
    }
    if (has(t, ['گارانتی', 'ضمانت', 'اصالت', 'اورجینال'])) {
      return reply('همه‌ی کالاها ضمانت اصالت و سلامت دارن و کالاهای برقی گارانتی معتبر شرکتی دارن که کارتش همراهش ارسال می‌شه.', []);
    }
    if (has(t, ['تماس', 'پشتیبانی انسانی', 'با انسان', 'تلفن'])) {
      return reply('پشتیبانی انسانی هر روز ۹ صبح تا ۹ شب: ۰۲۱-۹۱۰۰۲۰۲۰ — ولی همین‌جا هم بیشتر سؤال‌ها رو فوری جواب می‌دم! 🙂', []);
    }
    var items = ITEMS.slice();
    var notes = [];
    if (has(t, ['تخفیف دار', 'تخفیفدار', 'تخفیف'])) {
      items = items.filter(function (p) { return p.old_price > p.price; })
        .sort(function (a, b) { return (1 - b.price / b.old_price) - (1 - a.price / a.old_price); });
      notes.push('تخفیف‌دارها');
    }
    if (has(t, ['پرفروش', 'محبوب', 'پیشنهاد'])) {
      items.sort(function (a, b) { return b.sales_count - a.sales_count; }); notes.push('پرفروش‌ترین‌ها');
    }
    if (has(t, ['ارزان'])) { items.sort(function (a, b) { return a.price - b.price; }); notes.push('ارزان‌ترین‌ها'); }
    if (has(t, ['گران'])) { items.sort(function (a, b) { return b.price - a.price; }); notes.push('گران‌ترین‌ها'); }
    var budget = t.match(/(?:زیر|تا|حداکثر|بودجه)\s*(\d+(?:\.\d+)?)\s*(میلیون|هزار)?/);
    if (budget) {
      var cap = Number(budget[1]) * (budget[2] === 'هزار' ? 1e3 : 1e6);
      items = items.filter(function (p) { return p.price <= cap; });
      notes.push('تا ' + fa(budget[1]) + ' ' + (budget[2] || 'میلیون') + ' تومان');
    }
    var cats = [];
    ITEMS.forEach(function (p) { if (cats.indexOf(p.category) === -1) cats.push(p.category); });
    cats.forEach(function (c) {
      if (t.indexOf(norm(c)) !== -1) {
        items = items.filter(function (p) { return p.category === c; }); notes.push(c);
      }
    });
    // Free-text tokens narrow the filtered set further (e.g. هدفون + budget).
    var stop = ['می', 'خوام', 'میخوام', 'زیر', 'میلیون', 'تومان', 'یه', 'یک', 'رو', 'نشون',
                'بده', 'دارید', 'داری', 'چیا', 'هستن', 'چقدره', 'لطفا', 'برام', 'پیدا', 'کن'];
    var tokens = t.split(' ').filter(function (w) {
      return w.length > 2 && stop.indexOf(w) === -1 && !/^\d+$/.test(w);
    });
    var scored = items.map(function (p) {
      var hay = norm(p.name + ' ' + p.category + ' ' + p.description);
      return { p: p, score: tokens.filter(function (w) { return hay.indexOf(w) !== -1; }).length };
    }).filter(function (x) { return x.score > 0; })
      .sort(function (a, b) { return b.score - a.score; });
    if (scored.length && scored.length < items.length) {
      return reply('این‌ها رو برات پیدا کردم:', scored.map(function (x) { return x.p; }));
    }
    if (!notes.length && !scored.length) {
      return reply('راستش متوجه نشدم 🤔 می‌تونم کالا پیدا کنم — مثلاً «یه هدفون زیر ۵ میلیون» یا «تخفیف‌دارها رو نشون بده» — یا درباره‌ی ارسال، بازگشت، کد تخفیف و پیگیری سفارش بگم.', []);
    }
    if (!items.length) {
      return reply('با این شرایط کالایی پیدا نشد؛ بودجه رو کمی بیشتر کن یا این پرفروش‌ها رو ببین:',
        ITEMS.slice().sort(function (a, b) { return b.sales_count - a.sales_count; }).slice(0, 3));
    }
    return reply(fa(items.length) + ' کالا پیدا شد (' + notes.join('، ') + '):', items);
  };

  // Live-search suggestions + quick view + listing filter, client-side.
  var suggest = function (url) {
    var q = norm(new URL(url, location.href).searchParams.get('q') || '');
    var results = ITEMS.filter(function (p) {
      return norm(p.name + ' ' + p.category).indexOf(q) !== -1;
    }).slice(0, 6).map(function (p) {
      return { name: p.name, url: BASE + 'products/' + p.slug + '.html',
               image: BASE + String(p.image).replace(/^\//, ''), price: money(p.price) };
    });
    return { results: results };
  };
  var quickView = function (slug) {
    var p = ITEMS.filter(function (x) { return x.slug === slug; })[0];
    if (!p) return null;
    return { name: p.name, category: p.category, description: p.description,
             image: BASE + String(p.image).replace(/^\//, ''),
             price: money(p.price),
             old_price: p.old_price > p.price ? money(p.old_price) : null,
             discount_percent: p.old_price > p.price
               ? fa(Math.round((1 - p.price / p.old_price) * 100)) + '٪ تخفیف' : null,
             rating: fa(p.rating), sales_count: fa(p.sales_count),
             stock: p.stock, in_stock: p.stock > 0,
             url: BASE + 'products/' + p.slug + '.html',
             add_url: BASE + 'cart/add/' + p.slug };
  };
  document.addEventListener('DOMContentLoaded', function () {
    var cards = Array.prototype.slice.call(document.querySelectorAll('.product-card'));
    if (!cards.length || !location.search) return;
    var q = new URLSearchParams(location.search);
    var bySlug = {};
    ITEMS.forEach(function (p) { bySlug[p.slug] = p; });
    var visible = 0;
    cards.forEach(function (el) {
      var link = el.querySelector('a[href*="products/"]');
      var slug = link ? (link.getAttribute('href').match(/products\/([\w-]+)\.html/) || [])[1] : null;
      var p = bySlug[slug];
      var show = true;
      if (p) {
        if (q.get('q') && norm(p.name + ' ' + p.category + ' ' + p.description).indexOf(norm(q.get('q'))) === -1) show = false;
        if (q.get('category') && p.category_slug !== q.get('category')) show = false;
        if (q.get('only_discount') && !(p.old_price > p.price)) show = false;
        if (q.get('min_price') && p.price < Number(q.get('min_price'))) show = false;
        if (q.get('max_price') && p.price > Number(q.get('max_price'))) show = false;
        if (q.get('min_rating') && p.rating < Number(q.get('min_rating'))) show = false;
      }
      el.style.display = show ? '' : 'none';
      if (show) visible++;
    });
    var sort = q.get('sort');
    if (sort && cards.length && cards[0].parentNode) {
      var parent = cards[0].parentNode;
      var key = { cheapest: function (p) { return p.price; },
                  expensive: function (p) { return -p.price; },
                  'best-selling': function (p) { return -p.sales_count; } }[sort];
      if (key) {
        cards.sort(function (a, b) {
          var pa = bySlug[(a.querySelector('a[href*="products/"]') || {}).href?.match(/products\/([\w-]+)\.html/)?.[1]];
          var pb = bySlug[(b.querySelector('a[href*="products/"]') || {}).href?.match(/products\/([\w-]+)\.html/)?.[1]];
          return (pa ? key(pa) : 0) - (pb ? key(pb) : 0);
        }).forEach(function (el) { parent.appendChild(el); });
      }
    }
    if (!visible) toast('با این فیلترها کالایی در نسخه‌ی نمایشی پیدا نشد.');
  });
"""

FETCH_JS = r"""
  var realFetch = window.fetch ? window.fetch.bind(window) : null;
  window.fetch = function (input, init) {
    var url = typeof input === 'string' ? input : (input && input.url) || '';
    var path = url;
    try { path = new URL(url, location.href).pathname; } catch (e) { /* keep raw */ }
    if (path.indexOf('/support/ask') !== -1) {
      var message = '';
      try { message = JSON.parse((init && init.body) || '{}').message || ''; } catch (e) { /* ignore */ }
      return json(botReply(message));
    }
    if (path.indexOf('/support/rate') !== -1) return json({ ok: true });
    if (typeof suggest === 'function' && path.indexOf('/search/suggest') !== -1) {
      return json(suggest(url));
    }
    var qv = path.match(/\/products\/([\w-]+)\/quick-view/);
    if (qv && typeof quickView === 'function') {
      var data = quickView(qv[1]);
      if (data) return json(data);
    }
    if (/\/(cart\/add|wishlist|compare|favorite)/.test(path) ||
        /\/properties\/[\w-]+\/(favorite|compare)/.test(path)) {
      cartCount += 1;
      return json({ ok: true, active: true, cart_count_fa: fa(cartCount),
                    message: 'به سبد خرید اضافه شد (نسخه‌ی نمایشی؛ سفارش ثبت نمی‌شود).' });
    }
    if (init && init.method && init.method.toUpperCase() === 'POST') {
      return json({ ok: true, active: true, message: DEMO_NOTE });
    }
    return realFetch ? realFetch(input, init)
                     : Promise.reject(new Error('fetch unavailable in static demo'));
  };
})();
"""

LANDING = """<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>نمونه‌کارهای لاراول — دموهای زنده</title>
<meta name="description" content="دموی زنده‌ی دو وب‌سایت فارسی لاراول: آریا استیت (املاک لوکس) و نوا شاپ (فروشگاه اینترنتی) با بات پشتیبانی قانون‌محور.">
<style>
@font-face{font-family:Vazirmatn;src:url('aria-estate/fonts/Vazirmatn-Regular.woff2') format('woff2');font-weight:400}
@font-face{font-family:Vazirmatn;src:url('aria-estate/fonts/Vazirmatn-Bold.woff2') format('woff2');font-weight:700}
*{box-sizing:border-box}body{margin:0;font-family:Vazirmatn,Tahoma,sans-serif;background:#0b1220;color:#f3f4f6;line-height:2}
main{max-width:960px;margin:0 auto;padding:48px 20px 64px}
h1{font-size:2rem;margin:0 0 8px}.sub{color:#cbd5e1;margin:0 0 32px}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:20px}
.card{background:#111827;border:1px solid #1f2937;border-radius:18px;padding:24px}
.card h2{margin:0 0 6px;font-size:1.4rem}.card p{color:#cbd5e1;margin:0 0 16px}
a.btn{display:inline-block;background:#f59e0b;color:#111827;font-weight:700;text-decoration:none;
padding:8px 22px;border-radius:12px}
.note{margin-top:32px;color:#94a3b8;font-size:.95rem}
a{color:#fbbf24}
</style>
</head>
<body>
<main>
<h1>نمونه‌کارهای لاراول</h1>
<p class="sub">دو وب‌سایت کامل فارسی و راست‌چین با Laravel 13، Blade و SQLite — ۱۳۴ تست (آریا استیت ۶۶ + نوا شاپ ۶۸).</p>
<div class="grid">
<section class="card">
<h2>آریا استیت</h2>
<p>سامانه‌ی املاک لوکس تبریز و تهران: جستجو و فیلتر، مقایسه‌ی ملک، علاقه‌مندی، برآوردگر قیمت، ماشین‌حساب اقساط و دستیار قانون‌محور فارسی.</p>
<a class="btn" href="aria-estate/">مشاهده‌ی دمو</a>
</section>
<section class="card">
<h2>نوا شاپ</h2>
<p>فروشگاه اینترنتی: فیلتر و صفحه‌بندی فارسی، جستجوی زنده، مشاهده‌ی سریع، سبد خرید AJAX، کد تخفیف، گردونه‌ی شانس و پشتیبانی قانون‌محور فارسی.</p>
<a class="btn" href="nova-shop/">مشاهده‌ی دمو</a>
</section>
</div>
<p class="note">این دموها نسخه‌ی استاتیک روی GitHub Pages هستند: صفحات از نسخه‌ی واقعی لاراول خروجی گرفته شده‌اند و
بات پشتیبانی در دمو به‌صورت سمت‌کاربر با همان داده‌های نمونه پاسخ می‌دهد؛ عملیات سروری (ثبت سفارش، رزرو بازدید،
ذخیره‌ی علاقه‌مندی و…) در دمو ثبت نمی‌شوند و در نسخه‌ی کامل فعال‌اند.
کد منبع و راهنمای اجرا: <a href="https://github.com/amirmzvj/laravel-portfolio">github.com/amirmzvj/laravel-portfolio</a></p>
</main>
</body>
</html>
"""


def main():
    if DOCS.exists():
        shutil.rmtree(DOCS)
    DOCS.mkdir(parents=True)
    (DOCS / ".nojekyll").write_text("", encoding="utf-8")
    (DOCS / "index.html").write_text(LANDING, encoding="utf-8")

    for site, cfg in SITES.items():
        out_dir = DOCS / site
        out_dir.mkdir(parents=True)
        items = load_items(site)
        blobs = []
        pages = dict(cfg["pages"])
        detail_path, detail_out = cfg["detail"]
        for item in items:
            pages[detail_path.format(slug=item["slug"])] = detail_out.format(slug=item["slug"])
        for route, out_rel in pages.items():
            html = fetch(cfg["base"] + route)
            if out_rel in ("properties.html", "shop.html"):
                html = merge_listing(html, site)
            html = rewrite(html, site, out_rel)
            target = out_dir / out_rel
            target.parent.mkdir(parents=True, exist_ok=True)
            target.write_text(html, encoding="utf-8")
            blobs.append(html)
        # bot shim with embedded sample data
        template = ARIA_JS if site == "aria-estate" else NOVA_JS
        data_json = json.dumps(items, ensure_ascii=False)
        shim = COMMON_JS + template.replace("__DATA__", data_json) + FETCH_JS
        (out_dir / "demo-bot.js").write_text(shim, encoding="utf-8")
        blobs.append(data_json)
        count, missing = copy_assets(site, out_dir, blobs)
        print(f"{site}: {len(pages)} pages, {len(items)} items, {count} images"
              + (f", MISSING {missing}" if missing else ""))
    print("docs/ ready:", DOCS)


if __name__ == "__main__":
    main()
