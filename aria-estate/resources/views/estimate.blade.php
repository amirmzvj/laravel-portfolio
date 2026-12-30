@extends('layouts.app')

@section('title', 'برآورد قیمت ملک | آریا استیت')
@section('description', 'ملکتان چقدر می‌ارزد؟ برآورد لحظه‌ای قیمت بر اساس میانگین قیمت هر متر محله.')

@section('content')
<section class="page-hero">
    <div class="container">
        <span class="section-eyebrow">برآوردگر قیمت آریا</span>
        <h1>ملکت چقدر می‌ارزه؟</h1>
        <p>مشخصات ملک را وارد کنید تا بر اساس فایل‌های فعال همان محله، بازه‌ی قیمت تقریبی را همین حالا ببینید.</p>
    </div>
</section>

<section class="section section-tight">
    <div class="container">
        <div class="estimate-layout">
            <form class="estimate-form reveal" method="GET" action="{{ route('estimate') }}" id="estimateForm"
                  data-overall-avg="{{ $overallAvg ?? 0 }}"
                  data-hoods='@json($neighborhoods->map(fn ($h) => ['avg' => $h->avg_per_meter, 'samples' => $h->sale_total]))'>
                <label>محله
                    <select name="neighborhood" id="estimateNeighborhood" required>
                        <option value="">انتخاب محله…</option>
                        @foreach ($neighborhoods as $hood)
                            <option value="{{ $hood->neighborhood }}" @selected(($input['neighborhood'] ?? request('neighborhood')) === $hood->neighborhood)>
                                {{ $hood->neighborhood }} ({{ $hood->city }})
                            </option>
                        @endforeach
                    </select>
                </label>
                @error('neighborhood')<span class="field-error">{{ $message }}</span>@enderror

                <label>متراژ (متر مربع)
                    <input type="number" name="area" id="estimateArea" min="20" max="5000" required
                           value="{{ $input['area'] ?? request('area', 120) }}" placeholder="مثلاً ۱۲۰">
                </label>
                @error('area')<span class="field-error">{{ $message }}</span>@enderror

                <label>تعداد اتاق خواب
                    <select name="rooms" id="estimateRooms">
                        @for ($i = 0; $i <= 6; $i++)
                            <option value="{{ $i }}" @selected((string) ($input['rooms'] ?? request('rooms', 2)) === (string) $i)>
                                {{ $i === 0 ? 'بدون اتاق (سوئیت)' : \App\Support\Fa::digits($i) . ' خواب' }}
                            </option>
                        @endfor
                    </select>
                </label>

                <label>سال ساخت (شمسی)
                    <input type="number" name="year_built" id="estimateYear" min="1300" max="1410"
                           value="{{ $input['year_built'] ?? request('year_built', 1400) }}" placeholder="مثلاً ۱۴۰۰">
                </label>
                @error('year_built')<span class="field-error">{{ $message }}</span>@enderror

                <label>نوع ملک
                    <select name="type" id="estimateType">
                        @foreach (\App\Models\Property::TYPES as $value => $label)
                            <option value="{{ $value }}" @selected(($input['type'] ?? request('type', 'apartment')) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                <button type="submit" class="btn btn-gold btn-block">برآورد قیمت</button>
                <p class="estimate-hint">نتیجه با تغییر هر فیلد به‌صورت زنده به‌روز می‌شود.</p>
            </form>

            <div class="estimate-result reveal" id="estimateResult">
                @if ($result)
                    <span class="estimate-result-eyebrow">بازه‌ی تخمینی قیمت ملک شما</span>
                    <strong class="estimate-range" id="estimateRange">
                        {{ \App\Support\Fa::moneyShort($result['low']) }} تا {{ \App\Support\Fa::moneyShort($result['high']) }}
                    </strong>
                    <span class="estimate-mid" id="estimateMid">برآورد میانی: {{ \App\Support\Fa::money($result['estimate']) }}</span>
                    <dl class="estimate-facts">
                        <div><dt>میانگین قیمت هر متر</dt><dd id="estimateAvg">{{ \App\Support\Fa::moneyShort($result['avg_per_meter']) }}</dd></div>
                        <div><dt>مبنای محاسبه</dt><dd id="estimateBasis">
                            {{ $result['used_fallback']
                                ? 'میانگین کل فایل‌های فروشی (' . \App\Support\Fa::number($result['samples']) . ' ملک)'
                                : 'فایل‌های فروشی محله‌ی ' . $input['neighborhood'] . ' (' . \App\Support\Fa::number($result['samples']) . ' ملک)' }}
                        </dd></div>
                        <div><dt>سن بنا</dt><dd id="estimateAge">{{ \App\Support\Fa::number($result['age']) }} سال</dd></div>
                    </dl>
                @else
                    <span class="estimate-result-eyebrow">بازه‌ی تخمینی قیمت ملک شما</span>
                    <strong class="estimate-range" id="estimateRange">محله و متراژ را انتخاب کنید</strong>
                    <span class="estimate-mid" id="estimateMid">برآورد میانی همین‌جا نمایش داده می‌شود.</span>
                    <dl class="estimate-facts">
                        <div><dt>میانگین قیمت هر متر</dt><dd id="estimateAvg">—</dd></div>
                        <div><dt>مبنای محاسبه</dt><dd id="estimateBasis">—</dd></div>
                        <div><dt>سن بنا</dt><dd id="estimateAge">—</dd></div>
                    </dl>
                @endif

                <div class="estimate-method">
                    <h3>روش محاسبه</h3>
                    <p>
                        میانگین قیمت هر متر مربعِ ملک‌های فروشی فعالِ همان محله را از دیتابیس می‌گیریم
                        (اگر محله کمتر از {{ \App\Support\Fa::digits(\App\Support\PriceEstimator::MIN_SAMPLES) }} فایل فروشی داشته باشد، میانگین کل شهرها مبنا قرار می‌گیرد)،
                        در متراژ ضرب می‌کنیم و بر اساس نوع ملک (پنت‌هاوس و ویلا ضریب بالاتر)،
                        سن بنا (هر سال حدود ۰٫۸٪ کاهش، حداکثر ۲۰٪) و تناسب تعداد اتاق با متراژ تعدیل می‌کنیم.
                        بازه‌ی نهایی ±۱۰٪ حول برآورد میانی است. این عدد تقریبی است و برای قیمت‌گذاری دقیق،
                        کارشناسی حضوری رایگان آریا را پیشنهاد می‌کنیم.
                    </p>
                    <a href="{{ route('contact') }}" class="btn btn-outline">درخواست کارشناسی رایگان</a>
                </div>
            </div>
        </div>
    </div>

        <div class="afford-card reveal" id="affordCalc">
            <div class="afford-head">
                <span class="section-eyebrow">توان خرید شما</span>
                <h2>با قسط ماهانه‌تان چقدر می‌توانید بخرید؟</h2>
                <p>قسطی را که ماهانه از پسش برمی‌آیید و پیش‌پرداختتان را مشخص کنید تا حداکثر وام و بودجه خریدتان را زنده حساب کنیم.</p>
            </div>

            <div class="afford-grid">
                <div class="afford-fields">
                    <div class="calc-field">
                        <label for="affordMonthly">قسط ماهانه قابل پرداخت <span id="affordMonthlyLabel"></span></label>
                        <input type="range" id="affordMonthly" min="5000000" max="200000000" step="5000000" value="30000000">
                    </div>
                    <div class="calc-field">
                        <label for="affordDown">پیش‌پرداخت <span id="affordDownLabel"></span></label>
                        <input type="range" id="affordDown" min="0" max="20000000000" step="500000000" value="3000000000">
                    </div>
                    <div class="calc-field">
                        <label for="affordTerm">مدت بازپرداخت <span id="affordTermLabel"></span></label>
                        <input type="range" id="affordTerm" min="3" max="20" step="1" value="10">
                    </div>
                    <div class="calc-field">
                        <label for="affordRate">نرخ سود سالانه <span id="affordRateLabel"></span></label>
                        <input type="range" id="affordRate" min="0" max="30" step="0.5" value="18">
                    </div>
                </div>

                <div class="afford-results">
                    <div class="afford-result-main">
                        <span>بودجه خرید شما</span>
                        <strong id="affordBudget">—</strong>
                    </div>
                    <dl class="afford-facts">
                        <div><dt>حداکثر وام</dt><dd id="affordLoan">—</dd></div>
                        <div><dt>پیش‌پرداخت</dt><dd id="affordDownOut">—</dd></div>
                        <div><dt>مجموع اقساط پرداختی</dt><dd id="affordTotal">—</dd></div>
                    </dl>
                    <a href="{{ route('properties.index', ['transaction' => 'sale']) }}" class="btn btn-gold btn-block" id="affordLink">
                        مشاهده ملک‌های در بودجه شما
                    </a>
                    <p class="calculator-note">محاسبه تقریبی است و شرایط نهایی وام به بانک و اعتبارسنجی شما بستگی دارد.</p>
                </div>
            </div>
        </div>
</section>
@endsection
