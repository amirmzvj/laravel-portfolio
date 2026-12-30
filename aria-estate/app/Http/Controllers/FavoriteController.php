<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Support\Selection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FavoriteController extends Controller
{
    public function index(): View
    {
        $properties = Selection::favorites();

        return view('favorites.index', compact('properties'));
    }

    public function toggle(Request $request, Property $property): RedirectResponse|JsonResponse
    {
        $added = Selection::toggleFavorite($property);
        $message = $added
            ? 'ملک به علاقه‌مندی‌ها اضافه شد.'
            : 'ملک از علاقه‌مندی‌ها حذف شد.';

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'active' => $added, 'message' => $message]);
        }

        return back()->with('notice', $message);
    }
}
