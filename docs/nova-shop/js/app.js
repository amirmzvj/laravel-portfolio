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

    // ---- Support chat (server-side bot: POST /support/ask) ----
    const chatRoot = document.getElementById('supportChat');
    const chatToggle = document.getElementById('supportChatToggle');
    const chatWindow = document.getElementById('supportChatWindow');
    if (chatRoot && chatToggle && chatWindow) {
        const messagesEl = document.getElementById('supportChatMessages');
        const quickEl = document.getElementById('supportQuick');
        const input = document.getElementById('supportChatInput');
        const sendBtn = document.getElementById('supportChatSend');
        const badge = document.getElementById('supportUnreadBadge');
        const endpoint = chatRoot.dataset.supportEndpoint;
        const rateEndpoint = chatRoot.dataset.rateEndpoint;
        const liveEl = document.getElementById('supportChatLive');
        const counterEl = document.getElementById('supportChatCounter');
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const STORAGE_KEY = 'nova-support-chat-v1';
        const GREETING = 'سلام! 👋 من دستیار قانون‌محور پشتیبانی نوا شاپم (هوش مصنوعی مولد نیستم). می‌تونم برات کالا پیدا کنم — مثلاً بگو «یه هدفون زیر ۵ میلیون می‌خوام» — یا درباره‌ی ارسال، کد تخفیف، بازگشت کالا و پیگیری سفارش راهنماییت کنم.';
        const DEFAULT_SUGGESTIONS = ['تخفیف‌دارها رو نشون بده', 'پرفروش‌ترین‌ها چیا هستن؟', 'کد تخفیف دارید؟', 'هزینه‌ی ارسال چقدره؟'];

        let history = [];       // [{role, text, time, cards?}]
        let filters = null;     // parsed search filters echoed back to the bot
        let suggestions = DEFAULT_SUGGESTIONS;
        let stage = 'start';    // conversation stage from the bot (smart chips)
        let pending = false;

        const nowTime = () => new Date().toLocaleTimeString('fa-IR', { hour: '2-digit', minute: '2-digit' });
        const scrollDown = (smooth = false) => {
            messagesEl.scrollTo({
                top: messagesEl.scrollHeight,
                behavior: smooth && !reducedMotion ? 'smooth' : 'auto',
            });
        };

        const persist = () => {
            try {
                sessionStorage.setItem(STORAGE_KEY, JSON.stringify({ history, filters, suggestions, stage }));
            } catch (error) { /* storage unavailable: chat still works */ }
        };

        // Dark mode synced with the page theme (html.dark / data-theme)
        // and, when the page has no explicit theme, the OS preference.
        const darkQuery = window.matchMedia('(prefers-color-scheme: dark)');
        const syncChatTheme = () => {
            const root = document.documentElement;
            const explicit = root.dataset.theme
                || (root.classList.contains('dark') ? 'dark' : null)
                || (root.classList.contains('light') ? 'light' : null);
            chatRoot.classList.toggle('is-dark', explicit ? explicit === 'dark' : darkQuery.matches);
        };
        syncChatTheme();
        darkQuery.addEventListener?.('change', syncChatTheme);
        new MutationObserver(syncChatTheme).observe(document.documentElement, {
            attributes: true, attributeFilter: ['class', 'data-theme'],
        });

        const announce = (text) => { if (liveEl) liveEl.textContent = text; };

        const renderActions = (card) => {
            const row = document.createElement('div');
            row.className = 'chat-card-actions';
            (card.actions || []).forEach((action) => {
                if (action.method === 'POST') {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'chat-action-btn';
                    btn.textContent = action.label;
                    btn.setAttribute('aria-label', action.label + (card.title ? ' — ' + card.title : ''));
                    btn.setAttribute('aria-pressed', 'false');
                    btn.addEventListener('click', async () => {
                        btn.disabled = true;
                        try {
                            const response = await fetch(action.url, {
                                method: 'POST',
                                headers: {
                                    Accept: 'application/json',
                                    'X-CSRF-TOKEN': csrf,
                                    'X-Requested-With': 'XMLHttpRequest',
                                },
                            });
                            const data = await response.json();
                            btn.classList.toggle('is-active', !!data.active || action.kind === 'add_to_cart' && data.ok !== false);
                            btn.setAttribute('aria-pressed', data.active ? 'true' : 'false');
                            btn.textContent = action.label + ((data.active || (action.kind === 'add_to_cart' && data.ok !== false)) ? ' ✓' : '');
                            announce(data.message || '');
                            if (data.cart_count_fa) {
                                document.querySelectorAll('[data-cart-count]').forEach((el) => {
                                    el.textContent = data.cart_count_fa;
                                });
                            }
                        } catch (error) {
                            announce('انجام نشد؛ دوباره تلاش کن.');
                        } finally {
                            btn.disabled = false;
                        }
                    });
                    row.appendChild(btn);
                } else if (action.kind !== 'view') {
                    const link = document.createElement('a');
                    link.className = 'chat-action-btn' + (action.disabled ? ' is-disabled' : '');
                    link.href = action.url;
                    link.textContent = action.label;
                    if (action.disabled) link.setAttribute('aria-disabled', 'true');
                    link.setAttribute('aria-label', action.label + (card.title ? ' — ' + card.title : ''));
                    row.appendChild(link);
                }
            });
            return row;
        };

        const renderRating = (message) => {
            const row = document.createElement('div');
            row.className = 'chat-rating';
            row.setAttribute('role', 'group');
            row.setAttribute('aria-label', 'ارزیابی کیفیت پاسخ‌گویی');
            const label = document.createElement('span');
            label.textContent = 'پاسخ‌گویی‌ام چطور بود؟';
            row.appendChild(label);
            [['up', '👍', 'خوب بود'], ['down', '👎', 'خوب نبود']].forEach(([value, emoji, aria]) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'chat-rating-btn';
                btn.textContent = emoji;
                btn.setAttribute('aria-label', aria);
                btn.addEventListener('click', () => {
                    message.rated = value;
                    persist();
                    row.innerHTML = '';
                    const thanks = document.createElement('span');
                    thanks.textContent = 'ممنون از بازخوردت! ' + emoji;
                    row.appendChild(thanks);
                    announce('بازخوردت ثبت شد.');
                    if (rateEndpoint) {
                        fetch(rateEndpoint, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': csrf,
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: JSON.stringify({ rating: value, intent: message.intent || null }),
                        }).catch(() => { /* rating is best-effort */ });
                    }
                });
                row.appendChild(btn);
            });
            return row;
        };

        const renderCards = (cards) => {
            const wrap = document.createElement('div');
            wrap.className = 'chat-cards';
            cards.forEach((card) => {
                const cardWrap = document.createElement('div');
                cardWrap.className = 'chat-card-wrap';
                const link = document.createElement('a');
                link.className = 'chat-card';
                link.href = card.url || '#';

                if (card.image) {
                    const img = document.createElement('img');
                    img.src = card.image;
                    img.alt = '';
                    img.loading = 'lazy';
                    link.appendChild(img);
                }
                const body = document.createElement('span');
                body.className = 'chat-card-body';

                const title = document.createElement('strong');
                title.textContent = card.title || '';
                body.appendChild(title);

                if (card.subtitle) {
                    const subtitle = document.createElement('small');
                    subtitle.textContent = card.subtitle;
                    body.appendChild(subtitle);
                }

                const priceRow = document.createElement('span');
                priceRow.className = 'chat-card-price';
                if (card.old_price) {
                    const old = document.createElement('del');
                    old.textContent = card.old_price;
                    priceRow.appendChild(old);
                }
                const price = document.createElement('b');
                price.textContent = card.price || '';
                priceRow.appendChild(price);
                if (card.discount_percent) {
                    const off = document.createElement('em');
                    off.textContent = faDigits(card.discount_percent) + '٪ تخفیف';
                    priceRow.appendChild(off);
                }
                body.appendChild(priceRow);
                link.appendChild(body);
                cardWrap.appendChild(link);
                if (card.actions && card.actions.length) {
                    cardWrap.appendChild(renderActions(card));
                }
                wrap.appendChild(cardWrap);
            });
            return wrap;
        };

        const renderMessage = (message, animate = false) => {
            const row = document.createElement('div');
            row.className = 'chat-row ' + message.role + (animate && !reducedMotion ? ' chat-row-enter' : '');

            const bubble = document.createElement('div');
            bubble.className = 'chat-msg ' + message.role;
            bubble.textContent = message.text;
            row.appendChild(bubble);

            if (message.cards && message.cards.length) {
                row.appendChild(renderCards(message.cards));
            }

            if (message.actions && message.actions.length) {
                row.appendChild(renderActions({ title: '', actions: message.actions }));
            }

            if (message.links && message.links.length) {
                const links = document.createElement('div');
                links.className = 'chat-links';
                message.links.forEach((item) => {
                    const chip = document.createElement('a');
                    chip.className = 'chat-link-chip';
                    chip.href = item.url;
                    chip.textContent = item.label;
                    links.appendChild(chip);
                });
                row.appendChild(links);
            }

            if (message.askRating && !message.rated) {
                row.appendChild(renderRating(message));
            }

            const time = document.createElement('small');
            time.className = 'chat-time';
            time.textContent = message.time || '';
            if (message.role === 'user') {
                const seen = document.createElement('span');
                seen.className = 'chat-seen' + (message.seen ? ' is-seen' : '');
                seen.textContent = message.seen ? ' ✓✓ دیده شد' : ' ✓ ارسال شد';
                seen.setAttribute('aria-label', message.seen ? 'پیام دیده شد' : 'پیام ارسال شد');
                time.appendChild(seen);
            }
            row.appendChild(time);

            messagesEl.appendChild(row);
            scrollDown();
            return row;
        };

        const renderSuggestions = () => {
            quickEl.innerHTML = '';
            quickEl.dataset.stage = stage;
            suggestions.forEach((text, index) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.textContent = text;
                btn.style.setProperty('--chip-i', index);
                if (!reducedMotion) btn.classList.add('chat-chip-enter');
                btn.addEventListener('click', () => ask(text));
                btn.addEventListener('keydown', (event) => {
                    if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
                    event.preventDefault();
                    const chips = Array.from(quickEl.querySelectorAll('button'));
                    const index = chips.indexOf(btn);
                    const next = event.key === 'ArrowLeft'
                        ? chips[(index + 1) % chips.length]
                        : chips[(index - 1 + chips.length) % chips.length];
                    if (next) next.focus();
                });
                quickEl.appendChild(btn);
            });
        };

        const addMessage = (role, text, cards, extra = {}) => {
            const message = { role, text, time: nowTime(), cards: cards || [], ...extra };
            history.push(message);
            history = history.slice(-60);
            renderMessage(message, true);
            scrollDown(true);
            persist();
            return message;
        };

        const showTyping = () => {
            const row = document.createElement('div');
            row.className = 'chat-row bot';
            row.setAttribute('role', 'status');
            row.setAttribute('aria-label', 'پشتیبانی در حال نوشتن است');
            const bubble = document.createElement('div');
            bubble.className = 'chat-msg bot chat-typing-bubble';
            bubble.innerHTML = '<span class="chat-typing"><span></span><span></span><span></span></span>';
            row.appendChild(bubble);
            messagesEl.appendChild(row);
            scrollDown();
            return row;
        };

        const ask = async (rawText) => {
            const text = (rawText || '').trim();
            if (!text || pending) return;
            pending = true;
            if (sendBtn) sendBtn.disabled = true;
            const chatHistory = history
                .filter((m) => m.role === 'user')
                .map((m) => m.text)
                .slice(-6);
            const userMessage = addMessage('user', text, [], { seen: false });
            const userRow = messagesEl.lastElementChild;
            const typing = showTyping();
            const startedAt = Date.now();

            try {
                const controller = new AbortController();
                const timer = setTimeout(() => controller.abort(), 15000);
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ message: text, filters, history: chatHistory }),
                    signal: controller.signal,
                });
                clearTimeout(timer);
                if (!response.ok) throw new Error('support bot request failed');
                const data = await response.json();

                // Keep the typing indicator briefly so replies feel natural.
                const wait = reducedMotion ? 0 : Math.max(0, 450 - (Date.now() - startedAt));
                if (wait) await new Promise((resolve) => setTimeout(resolve, wait));

                filters = data.filters || null;
                if (Array.isArray(data.suggestions) && data.suggestions.length) {
                    suggestions = data.suggestions;
                }
                if (data.stage) stage = data.stage;
                if (data.cart_count_fa) {
                    document.querySelectorAll('[data-cart-count]').forEach((el) => {
                        el.textContent = data.cart_count_fa;
                    });
                }
                typing.remove();
                userMessage.seen = true;
                const seenEl = userRow ? userRow.querySelector('.chat-seen') : null;
                if (seenEl) {
                    seenEl.className = 'chat-seen is-seen';
                    seenEl.textContent = ' ✓✓ دیده شد';
                }
                addMessage('bot', data.reply || 'پاسخی دریافت نشد؛ دوباره تلاش کن.', data.cards || [], {
                    links: data.links || [],
                    actions: data.actions || [],
                    askRating: !!data.ask_rating,
                    intent: data.intent || null,
                });
                renderSuggestions();
                persist();
            } catch (error) {
                typing.remove();
                addMessage('bot', 'ببخشید، ارتباطم با سرور قطع شد. 😔 اینترنتت رو بررسی کن و دوباره بفرست؛ یا با پشتیبانی انسانی با شماره‌ی ۰۲۱-۹۱۰۰۲۰۲۰ در تماس باش.');
                suggestions = ['تخفیف‌دارها رو نشون بده', 'هزینه‌ی ارسال چقدره؟'];
                renderSuggestions();
                persist();
            } finally {
                pending = false;
                if (sendBtn) sendBtn.disabled = false;
                input.focus();
            }
        };

        const setUnread = (show) => {
            if (!badge) return;
            badge.hidden = !show;
            chatToggle.classList.toggle('has-unread', show);
        };

        const openChat = () => {
            chatWindow.hidden = false;
            chatWindow.classList.remove('chat-window-enter');
            if (!reducedMotion) {
                // Restart the open animation on every open.
                void chatWindow.offsetWidth;
                chatWindow.classList.add('chat-window-enter');
            }
            chatToggle.setAttribute('aria-expanded', 'true');
            setUnread(false);
            scrollDown();
            input.focus();
        };
        const closeChat = () => {
            chatWindow.hidden = true;
            chatToggle.setAttribute('aria-expanded', 'false');
            chatToggle.focus();
        };

        chatToggle.addEventListener('click', () => chatWindow.hidden ? openChat() : closeChat());
        document.getElementById('supportChatClose')?.addEventListener('click', closeChat);
        document.addEventListener('keydown', (event) => {
            if (chatWindow.hidden) return;
            if (event.key === 'Escape') closeChat();
            if (event.key === 'Tab') {
                const focusable = Array.from(chatWindow.querySelectorAll(
                    'button:not([disabled]), a[href], input:not([disabled])'
                )).filter((el) => el.offsetParent !== null);
                if (!focusable.length) return;
                const first = focusable[0];
                const last = focusable[focusable.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
        });
        input.addEventListener('input', () => {
            const length = input.value.length;
            if (counterEl) {
                counterEl.hidden = length < 400;
                counterEl.textContent = length.toLocaleString('fa-IR') + ' از ۵۰۰';
            }
        });
        document.getElementById('supportChatClear')?.addEventListener('click', () => {
            history = [];
            filters = null;
            suggestions = DEFAULT_SUGGESTIONS;
            stage = 'start';
            messagesEl.innerHTML = '';
            try { sessionStorage.removeItem(STORAGE_KEY); } catch (error) { /* noop */ }
            addMessage('bot', GREETING);
            renderSuggestions();
            input.focus();
        });
        document.getElementById('supportChatForm')?.addEventListener('submit', (event) => {
            event.preventDefault();
            const text = input.value;
            input.value = '';
            ask(text);
        });

        // Restore this session's conversation, or greet with an unread badge.
        let restored = false;
        try {
            const saved = JSON.parse(sessionStorage.getItem(STORAGE_KEY) || 'null');
            if (saved && Array.isArray(saved.history) && saved.history.length) {
                history = saved.history;
                filters = saved.filters || null;
                if (Array.isArray(saved.suggestions) && saved.suggestions.length) {
                    suggestions = saved.suggestions;
                }
                if (saved.stage) stage = saved.stage;
                history.forEach((message) => renderMessage(message));
                restored = true;
            }
        } catch (error) { /* corrupted storage: start fresh */ }

        if (!restored) {
            addMessage('bot', GREETING);
            setUnread(true);
        }
        renderSuggestions();

        // Deep link: /#support opens the chat (e.g. from a help page).
        if (window.location.hash === '#support') openChat();
    }

    // ---- Printable invoice ----
    document.querySelectorAll('[data-print-invoice]').forEach((btn) =>
        btn.addEventListener('click', () => window.print()));
});
