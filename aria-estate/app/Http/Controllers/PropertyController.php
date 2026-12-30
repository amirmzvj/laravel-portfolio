<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Models\Property;
use App\Support\Fa;
use App\Support\Selection;
use Illuminate\Validation\Rule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PropertyController extends Controller
{
    public function index(Request $request): View
    {
        $query = Property::active()->with('agent');

        if ($request->filled('transaction') && in_array($request->transaction, ['sale', 'rent'], true)) {
            $query->where('transaction', $request->transaction);
        }

        if ($request->filled('type') && array_key_exists($request->type, Property::TYPES)) {
            $query->where('type', $request->type);
        }

        if ($request->filled('q')) {
            $term = '%' . $request->q . '%';
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', $term)
                    ->orWhere('neighborhood', 'like', $term)
                    ->orWhere('city', 'like', $term)
                    ->orWhere('address', 'like', $term)
                    ->orWhere('description', 'like', $term);
            });
        }

        if ($request->filled('neighborhood')) {
            $query->where('neighborhood', $request->neighborhood);
        }

        if ($request->filled('city')) {
            $query->where('city', $request->city);
        }

        foreach (['parking', 'elevator', 'storage', 'balcony'] as $feature) {
            if ($request->boolean($feature)) {
                $query->where($feature, true);
            }
        }

        if ($request->boolean('featured')) {
            $query->featured();
        }

        if ($request->filled('max_rent')) {
            $query->where('transaction', 'rent')
                ->where('rent', '<=', (int) $request->max_rent);
        }

        if ($request->filled('min_rooms')) {
            $query->where('rooms', '>=', (int) $request->min_rooms);
        }

        if ($request->filled('min_area')) {
            $query->where('area', '>=', (int) $request->min_area);
        }

        if ($request->filled('max_area')) {
            $query->where('area', '<=', (int) $request->max_area);
        }

        if ($request->filled('min_price')) {
            $min = (int) $request->min_price;
            $query->where(function ($q) use ($min) {
                $q->where(function ($sale) use ($min) {
                    $sale->where('transaction', 'sale')->where('price', '>=', $min);
                })->orWhere(function ($rent) use ($min) {
                    $rent->where('transaction', 'rent')->where('mortgage', '>=', $min);
                });
            });
        }

        if ($request->filled('max_price')) {
            $max = (int) $request->max_price;
            $query->where(function ($q) use ($max) {
                $q->where(function ($sale) use ($max) {
                    $sale->where('transaction', 'sale')->where('price', '<=', $max);
                })->orWhere(function ($rent) use ($max) {
                    $rent->where('transaction', 'rent')->where('mortgage', '<=', $max);
                });
            });
        }

        match ($request->input('sort', 'newest')) {
            'cheapest' => $query->orderByRaw('CASE WHEN "transaction" = ? THEN price ELSE mortgage END ASC', ['sale']),
            'expensive' => $query->orderByRaw('CASE WHEN "transaction" = ? THEN price ELSE mortgage END DESC', ['sale']),
            'largest' => $query->orderByDesc('area'),
            default => $query->latest(),
        };

        $properties = $query->paginate(9)->withQueryString();

        return view('properties.index', compact('properties'));
    }

    public function show(Property $property): View
    {
        $property->load('agent');

        $similar = Property::active()
            ->where('id', '!=', $property->id)
            ->where('transaction', $property->transaction)
            ->where(function ($q) use ($property) {
                $q->where('neighborhood', $property->neighborhood)
                    ->orWhere('type', $property->type);
            })
            ->with('agent')
            ->latest()
            ->take(3)
            ->get();

        $recentlyViewed = Selection::recentlyViewed($property);
        Selection::recordView($property);

        $visitDates = collect(range(0, 6))->map(fn (int $offset) => now()->addDays($offset));

        return view('properties.show', compact('property', 'similar', 'recentlyViewed', 'visitDates'));
    }

    public function inquiry(Request $request, Property $property): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^09\d{9}$/'],
            'message' => ['nullable', 'string', 'max:1000'],
            'visit_date' => [
                'required', 'date_format:Y-m-d',
                'after_or_equal:today',
                'before_or_equal:' . now()->addDays(6)->toDateString(),
            ],
            'visit_time' => ['required', Rule::in(array_keys(Inquiry::VISIT_TIMES))],
        ], [
            'name.required' => 'نام و نام خانوادگی را وارد کنید.',
            'phone.required' => 'شماره موبایل را وارد کنید.',
            'phone.regex' => 'شماره موبایل باید با ۰۹ شروع شود و ۱۱ رقم باشد.',
            'visit_date.required' => 'تاریخ بازدید را انتخاب کنید.',
            'visit_date.date_format' => 'تاریخ بازدید معتبر نیست.',
            'visit_date.after_or_equal' => 'تاریخ بازدید نمی‌تواند در گذشته باشد.',
            'visit_date.before_or_equal' => 'فقط تا ۷ روز آینده می‌توانید بازدید رزرو کنید.',
            'visit_time.required' => 'ساعت بازدید را انتخاب کنید.',
            'visit_time.in' => 'ساعت بازدید معتبر نیست.',
        ]);

        Inquiry::create($data + ['property_id' => $property->id]);

        $when = Fa::jalaliDate(new \DateTimeImmutable($data['visit_date']))
            . '، ساعت ' . Inquiry::VISIT_TIMES[$data['visit_time']];

        return back()->with(
            'success',
            "بازدید شما برای {$when} رزرو شد؛ مشاور برای تأیید نهایی تماس می‌گیرد."
        );
    }
}
