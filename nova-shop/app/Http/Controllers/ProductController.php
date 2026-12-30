<?php

namespace App\Http\Controllers;

use App\Models\OrderItem;
use App\Models\Product;
use App\Support\Fa;
use App\Support\RecentlyViewed;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function show(Product $product): View
    {
        RecentlyViewed::record($product->id);

        $product->load('category', 'reviews');
        $product->loadAvg('reviews', 'rating');
        $product->loadCount('reviews');

        $related = Product::with('category')
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->orderByDesc('sales_count')
            ->take(4)
            ->get();

        // Rating distribution (5..1 stars) from the real reviews.
        $ratingDistribution = collect(range(5, 1))->mapWithKeys(fn (int $stars) => [
            $stars => $product->reviews->where('rating', $stars)->count(),
        ]);

        // «خریداران این کالا این‌ها را هم خریده‌اند»: products bought in the
        // same orders; falls back to best sellers from other categories.
        $coPurchasedIds = OrderItem::query()
            ->whereIn('order_id', OrderItem::where('product_id', $product->id)->select('order_id'))
            ->where('product_id', '!=', $product->id)
            ->selectRaw('product_id, COUNT(*) as bought_together')
            ->groupBy('product_id')
            ->orderByDesc('bought_together')
            ->take(4)
            ->pluck('product_id');

        $bundle = Product::with('category')->whereIn('id', $coPurchasedIds)->get()
            ->sortBy(fn (Product $item) => $coPurchasedIds->search($item->id))->values();

        if ($bundle->isEmpty()) {
            $bundle = Product::with('category')
                ->where('category_id', '!=', $product->category_id)
                ->where('stock', '>', 0)
                ->orderByDesc('sales_count')
                ->take(4)
                ->get();
        }

        return view('products.show', [
            'product' => $product,
            'related' => $related,
            'bundle' => $bundle,
            'ratingDistribution' => $ratingDistribution,
            'deliveryFrom' => now()->addDays(2),
            'deliveryTo' => now()->addDays(4),
            'installment' => (int) ceil($product->price / 4),
            'recentlyViewed' => RecentlyViewed::products(excludeId: $product->id),
        ]);
    }

    /** JSON payload for the quick-view modal. */
    public function quickView(Product $product): JsonResponse
    {
        $product->load('category');

        return response()->json([
            'id' => $product->id,
            'name' => $product->name,
            'category' => $product->category->name,
            'image' => $product->image,
            'description' => Str::limit($product->description, 220),
            'price' => Fa::money($product->price),
            'old_price' => $product->old_price ? Fa::money($product->old_price) : null,
            'discount_percent' => $product->discount_percent
                ? Fa::digits($product->discount_percent) . '٪ تخفیف' : null,
            'rating' => Fa::rating($product->rating),
            'sales_count' => Fa::digits(number_format($product->sales_count)),
            'stock' => $product->stock,
            'in_stock' => $product->stock > 0,
            'url' => route('products.show', $product),
            'add_url' => route('cart.add', $product),
        ]);
    }

    public function storeReview(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'body' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'name.required' => 'نام خود را وارد کنید.',
            'name.min' => 'نام واردشده خیلی کوتاه است.',
            'rating.required' => 'امتیاز خود را با ستاره‌ها انتخاب کنید.',
            'rating.integer' => 'امتیاز باید عددی بین ۱ تا ۵ باشد.',
            'rating.min' => 'امتیاز نمی‌تواند کمتر از ۱ ستاره باشد.',
            'rating.max' => 'امتیاز نمی‌تواند بیشتر از ۵ ستاره باشد.',
            'body.required' => 'متن نظر را بنویسید.',
            'body.min' => 'نظر شما خیلی کوتاه است؛ کمی بیشتر توضیح دهید.',
            'body.max' => 'متن نظر بیش از حد طولانی است.',
        ]);

        $product->reviews()->create($validated);

        return back()
            ->with('success', 'نظر شما با موفقیت ثبت شد؛ ممنون از همراهی‌تان.')
            ->withFragment('reviews');
    }
}
