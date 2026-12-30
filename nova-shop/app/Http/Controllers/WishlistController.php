<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(): View
    {
        $ids = session('wishlist', []);

        return view('wishlist.index', [
            'products' => Product::with('category')->whereIn('id', $ids)->get(),
        ]);
    }

    public function toggle(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $wishlist = session('wishlist', []);

        if (in_array($product->id, $wishlist, true)) {
            $wishlist = array_values(array_diff($wishlist, [$product->id]));
            $message = 'کالا از علاقه‌مندی‌ها حذف شد.';
            $active = false;
        } else {
            $wishlist[] = $product->id;
            $message = 'کالا به علاقه‌مندی‌ها اضافه شد.';
            $active = true;
        }

        session(['wishlist' => $wishlist]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'active' => $active, 'message' => $message]);
        }

        return back()->with('success', $message);
    }
}
