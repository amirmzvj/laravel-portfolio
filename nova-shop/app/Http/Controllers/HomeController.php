<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Support\RecentlyViewed;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('pages.home', [
            'categories' => Category::withCount('products')->get(),
            'featured' => Product::with('category')->featured()
                ->orderByDesc('rating')->take(8)->get(),
            'bestSellers' => Product::with('category')
                ->orderByDesc('sales_count')->take(4)->get(),
            'recentlyViewed' => RecentlyViewed::products(limit: 4),
            'amazing' => Product::with('category')->discounted()
                ->orderByRaw('(old_price - price) * 1.0 / old_price DESC')
                ->take(4)->get(),
        ]);
    }
}
