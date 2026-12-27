<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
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

    public function toggle(Product $product): RedirectResponse
    {
        $wishlist = session('wishlist', []);

        if (in_array($product->id, $wishlist, true)) {
            $wishlist = array_values(array_diff($wishlist, [$product->id]));
            $message = 'کالا از علاقه‌مندی‌ها حذف شد.';
        } else {
            $wishlist[] = $product->id;
            $message = 'کالا به علاقه‌مندی‌ها اضافه شد.';
        }

        session(['wishlist' => $wishlist]);

        return back()->with('success', $message);
    }
}
