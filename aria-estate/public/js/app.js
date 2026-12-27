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
})();
