// Nova Shop front-end interactions: mobile menu, quantity steppers,
// toast messages and reveal-on-scroll animations.
document.addEventListener('DOMContentLoaded', () => {
    // Mobile navigation
    const toggle = document.getElementById('menuToggle');
    const nav = document.getElementById('mainNav');
    if (toggle && nav) {
        toggle.addEventListener('click', () => {
            const open = nav.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        nav.querySelectorAll('a').forEach((link) =>
            link.addEventListener('click', () => nav.classList.remove('open')));
    }

    // Quantity steppers (product page + cart)
    document.querySelectorAll('[data-stepper]').forEach((stepper) => {
        const input = stepper.querySelector('input[type="number"]');
        if (!input) return;
        stepper.querySelectorAll('[data-step]').forEach((button) => {
            button.addEventListener('click', () => {
                const step = parseInt(button.dataset.step, 10);
                const min = input.min === '' ? 0 : parseInt(input.min, 10);
                const max = input.max === '' ? Infinity : parseInt(input.max, 10);
                const current = parseInt(input.value, 10) || 0;
                input.value = Math.min(max, Math.max(min, current + step));
                input.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });
    });

    // Flash toasts: slide in, then dismiss automatically
    document.querySelectorAll('.toast').forEach((toast) => {
        requestAnimationFrame(() => toast.classList.add('show'));
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 400);
        }, 4200);
        toast.addEventListener('click', () => toast.remove());
    });

    // Reveal elements as they enter the viewport
    const revealables = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });
        revealables.forEach((el) => observer.observe(el));
    } else {
        revealables.forEach((el) => el.classList.add('visible'));
    }
});

// Nova Shop extras: scroll progress, back-to-top, live search suggestions,
// festival countdown, add-to-cart fly animation and gentle 3D card tilt.
document.addEventListener('DOMContentLoaded', () => {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const faDigits = (value) => String(value).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);

    // Scroll progress bar + back-to-top button
    const progress = document.getElementById('scrollProgress');
    const backToTop = document.getElementById('backToTop');
    const onScroll = () => {
        const max = document.documentElement.scrollHeight - window.innerHeight;
        const ratio = max > 0 ? window.scrollY / max : 0;
        if (progress) progress.style.width = (ratio * 100) + '%';
        if (backToTop) backToTop.classList.toggle('show', window.scrollY > 500);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    if (backToTop) {
        backToTop.addEventListener('click', () =>
            window.scrollTo({ top: 0, behavior: reducedMotion ? 'auto' : 'smooth' }));
    }

    // Live search suggestions (header + shop filter)
    document.querySelectorAll('input[data-suggest]').forEach((input) => {
        const box = input.closest('form, label')?.querySelector('.search-suggestions');
        if (!box) return;
        let timer = null;
        let controller = null;

        const close = () => { box.hidden = true; box.innerHTML = ''; };
        const escapeHtml = (text) => text.replace(/[&<>"']/g, (c) =>
            ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

        input.addEventListener('input', () => {
            clearTimeout(timer);
            const term = input.value.trim();
            if (term.length < 2) { close(); return; }
            timer = setTimeout(async () => {
                controller?.abort();
                controller = new AbortController();
                try {
                    const response = await fetch(
                        input.dataset.suggest + '?q=' + encodeURIComponent(term),
                        { headers: { Accept: 'application/json' }, signal: controller.signal });
                    const data = await response.json();
                    if (!data.results.length) {
                        box.innerHTML = '<div class="suggestion-empty">کالایی با این نام پیدا نشد.</div>';
                    } else {
                        box.innerHTML = data.results.map((item) => `
                            <a class="suggestion-item" href="${escapeHtml(item.url)}">
                                <img src="${escapeHtml(item.image || '')}" alt="">
                                <span>
                                    <span class="suggestion-name">${escapeHtml(item.name)}</span><br>
                                    <span class="suggestion-price">${escapeHtml(item.price)}</span>
                                </span>
                            </a>`).join('');
                    }
                    box.hidden = false;
                } catch (error) {
                    if (error.name !== 'AbortError') close();
                }
            }, 250);
        });

        input.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') close();
        });
        document.addEventListener('click', (event) => {
            if (!box.contains(event.target) && event.target !== input) close();
        });
    });

    // Festival countdown to the end of the current week (Friday 23:59:59)
    const countdown = document.querySelector('[data-countdown]');
    if (countdown) {
        const endOfWeek = () => {
            const now = new Date();
            const end = new Date(now.getFullYear(), now.getMonth(), now.getDate(), 23, 59, 59);
            const daysUntilFriday = (5 - now.getDay() + 7) % 7; // Friday = 5
            end.setDate(end.getDate() + daysUntilFriday);
            if (end <= now) end.setDate(end.getDate() + 7);
            return end;
        };
        const target = endOfWeek();
        const fields = {
            days: countdown.querySelector('[data-cd="days"]'),
            hours: countdown.querySelector('[data-cd="hours"]'),
            minutes: countdown.querySelector('[data-cd="minutes"]'),
            seconds: countdown.querySelector('[data-cd="seconds"]'),
        };
        const pad = (n) => faDigits(String(n).padStart(2, '0'));
        const tick = () => {
            let diff = Math.max(0, Math.floor((target - new Date()) / 1000));
            const days = Math.floor(diff / 86400); diff %= 86400;
            const hours = Math.floor(diff / 3600); diff %= 3600;
            const minutes = Math.floor(diff / 60);
            const seconds = diff % 60;
            if (fields.days) fields.days.textContent = faDigits(days);
            if (fields.hours) fields.hours.textContent = pad(hours);
            if (fields.minutes) fields.minutes.textContent = pad(minutes);
            if (fields.seconds) fields.seconds.textContent = pad(seconds);
        };
        tick();
        setInterval(tick, 1000);
    }

    // Add-to-cart via AJAX: no page reload, scroll position stays put.
    // Falls back to a normal form submit when fetch is unavailable.
    const cartBtn = document.querySelector('.cart-btn');
    const showToast = (message, type = 'success') => {
        document.querySelectorAll('.toast').forEach((t) => t.remove());
        const toast = document.createElement('div');
        toast.className = 'toast toast-' + type;
        toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
        toast.textContent = message;
        document.body.appendChild(toast);
        requestAnimationFrame(() => toast.classList.add('show'));
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 400);
        }, 4200);
        toast.addEventListener('click', () => toast.remove());
    };
    window.novaShowToast = showToast;

    const updateCartBadge = (countFa) => {
        if (!cartBtn) return;
        let badge = cartBtn.querySelector('.cart-badge');
        if (!badge) {
            badge = document.createElement('span');
            badge.className = 'cart-badge';
            cartBtn.appendChild(badge);
        }
        badge.textContent = countFa;
        badge.classList.remove('pulse');
        void badge.offsetWidth;
        badge.classList.add('pulse');
    };

    const flyToCart = (button) => {
        if (reducedMotion || !cartBtn || !button) return;
        const from = button.getBoundingClientRect();
        const to = cartBtn.getBoundingClientRect();
        const dot = document.createElement('div');
        dot.className = 'fly-dot';
        const size = 22;
        dot.style.width = dot.style.height = size + 'px';
        dot.style.left = (from.left + from.width / 2 - size / 2) + 'px';
        dot.style.top = (from.top + from.height / 2 - size / 2) + 'px';
        document.body.appendChild(dot);
        const dx = (to.left + to.width / 2) - (from.left + from.width / 2);
        const dy = (to.top + to.height / 2) - (from.top + from.height / 2);
        const animation = dot.animate([
            { transform: 'translate(0, 0) scale(1)', opacity: 1 },
            { transform: `translate(${dx * 0.55}px, ${dy - 90}px) scale(.8)`, opacity: 1, offset: 0.55 },
            { transform: `translate(${dx}px, ${dy}px) scale(.35)`, opacity: 0.7 },
        ], { duration: 680, easing: 'cubic-bezier(.3,.7,.4,1)' });
        animation.onfinish = () => dot.remove();
    };

    // Event delegation so the quick-view modal form works too.
    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('form.add-to-cart-form');
        if (!form || !window.fetch) return;
        const button = form.querySelector('button[type="submit"]');
        if (button && button.disabled) return;
        event.preventDefault();
        if (button) button.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const data = await response.json().catch(() => null);
            if (response.ok && data && data.ok) {
                flyToCart(button);
                updateCartBadge(data.cart_count_fa);
                showToast(data.message, 'success');
                const modal = document.getElementById('quickViewModal');
                if (modal && form.id === 'quickViewForm') {
                    setTimeout(() => { modal.hidden = true; }, 450);
                }
            } else {
                showToast((data && data.message) || 'افزودن به سبد انجام نشد؛ دوباره تلاش کن.', 'error');
            }
        } catch (error) {
            showToast('ارتباط با سرور برقرار نشد؛ اینترنتت رو بررسی کن.', 'error');
        } finally {
            if (button) button.disabled = false;
        }
    });

    // Gentle 3D tilt on product cards
    if (!reducedMotion && window.matchMedia('(hover: hover)').matches) {
        document.querySelectorAll('.product-card').forEach((card) => {
            card.addEventListener('mousemove', (event) => {
                const rect = card.getBoundingClientRect();
                const x = (event.clientX - rect.left) / rect.width - 0.5;
                const y = (event.clientY - rect.top) / rect.height - 0.5;
                card.style.transform =
                    `translateY(-7px) rotateX(${(-y * 5).toFixed(2)}deg) rotateY(${(x * 5).toFixed(2)}deg)`;
            });
            card.addEventListener('mouseleave', () => { card.style.transform = ''; });
        });
    }
});

// Nova Shop extras 2: quick view, grid/list toggle, wheel of fortune,
// support chat and printable invoice.
document.addEventListener('DOMContentLoaded', () => {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const faDigits = (value) => String(value).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);

    // ---- Quick view modal ----
    const modal = document.getElementById('quickViewModal');
    if (modal) {
        const closeModal = () => { modal.hidden = true; };
        modal.querySelector('[data-close-modal]')?.addEventListener('click', closeModal);
        modal.addEventListener('click', (event) => { if (event.target === modal) closeModal(); });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.hidden) closeModal();
        });

        document.addEventListener('click', async (event) => {
            const trigger = event.target.closest('[data-quick-view]');
            if (!trigger) return;
            try {
                const response = await fetch(trigger.dataset.quickView, {
                    headers: { Accept: 'application/json' },
                });
                if (!response.ok) throw new Error('quick view failed');
                const data = await response.json();
                const set = (id, value) => {
                    const el = document.getElementById(id);
                    if (el) el.textContent = value ?? '';
                };
                const img = document.getElementById('quickViewImage');
                img.src = data.image || '';
                img.alt = data.name;
                const discount = document.getElementById('quickViewDiscount');
                discount.hidden = !data.discount_percent;
                discount.textContent = data.discount_percent || '';
                set('quickViewCategory', data.category);
                set('quickViewName', data.name);
                set('quickViewRating', data.rating);
                set('quickViewSales', data.sales_count + ' فروش');
                set('quickViewDesc', data.description);
                const oldPrice = document.getElementById('quickViewOldPrice');
                oldPrice.hidden = !data.old_price;
                oldPrice.textContent = data.old_price || '';
                set('quickViewPrice', data.price);
                const stock = document.getElementById('quickViewStock');
                stock.textContent = data.in_stock
                    ? 'موجود در انبار' + (data.stock <= 10 ? ' — فقط ' + faDigits(data.stock) + ' عدد باقی مانده' : '')
                    : 'این کالا فعلاً ناموجود است.';
                stock.className = data.in_stock ? 'stock-ok' : 'stock-out';
                const form = document.getElementById('quickViewForm');
                form.action = data.add_url;
                const qty = document.getElementById('quickViewQty');
                qty.value = 1;
                qty.max = Math.max(1, data.stock);
                document.getElementById('quickViewAddBtn').disabled = !data.in_stock;
                document.getElementById('quickViewLink').href = data.url;
                modal.hidden = false;
            } catch (error) {
                window.novaShowToast?.('مشاهده‌ی سریع کالا انجام نشد؛ دوباره تلاش کن.', 'error');
            }
        });
    }

    // ---- Shop grid/list view toggle (persisted) ----
    const shopGrid = document.getElementById('shopGrid');
    if (shopGrid) {
        const buttons = document.querySelectorAll('[data-view-mode]');
        const applyMode = (mode) => {
            shopGrid.classList.toggle('view-list', mode === 'list');
            buttons.forEach((btn) => {
                const active = btn.dataset.viewMode === mode;
                btn.classList.toggle('active', active);
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
        };
        applyMode(localStorage.getItem('nova-shop-view') === 'list' ? 'list' : 'grid');
        buttons.forEach((btn) => btn.addEventListener('click', () => {
            localStorage.setItem('nova-shop-view', btn.dataset.viewMode);
            applyMode(btn.dataset.viewMode);
        }));
    }

    // ---- Wheel of fortune (one spin per day) ----
    const wheel = document.getElementById('fortuneWheel');
    const spinBtn = document.getElementById('wheelSpinBtn');
    if (wheel && spinBtn) {
        const result = document.getElementById('wheelResult');
        const codeBox = document.getElementById('wheelCode');
        const codeText = document.getElementById('wheelCodeText');
        // Segment index -> prize code (null = پوچ). Segments start at the
        // top and go clockwise every 60 degrees.
        const segments = ['NOVA10', null, 'WELCOME15', null, 'NOVA10', null];
        const todayKey = 'nova-wheel-' + new Date().toISOString().slice(0, 10);
        let rotation = 0;

        const showPrize = (code) => {
            if (code) {
                result.textContent = 'تبریک! کد تخفیف بردی 🎉';
                codeText.textContent = code;
                codeBox.hidden = false;
            } else {
                result.textContent = 'این بار پوچ شد؛ فردا دوباره شانست رو امتحان کن.';
                codeBox.hidden = true;
            }
        };

        const previous = localStorage.getItem(todayKey);
        if (previous !== null) {
            spinBtn.disabled = true;
            spinBtn.textContent = 'امروز گردونه رو چرخوندی';
            showPrize(previous === 'none' ? null : previous);
        }

        spinBtn.addEventListener('click', () => {
            if (localStorage.getItem(todayKey) !== null) return;
            spinBtn.disabled = true;
            // Weighted pick: 35% NOVA10, 15% WELCOME15, 50% پوچ.
            const roll = Math.random();
            const prize = roll < 0.35 ? 'NOVA10' : (roll < 0.5 ? 'WELCOME15' : null);
            const candidates = segments
                .map((code, index) => (code === prize ? index : -1))
                .filter((index) => index >= 0);
            const segment = candidates[Math.floor(Math.random() * candidates.length)];
            const jitter = Math.floor(Math.random() * 36) - 18;
            rotation += 360 * 5 - segment * 60 + jitter - (rotation % 360);
            wheel.style.transform = `rotate(${rotation}deg)`;
            result.textContent = 'گردونه داره می‌چرخه…';
            codeBox.hidden = true;
            setTimeout(() => {
                localStorage.setItem(todayKey, prize ?? 'none');
                spinBtn.textContent = 'امروز گردونه رو چرخوندی';
                showPrize(prize);
            }, reducedMotion ? 60 : 4300);
        });

        document.getElementById('wheelCopyBtn')?.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(codeText.textContent);
                window.novaShowToast?.('کد تخفیف کپی شد؛ توی سبد خرید واردش کن.');
            } catch (error) {
                window.novaShowToast?.('کپی خودکار نشد؛ کد رو دستی وارد کن: ' + codeText.textContent, 'error');
            }
        });
    }

    // ---- Support chat (rule-based demo bot) ----
    const chatToggle = document.getElementById('supportChatToggle');
    const chatWindow = document.getElementById('supportChatWindow');
    if (chatToggle && chatWindow) {
        const messages = document.getElementById('supportChatMessages');
        const input = document.getElementById('supportChatInput');
        let greeted = false;

        const addMessage = (text, who = 'bot', isHtml = false) => {
            const bubble = document.createElement('div');
            bubble.className = 'chat-msg ' + who;
            if (isHtml) bubble.innerHTML = text; else bubble.textContent = text;
            messages.appendChild(bubble);
            messages.scrollTop = messages.scrollHeight;
            return bubble;
        };

        const replyFor = (text) => {
            const t = text.replace(/[ي]/g, 'ی').replace(/[ك]/g, 'ک');
            if (/(سلام|درود|وقت بخیر)/.test(t)) return 'سلام! خوش اومدی به نوا شاپ 🌟 چطور می‌تونم کمکت کنم؟';
            if (/(ارسال|پست|تحویل|چند روز)/.test(t)) return 'ارسال به سراسر کشور انجام می‌شه و معمولاً ۲ تا ۴ روز کاری طول می‌کشه. برای سفارش‌های بالای ۵۰۰ هزار تومان ارسال رایگانه.';
            if (/(بازگشت|مرجوع|برگردون|پس دادن)/.test(t)) return 'تا ۷ روز بعد از تحویل، بدون قید و شرط می‌تونی کالا رو برگردونی و مبلغت کامل برگشت داده می‌شه.';
            if (/(تخفیف|کد|کوپن|گردونه)/.test(t)) return 'دو کد تخفیف داریم: <b dir="ltr">NOVA10</b> برای ۱۰٪ تخفیف و <b dir="ltr">WELCOME15</b> برای ۱۵٪ تخفیف خرید بالای ۲ میلیون تومان. گردونه‌ی شانس صفحه‌ی اصلی رو هم امتحان کن!';
            if (/(پیگیری|سفارش|کجاست|وضعیت)/.test(t)) return 'برای پیگیری سفارش کافیه کد سفارش و شماره موبایلت رو <a href="/track-order">اینجا</a> وارد کنی تا وضعیتش رو ببینی.';
            if (/(پرداخت|کارت|آنلاین|درگاه)/.test(t)) return 'پرداخت به‌صورت آنلاین و امن انجام می‌شه؛ بعد از ثبت سفارش کد سفارشت رو نگه دار.';
            if (/(موجود|انبار|تموم)/.test(t)) return 'موجودی هر کالا روی صفحه‌ی خودش نوشته شده؛ اگه کالایی ناموجود بود، کالاهای مرتبط رو پایین همون صفحه ببین.';
            if (/(قیمت|ارزان|گران)/.test(t)) return 'قیمت‌ها به‌روزن و روی کالاهای تخفیف‌دار درصد تخفیف مشخصه. توی <a href="/shop">فروشگاه</a> می‌تونی بر اساس قیمت فیلتر و مرتب کنی.';
            if (/(ممنون|مرسی|تشکر)/.test(t)) return 'خواهش می‌کنم! خرید خوبی داشته باشی 🛍️';
            return 'سؤالت رو گرفتم؛ برای راهنمایی دقیق‌تر یکی از گزینه‌های بالا رو انتخاب کن یا درباره‌ی ارسال، بازگشت، کد تخفیف و پیگیری سفارش ازم بپرس.';
        };

        const ask = (text) => {
            const clean = text.trim();
            if (!clean) return;
            addMessage(clean, 'user');
            const typing = addMessage('<span class="chat-typing"><span></span><span></span><span></span></span>', 'bot', true);
            setTimeout(() => {
                typing.remove();
                addMessage(replyFor(clean), 'bot', true);
            }, reducedMotion ? 150 : 850);
        };

        const openChat = () => {
            chatWindow.hidden = false;
            chatToggle.setAttribute('aria-expanded', 'true');
            if (!greeted) {
                greeted = true;
                addMessage('سلام! من دستیار پشتیبانی نوا شاپم. درباره‌ی ارسال، بازگشت کالا، کد تخفیف یا پیگیری سفارش ازم بپرس.');
            }
            input.focus();
        };
        const closeChat = () => {
            chatWindow.hidden = true;
            chatToggle.setAttribute('aria-expanded', 'false');
        };
        chatToggle.addEventListener('click', () => chatWindow.hidden ? openChat() : closeChat());
        document.getElementById('supportChatClose')?.addEventListener('click', closeChat);
        document.querySelectorAll('[data-chat-q]').forEach((btn) =>
            btn.addEventListener('click', () => ask(btn.dataset.chatQ)));
        document.getElementById('supportChatForm')?.addEventListener('submit', (event) => {
            event.preventDefault();
            ask(input.value);
            input.value = '';
        });
    }

    // ---- Printable invoice ----
    document.querySelectorAll('[data-print-invoice]').forEach((btn) =>
        btn.addEventListener('click', () => window.print()));
});
