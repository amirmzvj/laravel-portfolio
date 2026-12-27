<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Support\Selection;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CompareController extends Controller
{
    public function index(): View
    {
        $properties = Selection::compareProperties();

        return view('compare.index', compact('properties'));
    }

    public function toggle(Property $property): RedirectResponse
    {
        $result = Selection::toggleCompare($property);

        $message = match ($result) {
            'added' => 'ملک به فهرست مقایسه اضافه شد.',
            'removed' => 'ملک از فهرست مقایسه حذف شد.',
            default => 'حداکثر ' . \App\Support\Fa::digits(Selection::COMPARE_MAX) . ' ملک را می‌توانید مقایسه کنید؛ اول یکی را حذف کنید.',
        };

        return back()->with('notice', $message);
    }

    public function clear(): RedirectResponse
    {
        Selection::clearCompare();

        return back()->with('notice', 'فهرست مقایسه پاک شد.');
    }
}
