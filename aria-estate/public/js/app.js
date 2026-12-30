// آریا استیت — small front-end interactions (no build step)
(function () {
    'use strict';

    // Sticky header shadow on scroll
    var header = document.getElementById('siteHeader');
    if (header) {
        var onScroll = function () {
            header.classList.toggle('scrolled', window.scrollY > 24);
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    // Mobile menu
    var toggle = document.getElementById('menuToggle');
    var nav = document.getElementById('mainNav');
    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            var open = nav.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        nav.addEventListener('click', function (event) {
            if (event.target.tagName === 'A') {
                nav.classList.remove('open');
                toggle.setAttribute('aria-expanded', 'false');
            }
        });
    }

    // Reveal on scroll
    var revealItems = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window && revealItems.length) {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry, index) {
                if (entry.isIntersecting) {
                    entry.target.style.transitionDelay = (index % 3) * 90 + 'ms';
                    entry.target.classList.add('visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        revealItems.forEach(function (item) { observer.observe(item); });
    } else {
        revealItems.forEach(function (item) { item.classList.add('visible'); });
    }

    var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var faNumber = function (n) {
        return Math.round(n).toLocaleString('fa-IR');
    };

    // Scroll progress bar + back to top
    var progress = document.getElementById('scrollProgress');
    var backToTop = document.getElementById('backToTop');
    var onScrollFx = function () {
        var max = document.documentElement.scrollHeight - window.innerHeight;
        if (progress) {
            progress.style.width = (max > 0 ? (window.scrollY / max) * 100 : 0) + '%';
        }
        if (backToTop) {
            backToTop.classList.toggle('show', window.scrollY > 600);
        }
    };
    window.addEventListener('scroll', onScrollFx, { passive: true });
    onScrollFx();
    if (backToTop) {
        backToTop.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: reducedMotion ? 'auto' : 'smooth' });
        });
    }

    // Toast auto-hide
    var toast = document.getElementById('toast');
    if (toast) {
        setTimeout(function () { toast.classList.add('hide'); }, 3200);
        setTimeout(function () { toast.remove(); }, 3700);
    }

    // Fade images in once loaded (skeleton shimmer before that)
    document.querySelectorAll('.fade-img').forEach(function (img) {
        if (img.complete && img.naturalWidth) {
            img.classList.add('loaded');
        } else {
            img.addEventListener('load', function () { img.classList.add('loaded'); });
            img.addEventListener('error', function () { img.classList.add('loaded'); });
        }
    });

    // Animated home stats counters
    var counters = document.querySelectorAll('.stat-count');
    var animateCounter = function (el) {
        var target = parseInt(el.getAttribute('data-count'), 10) || 0;
        var suffix = el.getAttribute('data-suffix') || '';
        if (reducedMotion || target === 0) {
            el.textContent = faNumber(target) + suffix;
            return;
        }
        var duration = 1600;
        var start = null;
        var step = function (timestamp) {
            if (!start) start = timestamp;
            var ratio = Math.min((timestamp - start) / duration, 1);
            var eased = 1 - Math.pow(1 - ratio, 3);
            el.textContent = faNumber(target * eased) + suffix;
            if (ratio < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    };
    if (counters.length && 'IntersectionObserver' in window) {
        var counterObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    animateCounter(entry.target);
                    counterObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.4 });
        counters.forEach(function (el) { counterObserver.observe(el); });
    } else {
        counters.forEach(animateCounter);
    }

    // Property gallery switcher + lightbox
    var mainImage = document.getElementById('galleryMain');
    var thumbs = document.querySelectorAll('.gallery-thumb');
    var galleryImages = [];
    thumbs.forEach(function (thumb) { galleryImages.push(thumb.getAttribute('data-src')); });
    if (mainImage && !galleryImages.length) galleryImages = [mainImage.getAttribute('src')];
    var currentIndex = 0;

    var setGalleryImage = function (index) {
        if (!galleryImages.length) return;
        currentIndex = (index + galleryImages.length) % galleryImages.length;
        var src = galleryImages[currentIndex];
        if (mainImage && mainImage.getAttribute('src') !== src) {
            mainImage.classList.add('fading');
            var preload = new Image();
            preload.onload = function () {
                mainImage.setAttribute('src', src);
                mainImage.classList.remove('fading');
            };
            preload.src = src;
        }
        thumbs.forEach(function (t, i) { t.classList.toggle('active', i === currentIndex); });
    };

    thumbs.forEach(function (thumb, index) {
        thumb.addEventListener('click', function () { setGalleryImage(index); });
    });

    var lightbox = document.getElementById('lightbox');
    var lightboxImg = document.getElementById('lightboxImg');
    var lightboxCounter = document.getElementById('lightboxCounter');
    var galleryWrap = document.getElementById('galleryMainWrap');

    var renderLightbox = function () {
        if (!lightboxImg) return;
        lightboxImg.setAttribute('src', galleryImages[currentIndex]);
        if (lightboxCounter) {
            lightboxCounter.textContent = 'عکس ' + faNumber(currentIndex + 1) + ' از ' + faNumber(galleryImages.length);
        }
    };
    var openLightbox = function () {
        if (!lightbox) return;
        renderLightbox();
        lightbox.hidden = false;
        document.body.style.overflow = 'hidden';
    };
    var closeLightbox = function () {
        if (!lightbox) return;
        lightbox.hidden = true;
        document.body.style.overflow = '';
    };
    var stepLightbox = function (delta) {
        setGalleryImage(currentIndex + delta);
        renderLightbox();
    };

    if (galleryWrap && lightbox) {
        galleryWrap.addEventListener('click', openLightbox);
        galleryWrap.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                openLightbox();
            }
        });
        document.getElementById('lightboxClose').addEventListener('click', closeLightbox);
        document.getElementById('lightboxPrev').addEventListener('click', function () { stepLightbox(-1); });
        document.getElementById('lightboxNext').addEventListener('click', function () { stepLightbox(1); });
        lightbox.addEventListener('click', function (event) {
            if (event.target === lightbox) closeLightbox();
        });
        document.addEventListener('keydown', function (event) {
            if (lightbox.hidden) return;
            if (event.key === 'Escape') closeLightbox();
            if (event.key === 'ArrowLeft') stepLightbox(1);   // RTL: left = next
            if (event.key === 'ArrowRight') stepLightbox(-1); // RTL: right = previous
        });
    }

    // Loan / installment calculator (sale properties)
    var calculator = document.getElementById('loanCalculator');
    if (calculator) {
        var price = parseFloat(calculator.getAttribute('data-price')) || 0;
        var downInput = document.getElementById('calcDownPercent');
        var termInput = document.getElementById('calcTerm');
        var rateInput = document.getElementById('calcRate');
        var money = function (n) { return faNumber(n) + ' تومان'; };

        var updateCalculator = function () {
            var downPercent = parseFloat(downInput.value);
            var months = parseInt(termInput.value, 10);
            var annualRate = parseFloat(rateInput.value);

            var downPayment = price * downPercent / 100;
            var loan = price - downPayment;
            var monthlyRate = annualRate / 100 / 12;
            var monthly = monthlyRate > 0
                ? loan * monthlyRate / (1 - Math.pow(1 + monthlyRate, -months))
                : loan / months;
            var total = downPayment + monthly * months;

            document.getElementById('calcDownPercentLabel').textContent = faNumber(downPercent) + '٪ از قیمت';
            document.getElementById('calcDownAmount').textContent = 'مبلغ پیش‌پرداخت: ' + money(downPayment);
            document.getElementById('calcTermLabel').textContent = faNumber(months) + ' ماه';
            document.getElementById('calcTermValue').textContent =
                'معادل ' + faNumber(months / 12) + ' سال بازپرداخت';
            document.getElementById('calcRateLabel').textContent =
                annualRate.toLocaleString('fa-IR') + '٪';
            document.getElementById('calcRateValue').textContent = annualRate === 0
                ? 'بدون سود (قرض‌الحسنه)'
                : 'نرخ سود سالانه‌ی وام';

            document.getElementById('calcMonthly').textContent = money(monthly);
            document.getElementById('calcLoan').textContent = money(loan);
            document.getElementById('calcTotal').textContent = money(total);
            document.getElementById('calcInterest').textContent = money(monthly * months - loan);
        };

        [downInput, termInput, rateInput].forEach(function (input) {
            input.addEventListener('input', updateCalculator);
        });
        updateCalculator();
    }

    // Dynamic toast (copy link, voice search feedback, ...)
    var showToast = function (message) {
        var el = document.createElement('div');
        el.className = 'dynamic-toast';
        el.setAttribute('role', 'status');
        el.textContent = message;
        document.body.appendChild(el);
        setTimeout(function () { el.classList.add('hide'); }, 2600);
        setTimeout(function () { el.remove(); }, 3100);
    };

    // Light / dark theme toggle (persisted in localStorage)
    var themeToggle = document.getElementById('themeToggle');
    var themeIcon = document.getElementById('themeToggleIcon');
    var renderThemeIcon = function () {
        if (themeIcon) {
            themeIcon.textContent =
                document.documentElement.getAttribute('data-theme') === 'dark' ? '☀' : '☾';
        }
    };
    renderThemeIcon();
    if (themeToggle) {
        themeToggle.addEventListener('click', function () {
            var next = document.documentElement.getAttribute('data-theme') === 'dark'
                ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            try { localStorage.setItem('aria-theme', next); } catch (e) { /* ignore */ }
            renderThemeIcon();
        });
    }

    // Copy property link
    var copyBtn = document.getElementById('copyLinkBtn');
    if (copyBtn) {
        copyBtn.addEventListener('click', function () {
            var url = copyBtn.getAttribute('data-url') || window.location.href;
            var done = function () { showToast('لینک ملک کپی شد ✓'); };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(done, function () {
                    window.prompt('لینک ملک را کپی کنید:', url);
                });
            } else {
                var temp = document.createElement('textarea');
                temp.value = url;
                document.body.appendChild(temp);
                temp.select();
                try { document.execCommand('copy'); done(); }
                catch (e) { window.prompt('لینک ملک را کپی کنید:', url); }
                temp.remove();
            }
        });
    }

    // Print brochure
    var printBtn = document.getElementById('printBrochureBtn');
    if (printBtn) {
        printBtn.addEventListener('click', function () { window.print(); });
    }

    // Voice search (Web Speech API, Persian) — only when supported
    var voiceBtn = document.getElementById('voiceSearchBtn');
    var searchInput = document.getElementById('propertySearch');
    var SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (voiceBtn && searchInput && SpeechRecognition) {
        voiceBtn.hidden = false;
        var recognition = new SpeechRecognition();
        recognition.lang = 'fa-IR';
        recognition.interimResults = false;
        recognition.maxAlternatives = 1;
        var listening = false;

        recognition.addEventListener('result', function (event) {
            var transcript = event.results[0][0].transcript.trim();
            if (transcript) {
                searchInput.value = transcript;
                if (searchInput.form) searchInput.form.submit();
            }
        });
        recognition.addEventListener('error', function () {
            showToast('جستجوی صوتی ممکن نشد؛ لطفاً تایپ کنید.');
        });
        recognition.addEventListener('end', function () {
            listening = false;
            voiceBtn.classList.remove('listening');
        });

        voiceBtn.addEventListener('click', function () {
            if (listening) {
                recognition.stop();
                return;
            }
            try {
                recognition.start();
                listening = true;
                voiceBtn.classList.add('listening');
                showToast('در حال شنیدن… نام محله را بگویید.');
            } catch (e) {
                showToast('جستجوی صوتی در این مرورگر در دسترس نیست.');
            }
        });
    }

    // Live price estimate (mirrors App\Support\PriceEstimator)
    var estimateForm = document.getElementById('estimateForm');
    if (estimateForm) {
        var hoods = {};
        try { hoods = JSON.parse(estimateForm.getAttribute('data-hoods') || '{}'); } catch (e) { hoods = {}; }
        var overallAvg = parseFloat(estimateForm.getAttribute('data-overall-avg')) || 0;
        var typeFactors = { apartment: 1, duplex: 1.05, villa: 1.10, penthouse: 1.15 };
        var moneyShort = function (n) {
            if (n >= 1e9) return (Math.round(n / 1e7) / 100).toLocaleString('fa-IR') + ' میلیارد تومان';
            if (n >= 1e6) return (Math.round(n / 1e4) / 100).toLocaleString('fa-IR') + ' میلیون تومان';
            return faNumber(n) + ' تومان';
        };
        var jalaliYearNow = function () {
            try {
                return parseInt(new Intl.DateTimeFormat('fa-IR-u-nu-latn', { year: 'numeric' })
                    .format(new Date()), 10);
            } catch (e) {
                return new Date().getFullYear() - 621;
            }
        };

        var updateEstimate = function () {
            var hoodName = document.getElementById('estimateNeighborhood').value;
            var area = parseFloat(document.getElementById('estimateArea').value) || 0;
            var rooms = parseFloat(document.getElementById('estimateRooms').value) || 0;
            var year = parseFloat(document.getElementById('estimateYear').value) || 0;
            var type = document.getElementById('estimateType').value;
            var rangeEl = document.getElementById('estimateRange');
            if (!hoodName || area < 20) return;

            var hood = hoods[hoodName];
            var fallback = !hood || !hood.avg || hood.samples < 2;
            var avg = fallback ? overallAvg : hood.avg;
            if (!avg) return;

            var age = year ? Math.max(0, jalaliYearNow() - year) : 10;
            var ageFactor = Math.max(0.80, 1.02 - 0.008 * age);
            var expectedRooms = Math.max(1, area / 45);
            var roomsFactor = 1 + Math.max(-0.03, Math.min(0.03, (rooms - expectedRooms) * 0.01));
            var estimate = avg * area * (typeFactors[type] || 1) * ageFactor * roomsFactor;
            var round10m = function (n) { return Math.round(n / 1e7) * 1e7; };

            rangeEl.textContent = moneyShort(round10m(estimate * 0.9)) +
                ' تا ' + moneyShort(round10m(estimate * 1.1));
            document.getElementById('estimateMid').textContent =
                'برآورد میانی: ' + faNumber(round10m(estimate)) + ' تومان';
            document.getElementById('estimateAvg').textContent = moneyShort(avg);
            document.getElementById('estimateBasis').textContent = fallback
                ? 'میانگین کل فایل‌های فروشی'
                : 'فایل‌های فروشی محله‌ی ' + hoodName + ' (' + faNumber(hood.samples) + ' ملک)';
            document.getElementById('estimateAge').textContent = faNumber(age) + ' سال';
        };

        estimateForm.querySelectorAll('input, select').forEach(function (field) {
            field.addEventListener('input', updateEstimate);
            field.addEventListener('change', updateEstimate);
        });
        updateEstimate();
    }

    // Hero parallax (subtle, reduced-motion safe)
    var heroBg = document.querySelector('.hero-bg');
    if (heroBg && !reducedMotion) {
        var heroTicking = false;
        window.addEventListener('scroll', function () {
            if (heroTicking) return;
            heroTicking = true;
            requestAnimationFrame(function () {
                var shift = Math.min(window.scrollY * 0.22, 70);
                heroBg.style.setProperty('--hero-shift', shift + 'px');
                heroTicking = false;
            });
        }, { passive: true });
    }

    // FAQ accordion (one open at a time, aria-expanded kept in sync)
    var faqItems = document.querySelectorAll('.faq-item');
    faqItems.forEach(function (item) {
        var button = item.querySelector('.faq-question');
        var panel = item.querySelector('.faq-panel');
        if (!button || !panel) return;
        button.addEventListener('click', function () {
            var willOpen = !item.classList.contains('open');
            faqItems.forEach(function (other) {
                other.classList.remove('open');
                var otherButton = other.querySelector('.faq-question');
                var otherPanel = other.querySelector('.faq-panel');
                if (otherButton) otherButton.setAttribute('aria-expanded', 'false');
                if (otherPanel) {
                    if (reducedMotion) {
                        otherPanel.hidden = true;
                    } else {
                        setTimeout(function () {
                            if (!other.classList.contains('open')) otherPanel.hidden = true;
                        }, 460);
                    }
                }
            });
            if (willOpen) {
                panel.hidden = false;
                // Force reflow so the grid-rows transition runs from 0fr.
                void panel.offsetHeight;
                item.classList.add('open');
                button.setAttribute('aria-expanded', 'true');
            }
        });
    });

    // Lightbox slideshow autoplay (play/pause; manual nav or close stops it)
    var lightboxPlay = document.getElementById('lightboxPlay');
    if (lightboxPlay && lightbox && galleryImages.length > 1) {
        var slideshowTimer = null;
        var stopSlideshow = function () {
            if (slideshowTimer) {
                clearInterval(slideshowTimer);
                slideshowTimer = null;
            }
            lightboxPlay.classList.remove('playing');
            lightboxPlay.setAttribute('aria-pressed', 'false');
            lightboxPlay.setAttribute('aria-label', 'پخش اسلایدشو');
            lightboxPlay.textContent = '▶ اسلایدشو';
        };
        lightboxPlay.addEventListener('click', function () {
            if (slideshowTimer) {
                stopSlideshow();
                return;
            }
            slideshowTimer = setInterval(function () { stepLightbox(1); }, 3000);
            lightboxPlay.classList.add('playing');
            lightboxPlay.setAttribute('aria-pressed', 'true');
            lightboxPlay.setAttribute('aria-label', 'توقف اسلایدشو');
            lightboxPlay.textContent = '⏸ توقف';
        });
        ['lightboxClose', 'lightboxPrev', 'lightboxNext'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.addEventListener('click', stopSlideshow);
        });
        lightbox.addEventListener('click', function (event) {
            if (event.target === lightbox) stopSlideshow();
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' || event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
                stopSlideshow();
            }
        });
    } else if (lightboxPlay) {
        lightboxPlay.hidden = true;
    }

    // Affordability mini-calculator (estimate page): monthly payment -> max loan/budget
    var affordCalc = document.getElementById('affordCalc');
    if (affordCalc) {
        var affordMonthly = document.getElementById('affordMonthly');
        var affordDown = document.getElementById('affordDown');
        var affordTerm = document.getElementById('affordTerm');
        var affordRate = document.getElementById('affordRate');
        var moneyShortFa = function (n) {
            if (n >= 1e9) return (Math.round(n / 1e7) / 100).toLocaleString('fa-IR') + ' میلیارد تومان';
            if (n >= 1e6) return (Math.round(n / 1e4) / 100).toLocaleString('fa-IR') + ' میلیون تومان';
            return faNumber(n) + ' تومان';
        };
        var updateAfford = function () {
            var monthly = parseFloat(affordMonthly.value) || 0;
            var down = parseFloat(affordDown.value) || 0;
            var years = parseInt(affordTerm.value, 10) || 10;
            var rate = parseFloat(affordRate.value) || 0;
            var months = years * 12;
            var monthlyRate = rate / 100 / 12;
            var maxLoan = monthlyRate > 0
                ? monthly * (1 - Math.pow(1 + monthlyRate, -months)) / monthlyRate
                : monthly * months;
            var budget = maxLoan + down;

            document.getElementById('affordMonthlyLabel').textContent = moneyShortFa(monthly);
            document.getElementById('affordDownLabel').textContent = moneyShortFa(down);
            document.getElementById('affordTermLabel').textContent = faNumber(years) + ' سال';
            document.getElementById('affordRateLabel').textContent = rate.toLocaleString('fa-IR') + '٪';
            document.getElementById('affordBudget').textContent = moneyShortFa(budget);
            document.getElementById('affordLoan').textContent = moneyShortFa(maxLoan);
            document.getElementById('affordDownOut').textContent = moneyShortFa(down);
            document.getElementById('affordTotal').textContent = moneyShortFa(monthly * months);
            var link = document.getElementById('affordLink');
            if (link) {
                link.setAttribute('href', '/properties?transaction=sale&max_price=' + Math.round(budget));
            }
        };
        [affordMonthly, affordDown, affordTerm, affordRate].forEach(function (input) {
            if (input) input.addEventListener('input', updateAfford);
        });
        updateAfford();
    }

    // ---------------------------------------------------------------
    // Support chat widget (دستیار آریا) — POST /support/ask
    // History + last search filters persist in sessionStorage so
    // follow-ups like «ارزان‌ترش رو نشون بده» keep their context.
    // ---------------------------------------------------------------
    var supportChat = document.getElementById('supportChat');
    if (supportChat) {
        var supportFab = document.getElementById('supportFab');
        var supportWindow = document.getElementById('supportWindow');
        var supportBadge = document.getElementById('supportBadge');
        var supportMessages = document.getElementById('supportMessages');
        var supportChips = document.getElementById('supportChips');
        var supportForm = document.getElementById('supportForm');
        var supportInput = document.getElementById('supportInput');
        var supportSend = document.getElementById('supportSend');
        var supportEndpoint = supportChat.getAttribute('data-endpoint');
        var supportRateEndpoint = supportChat.getAttribute('data-rate-endpoint');
        var supportLive = document.getElementById('supportLive');
        var supportCounter = document.getElementById('supportCounter');
        var csrfMeta = document.querySelector('meta[name="csrf-token"]');
        var storageKey = 'aria-support-chat-v1';
        var chatState = { messages: [], filters: {}, prefs: {}, state: {}, stage: 'start', greeted: false, opened: false };
        var sending = false;

        try {
            var savedChat = JSON.parse(sessionStorage.getItem(storageKey) || 'null');
            if (savedChat && Array.isArray(savedChat.messages)) chatState = savedChat;
        } catch (e) { /* sessionStorage unavailable: keep in-memory state */ }

        var persistChat = function () {
            try { sessionStorage.setItem(storageKey, JSON.stringify(chatState)); } catch (e) { /* ignore */ }
        };

        // Dark mode follows the site theme (html[data-theme]) live.
        var syncSupportTheme = function () {
            supportChat.setAttribute('data-theme',
                document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light');
        };
        syncSupportTheme();
        if (window.MutationObserver) {
            new MutationObserver(syncSupportTheme).observe(document.documentElement, {
                attributes: true, attributeFilter: ['data-theme']
            });
        }

        var timeLabel = function (timestamp) {
            try {
                return new Date(timestamp).toLocaleTimeString('fa-IR', { hour: '2-digit', minute: '2-digit' });
            } catch (e) {
                return '';
            }
        };

        var scrollChatToBottom = function () {
            supportMessages.scrollTop = supportMessages.scrollHeight;
        };

        var renderChips = function (suggestions) {
            supportChips.innerHTML = '';
            (suggestions || []).forEach(function (suggestion, chipIndex) {
                var chip = document.createElement('button');
                chip.type = 'button';
                chip.className = 'support-chip';
                chip.style.animationDelay = (chipIndex * 55) + 'ms';
                chip.textContent = suggestion;
                chip.addEventListener('click', function () { sendSupportMessage(suggestion); });
                chip.addEventListener('keydown', function (event) {
                    if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
                    event.preventDefault();
                    var chips = Array.prototype.slice.call(supportChips.querySelectorAll('.support-chip'));
                    var index = chips.indexOf(chip);
                    var next = event.key === 'ArrowLeft'
                        ? chips[(index + 1) % chips.length]
                        : chips[(index - 1 + chips.length) % chips.length];
                    if (next) next.focus();
                });
                supportChips.appendChild(chip);
            });
        };

        var renderMessage = function (message) {
            var wrap = document.createElement('div');
            wrap.className = 'support-msg ' + (message.role === 'user' ? 'user' : 'bot');

            var bubble = document.createElement('div');
            bubble.className = 'support-bubble';
            if (message.role === 'user') {
                bubble.textContent = message.text;
            } else {
                // Bot replies are safe HTML generated by the server.
                bubble.innerHTML = message.text;
            }
            wrap.appendChild(bubble);

            if (message.cards && message.cards.length) {
                var cards = document.createElement('div');
                cards.className = 'support-cards';
                message.cards.forEach(function (card) {
                    var cardWrap = document.createElement('div');
                    cardWrap.className = 'support-card-wrap';
                    var link = document.createElement('a');
                    link.className = 'support-card';
                    link.href = card.url;
                    if (card.image) {
                        var img = document.createElement('img');
                        img.src = card.image;
                        img.alt = card.title || '';
                        img.loading = 'lazy';
                        link.appendChild(img);
                    }
                    var body = document.createElement('span');
                    body.className = 'support-card-body';
                    var title = document.createElement('span');
                    title.className = 'support-card-title';
                    title.textContent = card.title || '';
                    var subtitle = document.createElement('span');
                    subtitle.className = 'support-card-subtitle';
                    subtitle.textContent = card.subtitle || '';
                    var price = document.createElement('span');
                    price.className = 'support-card-price';
                    price.textContent = card.price || '';
                    body.appendChild(title);
                    body.appendChild(subtitle);
                    body.appendChild(price);
                    link.appendChild(body);
                    cardWrap.appendChild(link);
                    if (card.actions && card.actions.length) {
                        cardWrap.appendChild(renderCardActions(card));
                    }
                    cards.appendChild(cardWrap);
                });
                wrap.appendChild(cards);
            }

            if (message.compare && message.compare.rows) {
                wrap.appendChild(renderCompareTable(message.compare));
            }

            if (message.loan) {
                wrap.appendChild(renderLoanTable(message.loan));
            }

            if (message.booking) {
                wrap.appendChild(renderBookingCard(message.booking));
            }

            if (message.actions && message.actions.length) {
                wrap.appendChild(renderCardActions({ title: '', actions: message.actions }));
            }

            if (message.askRating && !message.rated) {
                wrap.appendChild(renderRating(message));
            }

            if (message.links && message.links.length) {
                var links = document.createElement('div');
                links.className = 'support-links';
                message.links.forEach(function (item) {
                    var chip = document.createElement('a');
                    chip.className = 'support-link-chip';
                    chip.href = item.url;
                    chip.textContent = item.label;
                    links.appendChild(chip);
                });
                wrap.appendChild(links);
            }

            var time = document.createElement('span');
            time.className = 'support-time';
            time.textContent = timeLabel(message.time || Date.now());
            if (message.role === 'user') {
                var seen = document.createElement('span');
                seen.className = 'support-seen' + (message.seen ? ' is-seen' : '');
                seen.textContent = message.seen ? ' ✓✓ دیده شد' : ' ✓ ارسال شد';
                seen.setAttribute('aria-label', message.seen ? 'پیام دیده شد' : 'پیام ارسال شد');
                time.appendChild(seen);
            }
            wrap.appendChild(time);

            supportMessages.appendChild(wrap);
            scrollChatToBottom();
            return wrap;
        };

        var announce = function (text) {
            if (supportLive) supportLive.textContent = text;
        };

        var faNumber = function (value) {
            try { return Number(value).toLocaleString('fa-IR'); } catch (e) { return String(value); }
        };

        var renderCompareTable = function (compare) {
            var box = document.createElement('div');
            box.className = 'support-compare';
            var table = document.createElement('table');
            table.className = 'support-compare-table';
            var head = document.createElement('tr');
            head.appendChild(document.createElement('th'));
            (compare.properties || []).forEach(function (property) {
                var th = document.createElement('th');
                var link = document.createElement('a');
                link.href = property.url;
                link.textContent = property.title;
                th.appendChild(link);
                head.appendChild(th);
            });
            table.appendChild(head);
            (compare.rows || []).forEach(function (row) {
                var tr = document.createElement('tr');
                var label = document.createElement('th');
                label.textContent = row.label;
                tr.appendChild(label);
                (row.values || []).forEach(function (value, index) {
                    var td = document.createElement('td');
                    td.textContent = value + (row.best === index ? ' ✓' : '');
                    if (row.best === index) td.className = 'is-best';
                    tr.appendChild(td);
                });
                table.appendChild(tr);
            });
            box.appendChild(table);
            return box;
        };

        var renderLoanTable = function (loan) {
            var box = document.createElement('div');
            box.className = 'support-loan';
            var rows = [
                ['مبلغ وام', faNumber(loan.amount) + ' تومان'],
                ['نرخ سود سالانه', faNumber(loan.rate) + '٪'],
                ['مدت بازپرداخت', faNumber(loan.years) + ' سال (' + faNumber(loan.months) + ' قسط)'],
                ['قسط ماهانه', faNumber(loan.monthly) + ' تومان'],
                ['مجموع سود', faNumber(loan.interest) + ' تومان'],
                ['مجموع پرداختی', faNumber(loan.total) + ' تومان']
            ];
            rows.forEach(function (row) {
                var line = document.createElement('div');
                line.className = 'support-loan-row';
                var label = document.createElement('span');
                label.textContent = row[0];
                var value = document.createElement('strong');
                value.textContent = row[1];
                line.appendChild(label);
                line.appendChild(value);
                box.appendChild(line);
            });
            return box;
        };

        var renderBookingCard = function (booking) {
            var box = document.createElement('div');
            box.className = 'support-booking-card';
            var title = document.createElement('strong');
            title.textContent = 'رزرو بازدید ثبت شد ✓';
            var detail = document.createElement('span');
            detail.textContent = booking.title + ' — ' + booking.when
                + ' — کد پیگیری: ' + String(booking.code || '').replace(/\d/g, function (d) {
                    return '۰۱۲۳۴۵۶۷۸۹'[d];
                });
            box.appendChild(title);
            box.appendChild(detail);
            return box;
        };

        var renderCardActions = function (card) {
            var row = document.createElement('div');
            row.className = 'support-card-actions';
            (card.actions || []).forEach(function (action) {
                if (action.method === 'CHAT' && action.message) {
                    var chatBtn = document.createElement('button');
                    chatBtn.type = 'button';
                    chatBtn.className = 'support-action-btn is-book';
                    chatBtn.textContent = action.label;
                    chatBtn.setAttribute('aria-label', action.label + (card.title ? ' — ' + card.title : ''));
                    chatBtn.addEventListener('click', function () {
                        sendSupportMessage(action.message);
                    });
                    row.appendChild(chatBtn);
                } else if (action.method === 'POST') {
                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'support-action-btn';
                    btn.textContent = action.label;
                    btn.setAttribute('aria-label', action.label + (card.title ? ' — ' + card.title : ''));
                    btn.setAttribute('aria-pressed', 'false');
                    btn.addEventListener('click', function () {
                        btn.disabled = true;
                        fetch(action.url, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfMeta ? csrfMeta.getAttribute('content') : '',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        }).then(function (response) { return response.json(); })
                          .then(function (data) {
                              btn.disabled = false;
                              btn.classList.toggle('is-active', !!data.active);
                              btn.setAttribute('aria-pressed', data.active ? 'true' : 'false');
                              btn.textContent = action.label + (data.active ? ' ✓' : '');
                              announce(data.message || '');
                          }).catch(function () {
                              btn.disabled = false;
                              announce('انجام نشد؛ دوباره تلاش کنید.');
                          });
                    });
                    row.appendChild(btn);
                } else if (action.kind !== 'view') {
                    var link = document.createElement('a');
                    link.className = 'support-action-btn';
                    link.href = action.url;
                    link.textContent = action.label;
                    link.setAttribute('aria-label', action.label + (card.title ? ' — ' + card.title : ''));
                    row.appendChild(link);
                }
            });
            return row;
        };

        var renderRating = function (message) {
            var row = document.createElement('div');
            row.className = 'support-rating';
            row.setAttribute('role', 'group');
            row.setAttribute('aria-label', 'ارزیابی کیفیت پاسخ‌گویی');
            var label = document.createElement('span');
            label.textContent = 'پاسخ‌گویی‌ام چطور بود؟';
            row.appendChild(label);
            [['up', '👍', 'خوب بود'], ['down', '👎', 'خوب نبود']].forEach(function (option) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'support-rating-btn';
                btn.textContent = option[1];
                btn.setAttribute('aria-label', option[2]);
                btn.addEventListener('click', function () {
                    message.rated = option[0];
                    persistChat();
                    row.innerHTML = '';
                    var thanks = document.createElement('span');
                    thanks.textContent = 'ممنون از بازخوردتان! ' + option[1];
                    row.appendChild(thanks);
                    announce('بازخورد شما ثبت شد.');
                    if (supportRateEndpoint) {
                        fetch(supportRateEndpoint, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfMeta ? csrfMeta.getAttribute('content') : '',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({ rating: option[0], intent: message.intent || null })
                        }).catch(function () { /* rating is best-effort */ });
                    }
                });
                row.appendChild(btn);
            });
            return row;
        };

        var pushMessage = function (message) {
            chatState.messages.push(message);
            if (chatState.messages.length > 60) {
                chatState.messages = chatState.messages.slice(-60);
            }
            persistChat();
            return renderMessage(message);
        };

        var showTyping = function () {
            var wrap = document.createElement('div');
            wrap.className = 'support-msg bot';
            wrap.id = 'supportTyping';
            wrap.setAttribute('role', 'status');
            wrap.setAttribute('aria-label', 'دستیار در حال نوشتن است');
            var bubble = document.createElement('div');
            bubble.className = 'support-bubble support-typing';
            bubble.innerHTML = '<span></span><span></span><span></span>';
            wrap.appendChild(bubble);
            supportMessages.appendChild(wrap);
            scrollChatToBottom();
        };

        var hideTyping = function () {
            var typing = document.getElementById('supportTyping');
            if (typing) typing.remove();
        };

        var greet = function () {
            chatState.greeted = true;
            pushMessage({
                role: 'bot',
                text: 'سلام! من <strong>دستیار قانون‌محور آریا</strong> هستم و بر اساس فایل‌های واقعی سایت پاسخ می‌دهم. دنبال خرید هستید یا اجاره؟ محله، تعداد خواب یا بودجه‌تان را بنویسید تا بهترین فایل‌ها را همین‌جا نشانتان بدهم.',
                time: Date.now()
            });
            renderChips([
                'آپارتمان سه‌خواب در ولیعصر',
                'اجاره در رشدیه',
                'ارزان‌ترین ملک‌ها',
                'ملکم چقدر می‌ارزه؟'
            ]);
            persistChat();
        };

        var sendSupportMessage = function (text) {
            var message = (text || '').trim();
            if (!message || sending) return;
            sending = true;
            supportSend.disabled = true;
            renderChips([]);
            var history = chatState.messages
                .filter(function (m) { return m.role === 'user'; })
                .map(function (m) { return m.text; })
                .slice(-6);
            var userMessage = { role: 'user', text: message, time: Date.now(), seen: false };
            var userWrap = pushMessage(userMessage);
            showTyping();

            var startedAt = Date.now();
            fetch(supportEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfMeta ? csrfMeta.getAttribute('content') : '',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    message: message,
                    context: {
                        filters: chatState.filters || {},
                        prefs: chatState.prefs || {},
                        state: chatState.state || {},
                        history: history
                    }
                })
            }).then(function (response) {
                if (!response.ok) throw new Error('support request failed');
                return response.json();
            }).then(function (data) {
                var wait = Math.max(0, 450 - (Date.now() - startedAt));
                setTimeout(function () {
                    hideTyping();
                    userMessage.seen = true;
                    var seenEl = userWrap.querySelector('.support-seen');
                    if (seenEl) {
                        seenEl.className = 'support-seen is-seen';
                        seenEl.textContent = ' ✓✓ دیده شد';
                    }
                    chatState.filters = data.filters || {};
                    chatState.prefs = data.prefs || {};
                    chatState.state = data.state || {};
                    chatState.stage = data.stage || 'info';
                    updateSupportPlaceholder();
                    pushMessage({
                        role: 'bot',
                        text: data.reply || 'پاسخی دریافت نشد؛ لطفاً دوباره بپرسید.',
                        cards: data.cards || [],
                        links: data.links || [],
                        actions: data.actions || [],
                        compare: data.compare || null,
                        loan: data.loan || null,
                        booking: data.booking || null,
                        askRating: !!data.ask_rating,
                        intent: data.intent || null,
                        time: Date.now()
                    });
                    renderChips(data.suggestions || []);
                    persistChat();
                    sending = false;
                    supportSend.disabled = false;
                    supportInput.focus();
                }, reducedMotion ? 0 : wait);
            }).catch(function () {
                hideTyping();
                var wrap = pushMessage({
                    role: 'bot',
                    text: 'ببخشید، ارتباط با سرور برقرار نشد. لطفاً اتصال اینترنت را بررسی کنید و دوباره تلاش کنید؛ یا با دفتر ما تماس بگیرید: <a href="tel:+984133333333">۰۴۱ - ۳۳۳۳ ۳۳۳۳</a>',
                    time: Date.now()
                });
                var retry = document.createElement('button');
                retry.type = 'button';
                retry.className = 'support-retry';
                retry.textContent = 'تلاش دوباره';
                retry.addEventListener('click', function () {
                    retry.remove();
                    sendSupportMessage(message);
                });
                wrap.appendChild(retry);
                scrollChatToBottom();
                sending = false;
                supportSend.disabled = false;
            });
        };

        var updateSupportPlaceholder = function () {
            var placeholders = {
                booking_name: 'نام و نام خانوادگی‌تان را بنویسید…',
                booking_phone: 'شماره موبایل (۰۹…) را بنویسید…',
                booking_date: 'روز بازدید را انتخاب کنید یا بنویسید «فردا»…',
                booking_time: 'ساعت بازدید را انتخاب کنید…',
                booking_confirm: 'برای ثبت نهایی «تأیید رزرو» را بزنید…',
                comparing: 'مثلاً «اولی رو برای بازدید رزرو کن»…',
                loan: 'مثلاً «با نرخ ۲۳ درصد حساب کن»…',
                results: 'مثلاً «اولی و دومی رو مقایسه کن» یا «ارزان‌ترش رو نشون بده»…'
            };
            supportInput.placeholder = placeholders[chatState.stage]
                || 'بنویسید دنبال چه ملکی هستید…';
        };

        var openChat = function () {
            supportWindow.classList.remove('is-closing');
            supportWindow.hidden = false;
            supportFab.setAttribute('aria-expanded', 'true');
            supportFab.setAttribute('aria-label', 'بستن گفت‌وگو با دستیار آریا استیت');
            if (supportBadge) supportBadge.hidden = true;
            chatState.opened = true;
            persistChat();
            if (!chatState.greeted && !chatState.messages.length) greet();
            scrollChatToBottom();
            setTimeout(function () { supportInput.focus(); }, 60);
        };

        var closeChat = function () {
            supportFab.setAttribute('aria-expanded', 'false');
            supportFab.setAttribute('aria-label', 'گفت‌وگو با دستیار آریا استیت');
            if (reducedMotion) {
                supportWindow.hidden = true;
            } else {
                supportWindow.classList.add('is-closing');
                setTimeout(function () {
                    supportWindow.hidden = true;
                    supportWindow.classList.remove('is-closing');
                }, 230);
            }
            supportFab.focus();
        };

        // Restore previous conversation (this browser session).
        chatState.messages.forEach(renderMessage);
        updateSupportPlaceholder();
        if (chatState.opened && supportBadge) supportBadge.hidden = true;

        supportFab.addEventListener('click', function () {
            if (supportWindow.hidden) {
                openChat();
            } else {
                closeChat();
            }
        });
        document.getElementById('supportClose').addEventListener('click', closeChat);
        document.getElementById('supportClear').addEventListener('click', function () {
            chatState = { messages: [], filters: {}, prefs: {}, state: {}, stage: 'start', greeted: false, opened: true };
            updateSupportPlaceholder();
            supportMessages.innerHTML = '';
            renderChips([]);
            persistChat();
            greet();
            supportInput.focus();
        });
        document.addEventListener('keydown', function (event) {
            if (supportWindow.hidden) return;
            if (event.key === 'Escape') closeChat();
            if (event.key === 'Tab') {
                var focusable = Array.prototype.slice.call(supportWindow.querySelectorAll(
                    'button:not([disabled]), a[href], input:not([disabled])'
                )).filter(function (el) { return el.offsetParent !== null; });
                if (!focusable.length) return;
                var first = focusable[0];
                var last = focusable[focusable.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
        });
        supportInput.addEventListener('input', function () {
            var length = supportInput.value.length;
            if (supportCounter) {
                supportCounter.hidden = length < 850;
                supportCounter.textContent = length.toLocaleString('fa-IR') + ' از ۱۰۰۰';
            }
        });
        supportForm.addEventListener('submit', function (event) {
            event.preventDefault();
            var value = supportInput.value;
            supportInput.value = '';
            sendSupportMessage(value);
        });
    }

})();
