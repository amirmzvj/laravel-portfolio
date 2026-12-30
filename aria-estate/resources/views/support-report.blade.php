@extends('layouts.app')

@section('title', 'گزارش دستیار آریا | آریا استیت')

@section('content')
<section class="container" style="padding: 2.5rem 0 4rem;">
    <h1>گزارش دستیار قانون‌محور آریا</h1>
    <p>پرسش‌های ثبت‌شده، پرسش‌های بی‌پاسخ، ارزیابی‌ها و درخواست‌های صحبت با انسان.
       شماره موبایل‌ها در لاگ ماسک می‌شوند. همین گزارش با دستور
       <code dir="ltr">php artisan support:report</code> هم خوانده می‌شود.</p>

    <div class="support-report-grid">
        <div class="support-report-card">
            <strong>{{ \App\Support\Fa::number($report['questions']['total']) }}</strong>
            <span>کل پرسش‌ها</span>
        </div>
        <div class="support-report-card">
            <strong>{{ \App\Support\Fa::number($report['questions']['answered']) }}</strong>
            <span>پاسخ‌داده‌شده</span>
        </div>
        <div class="support-report-card">
            <strong>{{ \App\Support\Fa::number($report['questions']['unanswered']) }}</strong>
            <span>بی‌پاسخ</span>
        </div>
        <div class="support-report-card">
            <strong>{{ \App\Support\Fa::number($report['ratings']['up']) }} 👍 / {{ \App\Support\Fa::number($report['ratings']['down']) }} 👎</strong>
            <span>ارزیابی کاربران</span>
        </div>
    </div>

    <h2>قصدها (Intent)</h2>
    @if ($report['intents'])
        <table class="support-report-table">
            <thead><tr><th>قصد</th><th>تعداد</th></tr></thead>
            <tbody>
            @foreach ($report['intents'] as $intent => $count)
                <tr><td dir="ltr">{{ $intent }}</td><td>{{ \App\Support\Fa::number($count) }}</td></tr>
            @endforeach
            </tbody>
        </table>
    @else
        <p>هنوز پرسشی ثبت نشده است.</p>
    @endif

    <h2>پرسش‌های بی‌پاسخ اخیر</h2>
    @if ($report['unanswered'])
        <table class="support-report-table">
            <thead><tr><th>زمان</th><th>پرسش</th><th>قصد</th></tr></thead>
            <tbody>
            @foreach ($report['unanswered'] as $row)
                <tr>
                    <td dir="ltr">{{ $row['created_at'] ?? '' }}</td>
                    <td>{{ $row['question'] ?? '' }}</td>
                    <td dir="ltr">{{ $row['intent'] ?? '' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @else
        <p>پرسش بی‌پاسخی ثبت نشده است. 🎉</p>
    @endif

    <h2>پرسش‌های اخیر</h2>
    @if ($report['recent'])
        <table class="support-report-table">
            <thead><tr><th>زمان</th><th>پرسش</th><th>قصد</th><th>مرحله</th><th>پاسخ</th></tr></thead>
            <tbody>
            @foreach ($report['recent'] as $row)
                <tr>
                    <td dir="ltr">{{ $row['created_at'] ?? '' }}</td>
                    <td>{{ $row['question'] ?? '' }}</td>
                    <td dir="ltr">{{ $row['intent'] ?? '' }}</td>
                    <td dir="ltr">{{ $row['stage'] ?? '' }}</td>
                    <td>{{ ($row['answered'] ?? null) ? '✓' : '✗' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @else
        <p>هنوز پرسشی ثبت نشده است.</p>
    @endif

    <h2>درخواست‌های صحبت با انسان</h2>
    @if ($report['handoffs'])
        @foreach ($report['handoffs'] as $row)
            <article class="support-report-handoff">
                <small dir="ltr">{{ $row['created_at'] ?? '' }}</small>
                <pre>{{ $row['summary'] ?? '' }}</pre>
            </article>
        @endforeach
    @else
        <p>درخواستی ثبت نشده است.</p>
    @endif
</section>
@endsection
