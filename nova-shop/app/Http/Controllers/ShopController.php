<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Support\Fa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::with('category');

        if ($request->filled('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $request->string('category')));
        }

        if ($request->filled('q')) {
            $term = trim($request->string('q'));
            $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%"));
        }

        if ($request->boolean('only_discount')) {
            $query->discounted();
        }

        $minPrice = self::numberOrNull($request->input('min_price'));
        $maxPrice = self::numberOrNull($request->input('max_price'));
        $minRating = self::numberOrNull($request->input('min_rating'));

        if ($minPrice !== null) {
            $query->where('price', '>=', $minPrice);
        }
        if ($maxPrice !== null) {
            $query->where('price', '<=', $maxPrice);
        }
        if ($minRating !== null) {
            $query->where('rating', '>=', $minRating);
        }

        match ($request->string('sort')->toString()) {
            'cheapest' => $query->orderBy('price'),
            'expensive' => $query->orderByDesc('price'),
            'best-selling' => $query->orderByDesc('sales_count'),
            default => $query->latest(),
        };

        return view('shop.index', [
            'products' => $query->paginate(12)->withQueryString(),
            'categories' => Category::withCount('products')->get(),
            'filters' => [
                'category' => $request->string('category')->toString(),
                'q' => $request->string('q')->toString(),
                'sort' => $request->string('sort', 'newest')->toString(),
                'only_discount' => $request->boolean('only_discount'),
                'min_price' => $minPrice,
                'max_price' => $maxPrice,
                'min_rating' => $minRating,
            ],
        ]);
    }

    /** Live-search suggestions as JSON for the header/shop search inputs. */
    public function suggest(Request $request): JsonResponse
    {
        $term = trim($request->string('q')->toString());

        if (mb_strlen($term) < 2) {
            return response()->json(['results' => []]);
        }

        $results = Product::query()
            ->where(fn ($q) => $q
                ->where('name', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%"))
            ->orderByDesc('sales_count')
            ->take(6)
            ->get()
            ->map(fn (Product $product) => [
                'name' => $product->name,
                'price' => Fa::money($product->price),
                'image' => $product->image,
                'url' => route('products.show', $product),
            ]);

        return response()->json(['results' => $results]);
    }

    /** Accept Latin or Persian digits (and thousand separators) from filter inputs. */
    private static function numberOrNull(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        $normalized = strtr((string) $value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            ',' => '', '٬' => '', ' ' => '', '٫' => '.',
        ]);

        return is_numeric($normalized) ? (float) $normalized : null;
    }
}
