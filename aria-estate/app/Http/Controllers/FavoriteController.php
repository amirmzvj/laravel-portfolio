<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Support\Selection;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FavoriteController extends Controller
{
    public function index(): View
    {
        $properties = Selection::favorites();

        return view('favorites.index', compact('properties'));
    }

    public function toggle(Property $property): RedirectResponse
    {
        $added = Selection::toggleFavorite($property);

        return back()->with('notice', $added
            ? 'ملک به علاقه‌مندی‌ها اضافه شد.'
            : 'ملک از علاقه‌مندی‌ها حذف شد.');
    }
}
